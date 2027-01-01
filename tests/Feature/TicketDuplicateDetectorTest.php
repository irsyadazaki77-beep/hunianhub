<?php

namespace Tests\Feature;

use App\Http\Controllers\TicketController;
use App\Http\Requests\StoreTicketRequest;
use App\Models\User;
use App\Services\TicketDuplicateDetector;
use App\Services\TicketExtraPhotos;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TicketDuplicateDetectorTest extends TestCase
{
    private string $previousConnection;

    protected function setUp(): void
    {
        parent::setUp();

        // Menggunakan database SQLite terisolasi di memory.
        $this->previousConnection = DB::getDefaultConnection();

        config(['database.connections.ticket_duplicate_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        DB::setDefaultConnection('ticket_duplicate_test');

        Schema::create('tiket_laporans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('judul');
            $table->string('kategori');
            $table->text('deskripsi');
            $table->string('status');
            $table->string('urgensi')->default('sedang');
            $table->string('foto_bukti')->nullable();
            $table->json('foto_tambahan')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        if (isset($this->previousConnection)) {
            DB::purge('ticket_duplicate_test');
            DB::setDefaultConnection($this->previousConnection);
        }

        parent::tearDown();
    }

    private function ticket(array $overrides = []): int
    {
        return (int) DB::table('tiket_laporans')->insertGetId(
            array_replace([
                'user_id' => 42,
                'unit_id' => 7,
                'judul' => 'Pipa air kamar mandi bocor',
                'kategori' => 'air',
                'deskripsi' => 'Air menetes dari pipa.',
                'status' => 'pending',
                'created_at' => '2026-12-28 10:00:00',
                'updated_at' => '2026-12-28 10:00:00',
            ], $overrides)
        );
    }

    private function findMatchingTickets(
        string $title = 'Pipa air kamar mandi bocor'
    ): array {
        return (new TicketDuplicateDetector)->find(
            42,
            7,
            'air',
            $title
        );
    }

    private function storeRequest(
        array $extra = [],
        array $files = []
    ): StoreTicketRequest {
        $request = StoreTicketRequest::create(
            '/tickets',
            'POST',
            array_replace([
                'judul' => 'Pipa air kamar mandi bocor',
                'kategori' => 'air',
                'deskripsi' => 'Laporan pengujian duplikat air.',
                'urgensi' => 'tinggi',
            ], $extra),
            [],
            $files
        );

        $user = new User;

        $user->forceFill([
            'id' => 42,
            'unit_id' => 7,
            'role' => 'penghuni',
        ]);

        $request->setUserResolver(fn () => $user);

        // Memisahkan pengujian controller dari FormRequest.
        $request->setValidator(
            Validator::make($request->all(), [
                'judul' => ['required', 'string'],
                'kategori' => ['required', 'string'],
                'deskripsi' => ['required', 'string'],
                'foto_bukti' => ['sometimes', 'file'],
            ])
        );

        return $request;
    }

    public function test_title_match_ignores_case_whitespace_and_punctuation(): void
    {
        $this->assertTrue(
            TicketDuplicateDetector::similar(
                'PIPA AIR, kamar  mandi bocor!',
                'pipa air kamar mandi bocor'
            )
        );

        $this->assertFalse(
            TicketDuplicateDetector::similar('...', '...')
        );
    }

    public function test_similar_long_titles_match_and_unrelated_titles_do_not(): void
    {
        $this->assertTrue(
            TicketDuplicateDetector::similar(
                'pipa air kamar mandi bocor',
                'pipa air kamar mandi sangat bocor'
            )
        );

        $this->assertTrue(
            TicketDuplicateDetector::similar(
                'pipa air kamar mandi bocor',
                'kamar mandi pipa air bocor'
            )
        );

        $this->assertFalse(
            TicketDuplicateDetector::similar(
                'pipa bocor',
                'pipa rusak'
            )
        );

        $this->assertFalse(
            TicketDuplicateDetector::similar(
                'pipa air kamar mandi bocor',
                'lampu koridor tidak menyala'
            )
        );
    }

    public function test_pending_and_in_progress_tickets_are_found(): void
    {
        $pending = $this->ticket();

        $process = $this->ticket([
            'status' => 'proses',
        ]);

        $matches = $this->findMatchingTickets();

        $this->assertSame(
            [$process, $pending],
            array_column($matches, 'id')
        );

        $this->assertSame(
            'HH-20261228-'.str_pad(
                (string) $pending,
                4,
                '0',
                STR_PAD_LEFT
            ),
            $matches[1]['nomor_tiket']
        );
    }

    public function test_other_residents_units_categories_and_finished_tickets_are_excluded(): void
    {
        $this->ticket(['user_id' => 43]);
        $this->ticket(['unit_id' => 8]);
        $this->ticket(['kategori' => 'listrik']);
        $this->ticket(['status' => 'selesai']);

        $this->assertSame(
            [],
            $this->findMatchingTickets()
        );
    }

    public function test_newest_three_candidate_limit(): void
    {
        $ids = [];

        for ($i = 0; $i < 5; $i++) {
            $ids[] = $this->ticket();
        }

        $this->assertSame(
            array_slice(array_reverse($ids), 0, 3),
            array_column(
                $this->findMatchingTickets(),
                'id'
            )
        );
    }

    public function test_confirmation_requires_checkbox_and_matching_fingerprint(): void
    {
        $this->ticket();

        $detector = new TicketDuplicateDetector;

        $fingerprint = $detector->fingerprint(
            42,
            7,
            'air',
            'Pipa air kamar mandi bocor',
            $this->findMatchingTickets()
        );

        $this->assertFalse(
            $detector->confirmed(
                Request::create('/tickets', 'POST', [
                    'duplicate_fingerprint' => $fingerprint,
                ]),
                $fingerprint
            )
        );

        $this->assertFalse(
            $detector->confirmed(
                Request::create('/tickets', 'POST', [
                    'confirm_duplicate' => '1',
                    'duplicate_fingerprint' => ['invalid'],
                ]),
                $fingerprint
            )
        );

        $this->assertTrue(
            $detector->confirmed(
                Request::create('/tickets', 'POST', [
                    'confirm_duplicate' => '1',
                    'duplicate_fingerprint' => $fingerprint,
                ]),
                $fingerprint
            )
        );

        $changed = $detector->fingerprint(
            42,
            7,
            'air',
            'Pipa air kamar mandi sangat bocor',
            $this->findMatchingTickets()
        );

        $this->assertNotSame($fingerprint, $changed);

        $this->assertFalse(
            $detector->confirmed(
                Request::create('/tickets', 'POST', [
                    'confirm_duplicate' => '1',
                    'duplicate_fingerprint' => $fingerprint,
                ]),
                $changed
            )
        );
    }

    public function test_duplicate_submission_redirects_before_creating_ticket_or_saving_photo(): void
    {
        $id = $this->ticket();

        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent(
            'bukti.png',
            base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aHskAAAAASUVORK5CYII='
            )
        );

        $response = (new TicketController)->store(
            $this->storeRequest(
                [],
                ['foto_bukti' => $file]
            ),
            new TicketExtraPhotos,
            new TicketDuplicateDetector
        );

        $this->assertSame(
            route('tickets.create'),
            $response->getTargetUrl()
        );

        $this->assertSame(
            1,
            DB::table('tiket_laporans')->count()
        );

        $this->assertSame(
            [],
            Storage::disk('local')->allFiles()
        );

        $this->assertSame(
            $id,
            session('ticket_duplicate_warning.matches.0.id')
        );

        $this->assertSame(
            'tinggi',
            session()->getOldInput('urgensi')
        );

        $this->assertNull(
            session()->getOldInput('foto_bukti')
        );

        $this->assertNull(
            session('ticket_draft_created')
        );
    }

    public function test_confirmed_different_issue_can_be_saved(): void
    {
        $this->ticket();

        $detector = new TicketDuplicateDetector;

        $fingerprint = $detector->fingerprint(
            42,
            7,
            'air',
            'Pipa air kamar mandi bocor',
            $this->findMatchingTickets()
        );

        $response = (new TicketController)->store(
            $this->storeRequest([
                'confirm_duplicate' => '1',
                'duplicate_fingerprint' => $fingerprint,
            ]),
            new TicketExtraPhotos,
            $detector
        );

        $this->assertSame(
            route('tickets.index'),
            $response->getTargetUrl()
        );

        $this->assertSame(
            2,
            DB::table('tiket_laporans')->count()
        );

        $this->assertSame(
            'tinggi',
            DB::table('tiket_laporans')
                ->orderByDesc('id')
                ->value('urgensi')
        );

        $this->assertTrue(
            session('ticket_draft_created')
        );
    }

    public function test_nonduplicate_submission_still_works(): void
    {
        $this->ticket([
            'status' => 'selesai',
        ]);

        $response = (new TicketController)->store(
            $this->storeRequest(),
            new TicketExtraPhotos,
            new TicketDuplicateDetector
        );

        $this->assertSame(
            route('tickets.index'),
            $response->getTargetUrl()
        );

        $this->assertSame(
            2,
            DB::table('tiket_laporans')->count()
        );
    }
}