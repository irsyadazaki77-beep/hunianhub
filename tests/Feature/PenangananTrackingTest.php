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
    }
}
