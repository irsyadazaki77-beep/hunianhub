<?php

namespace Tests\Feature;

use App\Models\TagihanIuran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TagihanIuranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_redirected_to_login_when_accessing_tagihan(): void
    {
        $this->get(route('tagihan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_crud_tagihan_and_prevent_duplicate_unit_periode(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create(['nominal_iuran' => 850000]);
        $penghuni = User::factory()->create([
            'role' => 'penghuni',
            'unit_id' => $unit->id,
        ]);

        // Index
        $this->actingAs($admin)
            ->get(route('tagihan.index'))
            ->assertOk();

        // Store
        $this->actingAs($admin)
            ->post(route('tagihan.store'), [
                'unit_id' => $unit->id,
                'periode' => 'Januari 2027',
                'nominal' => 850000,
            ])
            ->assertRedirect(route('tagihan.index'));

        $this->assertDatabaseHas('tagihan_iurans', [
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
            'periode' => 'Januari 2027',
            'nominal' => 850000,
            'status' => 'belum_bayar',
        ]);

        // Cegah duplikat unit + periode
        $this->actingAs($admin)
            ->post(route('tagihan.store'), [
                'unit_id' => $unit->id,
                'periode' => 'Januari 2027',
                'nominal' => 850000,
            ])
            ->assertSessionHasErrors('periode');

        $tagihan = TagihanIuran::firstOrFail();

        // Update
        $this->actingAs($admin)
            ->put(route('tagihan.update', $tagihan), [
                'periode' => 'Januari 2027',
                'nominal' => 900000,
                'status' => 'lunas',
            ])
            ->assertRedirect(route('tagihan.index'));

        $tagihan->refresh();
        $this->assertEquals(900000, $tagihan->nominal);
        $this->assertEquals('lunas', $tagihan->status);
        $this->assertNotNull($tagihan->tanggal_bayar);

        // Destroy
        $this->actingAs($admin)
            ->delete(route('tagihan.destroy', $tagihan))
            ->assertRedirect(route('tagihan.index'));

        $this->assertDatabaseMissing('tagihan_iurans', ['id' => $tagihan->id]);
    }

    public function test_admin_can_generate_tagihan_bulanan_without_duplicates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $unit1 = Unit::factory()->terisi()->create(['nominal_iuran' => 850000]);
        $unit2 = Unit::factory()->terisi()->create(['nominal_iuran' => 150000]);
        $penghuni1 = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit1->id]);
        User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit2->id]);

        TagihanIuran::factory()->belumBayar()->create([
            'unit_id' => $unit1->id,
            'user_id' => $penghuni1->id,
            'periode' => 'Februari 2027',
            'nominal' => 850000,
        ]);

        $this->actingAs($admin)
            ->post(route('tagihan.generate'), ['periode' => 'Februari 2027'])
            ->assertRedirect();

        $this->assertEquals(2, TagihanIuran::where('periode', 'Februari 2027')->count());
    }

    public function test_penghuni_only_sees_own_tagihan_and_is_blocked_from_admin_or_other_users_bills(): void
    {
        $unit1 = Unit::factory()->terisi()->create();
        $unit2 = Unit::factory()->terisi()->create();
        $penghuni1 = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit1->id]);
        $penghuni2 = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit2->id]);

        TagihanIuran::factory()->belumBayar()->create([
            'unit_id' => $unit1->id,
            'user_id' => $penghuni1->id,
            'periode' => 'Maret 2027',
        ]);

        $tagihanOrangLain = TagihanIuran::factory()->belumBayar()->create([
            'unit_id' => $unit2->id,
            'user_id' => $penghuni2->id,
            'periode' => 'April 2027',
        ]);

        $this->actingAs($penghuni1)
            ->get(route('tagihan.index'))
            ->assertOk()
            ->assertSee('Maret 2027')
            ->assertDontSee('April 2027');

        $this->actingAs($penghuni1)
            ->get(route('tagihan.show', $tagihanOrangLain))
            ->assertForbidden();

        $this->actingAs($penghuni1)
            ->get(route('tagihan.create'))
            ->assertForbidden();

        $this->actingAs($penghuni1)
            ->get(route('tagihan.laporan-pdf'))
            ->assertForbidden();
    }

    public function test_penghuni_can_upload_bukti_and_admin_can_reject_or_verify(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create();
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);
        $tagihan = TagihanIuran::factory()->belumBayar()->create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
        ]);

        // Penghuni upload bukti pertama
        $file1 = UploadedFile::fake()->create('bukti-1.pdf', 150, 'application/pdf');
        $this->actingAs($penghuni)
            ->post(route('tagihan.upload-bukti', $tagihan), ['bukti_bayar' => $file1])
            ->assertRedirect(route('tagihan.show', $tagihan));

        $tagihan->refresh();
        $this->assertEquals('menunggu_verifikasi', $tagihan->status);
        $this->assertNotNull($tagihan->bukti_bayar);
        Storage::disk('public')->assertExists($tagihan->bukti_bayar);

        // Admin tolak bukti -> file terhapus & status kembali belum_bayar
        $pathLama = $tagihan->bukti_bayar;
        $this->actingAs($admin)
            ->patch(route('tagihan.tolak', $tagihan))
            ->assertRedirect(route('tagihan.show', $tagihan));

        $tagihan->refresh();
        $this->assertEquals('belum_bayar', $tagihan->status);
        $this->assertNull($tagihan->bukti_bayar);
        Storage::disk('public')->assertMissing($pathLama);

        // Penghuni upload ulang lalu Admin verifikasi Lunas
        $file2 = UploadedFile::fake()->create('bukti-2.pdf', 150, 'application/pdf');
        $this->actingAs($penghuni)
            ->post(route('tagihan.upload-bukti', $tagihan), ['bukti_bayar' => $file2])
            ->assertRedirect(route('tagihan.show', $tagihan));

        $this->actingAs($admin)
            ->patch(route('tagihan.verifikasi', $tagihan))
            ->assertRedirect(route('tagihan.show', $tagihan));

        $tagihan->refresh();
        $this->assertEquals('lunas', $tagihan->status);
        $this->assertNotNull($tagihan->tanggal_bayar);
    }

    public function test_kuitansi_pdf_and_laporan_bulanan_pdf_work_properly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar A-01']);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tagihanBelum = TagihanIuran::factory()->belumBayar()->create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
            'periode' => 'November 2026',
        ]);

        $tagihanLunas = TagihanIuran::factory()->lunas()->create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
            'periode' => 'Desember 2026',
        ]);

        // Belum lunas tidak boleh cetak kuitansi
        $this->actingAs($penghuni)
            ->get(route('tagihan.kuitansi-pdf', $tagihanBelum))
            ->assertRedirect(route('tagihan.show', $tagihanBelum))
            ->assertSessionHas('error');

        // Sudah lunas -> Penghuni bisa download kuitansi PDF (route utama & route alias dashboard)
        $this->actingAs($penghuni)
            ->get(route('tagihan.kuitansi-pdf', $tagihanLunas))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($penghuni)
            ->get(route('tagihan.pdf', $tagihanLunas))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Admin bisa download Laporan Bulanan PDF
        $this->actingAs($admin)
            ->get(route('tagihan.laporan-pdf', ['periode' => 'Desember 2026']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_search_tagihan_by_unit_or_penghuni_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $unitMelati = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar Melati-01']);
        $unitMawar = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar Mawar-02']);

        $budi = User::factory()->create(['name' => 'Budi Pratama', 'role' => 'penghuni', 'unit_id' => $unitMelati->id]);
        $siti = User::factory()->create(['name' => 'Siti Aminah', 'role' => 'penghuni', 'unit_id' => $unitMawar->id]);

        TagihanIuran::factory()->belumBayar()->create(['unit_id' => $unitMelati->id, 'user_id' => $budi->id]);
        TagihanIuran::factory()->belumBayar()->create(['unit_id' => $unitMawar->id, 'user_id' => $siti->id]);

        $this->actingAs($admin)
            ->get(route('tagihan.index', ['search' => 'Melati']))
            ->assertOk()
            ->assertSee('Kamar Melati-01')
            ->assertDontSee('Kamar Mawar-02');

        $this->actingAs($admin)
            ->get(route('tagihan.index', ['search' => 'Siti']))
            ->assertOk()
            ->assertSee('Kamar Mawar-02')
            ->assertDontSee('Kamar Melati-01');
    }

    public function test_upload_bukti_rejects_invalid_file_type_and_blocks_already_paid_bill(): void
    {
        Storage::fake('public');

        $unit = Unit::factory()->terisi()->create();
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tagihanBelum = TagihanIuran::factory()->belumBayar()->create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
        ]);

        // File .txt ditolak validasi mimes
        $invalidFile = UploadedFile::fake()->create('catatan.txt', 10, 'text/plain');
        $this->actingAs($penghuni)
            ->post(route('tagihan.upload-bukti', $tagihanBelum), ['bukti_bayar' => $invalidFile])
            ->assertSessionHasErrors('bukti_bayar');

        // Tagihan sudah lunas tidak boleh diunggah ulang
        $tagihanLunas = TagihanIuran::factory()->lunas()->create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
        ]);

        $validFile = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($penghuni)
            ->post(route('tagihan.upload-bukti', $tagihanLunas), ['bukti_bayar' => $validFile])
            ->assertSessionHas('error');

        $this->assertEquals('lunas', $tagihanLunas->fresh()->status);
    }

    public function test_admin_cannot_reject_paid_bill_and_can_preview_laporan_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unit = Unit::factory()->terisi()->create();
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $tagihanLunas = TagihanIuran::factory()->lunas()->create([
            'unit_id' => $unit->id,
            'user_id' => $penghuni->id,
            'periode' => 'Desember 2026',
        ]);

        // Admin tidak bisa menolak tagihan yang sudah lunas
        $this->actingAs($admin)
            ->patch(route('tagihan.tolak', $tagihanLunas))
            ->assertSessionHas('error');

        $this->assertEquals('lunas', $tagihanLunas->fresh()->status);

        // Admin bisa preview laporan PDF langsung di browser
        $this->actingAs($admin)
            ->get(route('tagihan.laporan-pdf', ['periode' => 'Desember 2026', 'preview' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
