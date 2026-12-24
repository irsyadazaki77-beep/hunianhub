<?php

namespace Tests\Feature;

use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenangananTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_dashboard_and_datatables_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::create([
            'nama_unit' => 'Kamar A-01',
            'tipe' => 'kamar',
            'nominal_iuran' => 850000,
            'status' => 'terisi',
        ]);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Keran bocor',
            'kategori' => 'air',
            'deskripsi' => 'Keran menetes terus.',
            'status' => 'pending',
        ]);

        RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiket->id,
            'admin_id' => $admin->id,
            'status_update' => 'proses',
            'catatan' => 'Sedang dicek teknisi.',
        ]);

        $this->actingAs($admin)
            ->get(route('penanganan.dashboard'))
            ->assertOk()
            ->assertSee('Keran bocor');

        $this->actingAs($admin)
            ->getJson(route('penanganan.tiket.data', ['status' => 'pending', 'unit_id' => $unit->id]))
            ->assertOk()
            ->assertJsonFragment(['judul' => 'Keran bocor']);

        $this->actingAs($admin)
            ->getJson(route('penanganan.riwayat.data', ['status_update' => 'proses']))
            ->assertOk()
            ->assertJsonFragment(['catatan' => 'Sedang dicek teknisi.']);
    }

    public function test_admin_can_update_tiket_status_and_create_riwayat_while_penghuni_is_forbidden(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::create([
            'nama_unit' => 'Kamar A-02',
            'tipe' => 'kamar',
            'nominal_iuran' => 850000,
            'status' => 'terisi',
        ]);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Lampu mati',
            'kategori' => 'listrik',
            'deskripsi' => 'Lampu kamar mati total.',
            'status' => 'pending',
        ]);

        $this->actingAs($penghuni)
            ->patch(route('penanganan.tiket.status', $tiket), [
                'status' => 'proses',
                'catatan' => 'Coba ubah sebagai penghuni.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('penanganan.tiket.status', $tiket), [
                'status' => 'selesai',
                'catatan' => 'Lampu sudah diganti dengan bohlam baru.',
                'foto_hasil' => UploadedFile::fake()->image('hasil.jpg'),
            ])
            ->assertRedirect(route('penanganan.tiket.show', $tiket));

        $this->assertDatabaseHas('tiket_laporans', [
            'id' => $tiket->id,
            'status' => 'selesai',
        ]);

        $riwayat = RiwayatPenanganan::query()->where('tiket_laporan_id', $tiket->id)->first();
        $this->assertNotNull($riwayat);
        $this->assertSame('selesai', $riwayat->status_update);
        $this->assertNotNull($riwayat->foto_hasil);
        Storage::disk('public')->assertExists($riwayat->foto_hasil);
    }

    public function test_admin_can_perform_crud_on_riwayat_penanganan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::create([
            'nama_unit' => 'Blok B-01',
            'tipe' => 'rumah',
            'nominal_iuran' => 150000,
            'status' => 'terisi',
        ]);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Wi-Fi lemot',
            'kategori' => 'wifi',
            'deskripsi' => 'Koneksi lambat di blok B.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('penanganan.riwayat.store'), [
                'tiket_laporan_id' => $tiket->id,
                'status_update' => 'proses',
                'catatan' => 'Restart router utama dan cek kabel LAN.',
            ])
            ->assertRedirect();

        $riwayat = RiwayatPenanganan::query()->where('tiket_laporan_id', $tiket->id)->firstOrFail();

        $this->assertDatabaseHas('tiket_laporans', [
            'id' => $tiket->id,
            'status' => 'proses',
        ]);

        $this->actingAs($admin)
            ->put(route('penanganan.riwayat.update', $riwayat), [
                'tiket_laporan_id' => $tiket->id,
                'status_update' => 'selesai',
                'catatan' => 'Router diganti, koneksi sudah normal kembali.',
            ])
            ->assertRedirect(route('penanganan.riwayat.show', $riwayat));

        $this->assertDatabaseHas('tiket_laporans', [
            'id' => $tiket->id,
            'status' => 'selesai',
        ]);

        $this->actingAs($admin)
            ->delete(route('penanganan.riwayat.destroy', $riwayat))
            ->assertRedirect(route('penanganan.riwayat.index'));

        $this->assertDatabaseMissing('riwayat_penanganans', ['id' => $riwayat->id]);
        $this->assertDatabaseHas('tiket_laporans', [
            'id' => $tiket->id,
            'status' => 'pending',
        ]);
    }

    public function test_deleting_latest_riwayat_rolls_back_tiket_status_to_previous_riwayat_or_pending(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create();
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'status' => 'pending',
        ]);

        $riwayatProses = RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiket->id,
            'admin_id' => $admin->id,
            'status_update' => 'proses',
            'catatan' => 'Tahap pengecekan awal.',
        ]);

        $riwayatSelesai = RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiket->id,
            'admin_id' => $admin->id,
            'status_update' => 'selesai',
            'catatan' => 'Sudah selesai diperbaiki.',
        ]);

        $tiket->update(['status' => 'selesai']);

        $this->actingAs($admin)
            ->delete(route('penanganan.riwayat.destroy', $riwayatSelesai))
            ->assertRedirect(route('penanganan.riwayat.index'));

        $this->assertDatabaseHas('tiket_laporans', [
            'id' => $tiket->id,
            'status' => 'proses',
        ]);

        $this->actingAs($admin)
            ->delete(route('penanganan.riwayat.destroy', $riwayatProses))
            ->assertRedirect(route('penanganan.riwayat.index'));

        $this->assertDatabaseHas('tiket_laporans', [
            'id' => $tiket->id,
            'status' => 'pending',
        ]);
    }

    public function test_datatables_supports_relational_search_and_sorting(): void
    {
        $adminA = User::factory()->create(['name' => 'Andi Admin', 'role' => 'admin']);
        $adminZ = User::factory()->create(['name' => 'Zara Admin', 'role' => 'admin']);

        $unitA = Unit::factory()->terisi()->create(['nama_unit' => 'Blok A-01']);
        $unitZ = Unit::factory()->terisi()->create(['nama_unit' => 'Blok Z-99']);

        $penghuniA = User::factory()->create(['name' => 'Budi Alpha', 'role' => 'penghuni', 'unit_id' => $unitA->id]);
        $penghuniZ = User::factory()->create(['name' => 'Siti Zeta', 'role' => 'penghuni', 'unit_id' => $unitZ->id]);

        $tiketA = TiketLaporan::factory()->create([
            'user_id' => $penghuniA->id,
            'unit_id' => $unitA->id,
            'judul' => 'Alpha AC Rusak',
            'status' => 'pending',
        ]);

        $tiketZ = TiketLaporan::factory()->create([
            'user_id' => $penghuniZ->id,
            'unit_id' => $unitZ->id,
            'judul' => 'Zeta Keran Bocor',
            'status' => 'proses',
        ]);

        RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiketA->id,
            'admin_id' => $adminZ->id,
            'status_update' => 'proses',
            'catatan' => 'Catatan satu.',
        ]);

        RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiketZ->id,
            'admin_id' => $adminA->id,
            'status_update' => 'selesai',
            'catatan' => 'Catatan dua.',
        ]);

        $tiketColumns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'judul', 'name' => 'judul', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'pelapor', 'name' => 'pelapor', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'unit_nama', 'name' => 'unit_nama', 'searchable' => 'true', 'orderable' => 'true'],
        ];

        $this->actingAs($adminA)
            ->getJson(route('penanganan.tiket.data', [
                'columns' => $tiketColumns,
                'search' => ['value' => 'Zeta', 'regex' => 'false'],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pelapor', 'Siti Zeta');

        $this->actingAs($adminA)
            ->getJson(route('penanganan.tiket.data', [
                'columns' => $tiketColumns,
                'order' => [['column' => 2, 'dir' => 'asc']],
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.pelapor', 'Budi Alpha')
            ->assertJsonPath('data.1.pelapor', 'Siti Zeta');

        $this->actingAs($adminA)
            ->getJson(route('penanganan.tiket.data', [
                'columns' => $tiketColumns,
                'order' => [['column' => 3, 'dir' => 'desc']],
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.unit_nama', 'Blok Z-99')
            ->assertJsonPath('data.1.unit_nama', 'Blok A-01');

        $riwayatColumns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
            ['data' => 'tiket_judul', 'name' => 'tiket_judul', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'unit_nama', 'name' => 'unit_nama', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'admin_nama', 'name' => 'admin_nama', 'searchable' => 'true', 'orderable' => 'true'],
        ];

        $this->actingAs($adminA)
            ->getJson(route('penanganan.riwayat.data', [
                'columns' => $riwayatColumns,
                'search' => ['value' => 'Blok Z-99', 'regex' => 'false'],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.unit_nama', 'Blok Z-99');

        $this->actingAs($adminA)
            ->getJson(route('penanganan.riwayat.data', [
                'columns' => $riwayatColumns,
                'order' => [['column' => 1, 'dir' => 'desc']],
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.unit_nama', 'Blok Z-99')
            ->assertJsonPath('data.1.unit_nama', 'Blok A-01');

        $this->actingAs($adminA)
            ->getJson(route('penanganan.riwayat.data', [
                'columns' => $riwayatColumns,
                'order' => [['column' => 2, 'dir' => 'asc']],
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.unit_nama', 'Blok A-01')
            ->assertJsonPath('data.1.unit_nama', 'Blok Z-99');

        $this->actingAs($adminA)
            ->getJson(route('penanganan.riwayat.data', [
                'columns' => $riwayatColumns,
                'order' => [['column' => 3, 'dir' => 'asc']],
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.admin_nama', 'Andi Admin')
            ->assertJsonPath('data.1.admin_nama', 'Zara Admin');
    }

    public function test_penghuni_cannot_view_other_penghuni_tiket_or_riwayat(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unitA = Unit::factory()->terisi()->create();
        $unitB = Unit::factory()->terisi()->create();

        $penghuniA = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unitA->id]);
        $penghuniB = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unitB->id]);

        $tiketA = TiketLaporan::factory()->create([
            'user_id' => $penghuniA->id,
            'unit_id' => $unitA->id,
            'judul' => 'Tiket Milik A',
        ]);

        $riwayatA = RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiketA->id,
            'admin_id' => $admin->id,
            'status_update' => 'proses',
            'catatan' => 'Riwayat privat A.',
        ]);

        $this->actingAs($penghuniB)
            ->get(route('penanganan.tiket.show', $tiketA))
            ->assertForbidden();

        $this->actingAs($penghuniB)
            ->get(route('penanganan.riwayat.show', $riwayatA))
            ->assertForbidden();

        $this->actingAs($penghuniB)
            ->getJson(route('penanganan.tiket.data'))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($penghuniB)
            ->getJson(route('penanganan.riwayat.data'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_tiket_laporan_factory_creates_unit_when_none_exist(): void
    {
        $this->assertSame(0, Unit::count());

        $tiket = TiketLaporan::factory()->create();

        $this->assertNotNull($tiket->unit_id);
        $this->assertSame(1, Unit::count());
    }

    public function test_admin_can_export_riwayat_excel_and_penghuni_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar E-01']);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'AC kurang dingin',
            'status' => 'selesai',
        ]);

        RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiket->id,
            'admin_id' => $admin->id,
            'status_update' => 'selesai',
            'catatan' => 'Freon sudah ditambah dan filter dibersihkan.',
        ]);

        $this->actingAs($penghuni)
            ->get(route('penanganan.riwayat.export-excel'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('penanganan.riwayat.export-excel', [
                'status_update' => 'selesai',
                'unit_id' => $unit->id,
            ]));

        $response->assertOk();
        $response->assertDownload('riwayat-penanganan.xlsx');
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_admin_can_export_tiket_tracking_excel_and_penghuni_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar F-02']);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Stop kontak panas',
            'kategori' => 'listrik',
            'status' => 'pending',
        ]);

        $this->actingAs($penghuni)
            ->get(route('penanganan.tiket.export-excel'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('penanganan.tiket.export-excel', [
                'status' => 'pending',
                'kategori' => 'listrik',
                'unit_id' => $unit->id,
            ]));

        $response->assertOk();
        $response->assertDownload('daftar-tiket-tracking.xlsx');
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_admin_can_export_riwayat_pdf_and_penghuni_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar G-03']);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Engsel pintu lepas',
            'status' => 'selesai',
        ]);

        RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiket->id,
            'admin_id' => $admin->id,
            'status_update' => 'selesai',
            'catatan' => 'Engsel sudah diganti baru.',
        ]);

        $this->actingAs($penghuni)
            ->get(route('penanganan.riwayat.export-pdf'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('penanganan.riwayat.export-pdf', [
                'status_update' => 'selesai',
                'unit_id' => $unit->id,
            ]));

        $response->assertOk();
        $response->assertDownload('riwayat-penanganan.pdf');
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_admin_and_owner_can_export_tiket_tracking_pdf_while_other_penghuni_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unitA = Unit::factory()->terisi()->create();
        $unitB = Unit::factory()->terisi()->create();
        $owner = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unitA->id]);
        $other = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unitB->id]);

        $tiket = TiketLaporan::factory()->create([
            'user_id' => $owner->id,
            'unit_id' => $unitA->id,
            'judul' => 'Kran wastafel bocor',
            'status' => 'proses',
        ]);

        RiwayatPenanganan::create([
            'tiket_laporan_id' => $tiket->id,
            'admin_id' => $admin->id,
            'status_update' => 'proses',
            'catatan' => 'Sedang disiapkan seal baru.',
        ]);

        $this->actingAs($other)
            ->get(route('penanganan.tiket.export-pdf', $tiket))
            ->assertForbidden();

        $adminResponse = $this->actingAs($admin)
            ->get(route('penanganan.tiket.export-pdf', $tiket));
        $adminResponse->assertOk();
        $adminResponse->assertDownload("tracking-tiket-{$tiket->id}.pdf");

        $ownerResponse = $this->actingAs($owner)
            ->get(route('penanganan.tiket.export-pdf', $tiket));
        $ownerResponse->assertOk();
        $ownerResponse->assertDownload("tracking-tiket-{$tiket->id}.pdf");
    }

    public function test_dashboard_kpi_quick_filter_and_admin_quick_note_chips_render_properly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create();
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiket = TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('penanganan.dashboard'))
            ->assertOk()
            ->assertSee('data-kpi-filter="pending"', false)
            ->assertSee('data-kpi-filter="proses"', false)
            ->assertSee('data-kpi-filter="selesai"', false)
            ->assertSee('id="sectionDaftarTiket"', false);

        $this->actingAs($admin)
            ->get(route('penanganan.tiket.show', $tiket))
            ->assertOk()
            ->assertSee('data-quick-note=', false)
            ->assertSee('Teknisi dijadwalkan');

        $this->actingAs($penghuni)
            ->get(route('penanganan.tiket.show', $tiket))
            ->assertOk()
            ->assertDontSee('data-quick-note=', false);
    }

    public function test_chart_data_endpoint_and_sla_metrics_respect_role_isolation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unitA = Unit::factory()->terisi()->create();
        $unitB = Unit::factory()->terisi()->create();
        $penghuniA = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unitA->id]);
        $penghuniB = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unitB->id]);

        // Tiket terlambat (> 3 hari belum selesai) milik Penghuni A
        TiketLaporan::factory()->create([
            'user_id' => $penghuniA->id,
            'unit_id' => $unitA->id,
            'status' => 'pending',
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(5),
        ]);

        // Tiket selesai milik Penghuni B
        TiketLaporan::factory()->create([
            'user_id' => $penghuniB->id,
            'unit_id' => $unitB->id,
            'status' => 'selesai',
            'created_at' => now()->subDays(1),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('penanganan.dashboard'))
            ->assertOk()
            ->assertSee('50% (1/2)')
            ->assertSee('1 Tiket Terlambat');

        $this->actingAs($penghuniB)
            ->get(route('penanganan.dashboard'))
            ->assertOk()
            ->assertSee('100% (1/1)')
            ->assertSee('SLA Aman');

        $adminChart = $this->actingAs($admin)
            ->getJson(route('penanganan.chart-data', ['days' => 7]))
            ->assertOk()
            ->assertJsonStructure(['days', 'labels', 'masuk', 'selesai'])
            ->assertJsonPath('days', 7)
            ->assertJsonCount(7, 'labels');

        $this->assertSame(2, array_sum($adminChart->json('masuk')));
        $this->assertSame(1, array_sum($adminChart->json('selesai')));

        $penghuniBChart = $this->actingAs($penghuniB)
            ->getJson(route('penanganan.chart-data', ['days' => 7]))
            ->assertOk();

        $this->assertSame(1, array_sum($penghuniBChart->json('masuk')));
        $this->assertSame(1, array_sum($penghuniBChart->json('selesai')));
    }

    public function test_admin_can_export_tiket_tracking_list_pdf_and_penghuni_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar H-04']);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Saklar lampu kamar macet',
            'kategori' => 'listrik',
            'status' => 'proses',
        ]);

        $this->actingAs($penghuni)
            ->get(route('penanganan.tiket.export-list-pdf'))
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->get(route('penanganan.tiket.export-list-pdf', [
                'status' => 'proses',
                'kategori' => 'listrik',
                'unit_id' => $unit->id,
            ]));

        $response->assertOk();
        $response->assertDownload('daftar-tiket-tracking.pdf');
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_overdue_badge_and_photo_lightbox_modal_render_properly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create();
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tiketTerlambat = TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Atap bocor lama',
            'status' => 'pending',
            'created_at' => now()->subDays(5),
        ]);

        $tiketSelesai = TiketLaporan::factory()->create([
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Kunci pintu sudah beres',
            'status' => 'selesai',
            'created_at' => now()->subDays(6),
        ]);

        $this->actingAs($admin)
            ->get(route('penanganan.dashboard'))
            ->assertOk()
            ->assertSee('Terlambat');

        $json = $this->actingAs($admin)
            ->getJson(route('penanganan.tiket.data'))
            ->assertOk()
            ->json('data');

        $rowTerlambat = collect($json)->firstWhere('judul', $tiketTerlambat->judul);
        $rowSelesai = collect($json)->firstWhere('judul', $tiketSelesai->judul);

        $this->assertStringContainsString('Terlambat', $rowTerlambat['status']);
        $this->assertStringNotContainsString('Terlambat', $rowSelesai['status']);

        $this->actingAs($admin)
            ->get(route('penanganan.tiket.show', $tiketTerlambat))
            ->assertOk()
            ->assertSee('id="photoLightboxModal"', false);
    }
}
