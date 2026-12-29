<?php

namespace Tests\Feature;

use App\Models\RiwayatHunian;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndUnitTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'email' => 'admin.test@hunianhub.test',
        ]);
    }

    private function createPenghuni(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'penghuni',
            'status_lapor_rt' => 'belum_lapor',
        ], $overrides));
    }

    public function test_login_redirects_according_to_role_and_logout_works(): void
    {
        $admin = $this->createAdmin();
        $penghuni = $this->createPenghuni(['email' => 'p1@hunianhub.test']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $penghuni->email,
            'password' => 'password',
        ])->assertRedirect(route('penghuni.dashboard'));
    }

    public function test_register_locks_selected_unit_and_creates_riwayat_hunian(): void
    {
        $unit = Unit::factory()->kosong()->create(['nama_unit' => 'Kamar Z-01']);

        $response = $this->post('/register', [
            'name' => 'Andi Pratama',
            'email' => 'andi@hunianhub.test',
            'no_hp' => '081234567890',
            'nik' => '3578010101010001',
            'asal_daerah' => 'Surabaya',
            'status_penghuni' => 'mahasiswa',
            'tanggal_masuk' => now()->toDateString(),
            'unit_id' => $unit->id,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('penghuni.dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('terisi', $unit->fresh()->status);

        $user = User::where('email', 'andi@hunianhub.test')->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $user->status_lapor_rt);
        $this->assertDatabaseHas('riwayat_hunians', [
            'unit_id' => $unit->id,
            'user_id' => $user->id,
            'status' => 'aktif',
        ]);
    }

    public function test_register_rejects_duplicate_nik(): void
    {
        $this->createPenghuni(['nik' => '3578010101019999']);

        $this->post('/register', [
            'name' => 'Duplikat NIK',
            'email' => 'dup@hunianhub.test',
            'nik' => '3578010101019999',
            'asal_daerah' => 'Malang',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('nik');
    }

    public function test_admin_cannot_change_occupied_unit_to_kosong(): void
    {
        $admin = $this->createAdmin();
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar A-99']);
        $this->createPenghuni(['unit_id' => $unit->id]);

        $this->actingAs($admin)
            ->put(route('units.update', $unit), [
                'nama_unit' => 'Kamar A-99',
                'tipe' => $unit->tipe,
                'nominal_iuran' => $unit->nominal_iuran,
                'status' => 'kosong',
            ])
            ->assertRedirect(route('units.index'))
            ->assertSessionHas('error');

        $this->assertSame('terisi', $unit->fresh()->status);
    }

    public function test_admin_can_create_update_unit_with_facilities_and_delete_empty_unit(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('units.store'), [
                'nama_unit' => 'Kamar VIP-01',
                'tipe' => 'kamar',
                'nominal_iuran' => 1250000,
                'status' => 'kosong',
                'luas_m2' => 20,
                'kapasitas' => 2,
                'fasilitas' => 'AC, Wi-Fi, Kamar Mandi Dalam',
            ])
            ->assertRedirect(route('units.index'))
            ->assertSessionHas('success');

        $unit = Unit::where('nama_unit', 'Kamar VIP-01')->firstOrFail();
        $this->assertSame(['AC', 'Wi-Fi', 'Kamar Mandi Dalam'], $unit->fasilitasList());

        $this->actingAs($admin)
            ->delete(route('units.destroy', $unit))
            ->assertRedirect(route('units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }

    public function test_profile_resets_rt_status_when_nik_changed_and_ktp_is_private(): void
    {
        Storage::fake('local');

        $admin = $this->createAdmin();
        $owner = $this->createPenghuni([
            'nik' => '3578010101010010',
            'asal_daerah' => 'Bandung',
            'status_lapor_rt' => 'tercatat_rt',
        ]);
        $other = $this->createPenghuni();

        $this->actingAs($owner)
            ->put(route('profile.update'), [
                'name' => $owner->name,
                'nik' => '3578010101010020',
                'asal_daerah' => 'Bandung',
                'foto_ktp' => UploadedFile::fake()->image('ktp.jpg'),
            ])
            ->assertRedirect(route('profile.edit'));

        $owner->refresh();
        $this->assertSame('menunggu_verifikasi', $owner->status_lapor_rt);
        $this->assertNotNull($owner->foto_ktp_path);
        Storage::disk('local')->assertExists($owner->foto_ktp_path);

        // Owner & Admin allowed, other penghuni forbidden
        $this->actingAs($owner)->get(route('ktp.show', $owner))->assertOk();
        $this->actingAs($admin)->get(route('ktp.show', $owner))->assertOk();
        $this->actingAs($other)->get(route('ktp.show', $owner))->assertForbidden();
    }

    public function test_admin_can_assign_move_and_checkout_penghuni(): void
    {
        $admin = $this->createAdmin();
        $unitA = Unit::factory()->kosong()->create(['nama_unit' => 'Unit A']);
        $unitB = Unit::factory()->kosong()->create(['nama_unit' => 'Unit B']);
        $penghuni = $this->createPenghuni(['unit_id' => null]);

        // Assign to Unit A
        $this->actingAs($admin)
            ->patch(route('admin.penghuni.assign-unit', $penghuni), ['unit_id' => $unitA->id])
            ->assertSessionHas('success');

        $this->assertSame($unitA->id, $penghuni->fresh()->unit_id);
        $this->assertSame('terisi', $unitA->fresh()->status);

        // Move to Unit B
        $this->actingAs($admin)
            ->patch(route('admin.penghuni.assign-unit', $penghuni), ['unit_id' => $unitB->id])
            ->assertSessionHas('success');

        $this->assertSame($unitB->id, $penghuni->fresh()->unit_id);
        $this->assertSame('kosong', $unitA->fresh()->status);
        $this->assertSame('terisi', $unitB->fresh()->status);

        // Check-out from Unit B
        $this->actingAs($admin)
            ->patch(route('admin.penghuni.checkout', $penghuni))
            ->assertSessionHas('success');

        $this->assertNull($penghuni->fresh()->unit_id);
        $this->assertSame('kosong', $unitB->fresh()->status);
        $this->assertSame(2, RiwayatHunian::where('user_id', $penghuni->id)->count());
    }

    public function test_role_authorization_and_exports(): void
    {
        $admin = $this->createAdmin();
        $penghuni = $this->createPenghuni();

        $this->actingAs($penghuni)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($penghuni)->get(route('units.index'))->assertForbidden();
        $this->actingAs($penghuni)->get(route('admin.penghuni.index'))->assertForbidden();
        $this->actingAs($penghuni)->get(route('admin.penghuni.csv'))->assertForbidden();
        $this->actingAs($penghuni)->get(route('admin.penghuni.excel'))->assertForbidden();
        $this->actingAs($penghuni)->get(route('admin.penghuni.pdf'))->assertForbidden();

        $this->actingAs($admin)->get(route('penghuni.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.penghuni.csv'))->assertOk();
        $this->actingAs($admin)->get(route('admin.penghuni.excel'))
            ->assertOk()
            ->assertDownload('rekap-penduduk-nonpermanen-rtrw.xlsx');
        $this->actingAs($admin)->get(route('admin.penghuni.pdf'))->assertOk();
    }

    public function test_password_reset_flow(): void
    {
        $user = $this->createPenghuni(['email' => 'reset@hunianhub.test']);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_csv_export_sanitizes_formula_injection(): void
    {
        $admin = $this->createAdmin();
        $this->createPenghuni([
            'name' => '=cmd|calc',
            'asal_daerah' => '+62Malicious',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.penghuni.csv'));
        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=cmd|calc", $content);
        $this->assertStringContainsString("'+62Malicious", $content);
    }

    public function test_overdue_lapor_rt_detection_and_assign_unit_rejects_occupied(): void
    {
        $admin = $this->createAdmin();
        $occupiedUnit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar Z-99']);
        $overdueUser = $this->createPenghuni([
            'status_lapor_rt' => 'belum_lapor',
            'tanggal_masuk' => now()->subDays(3)->toDateString(),
        ]);

        $this->assertTrue($overdueUser->isOverdueLaporRt());

        $this->actingAs($admin)
            ->patch(route('admin.penghuni.assign-unit', $overdueUser), [
                'unit_id' => $occupiedUnit->id,
            ])
            ->assertSessionHasErrors('unit_id');
    }

    public function test_password_reset_request_returns_generic_status_without_enumeration(): void
    {
        $this->post(route('password.email'), [
            'email' => 'tidakada@hunianhub.test',
        ])->assertSessionHas('status')
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_record_batch_penyerahan_rt_and_penghuni_sees_timeline_and_pdf(): void
    {
        $admin = $this->createAdmin();
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar R-01']);
        $penghuni = $this->createPenghuni([
            'unit_id' => $unit->id,
            'nik' => '3578010101010099',
            'asal_daerah' => 'Surabaya',
            'status_penghuni' => 'mahasiswa',
            'status_lapor_rt' => 'tercatat_rt',
        ]);
        $belum = $this->createPenghuni([
            'status_lapor_rt' => 'belum_lapor',
            'asal_daerah' => 'Malang',
        ]);

        // Penghuni belum tercatat tidak bisa unduh surat bukti
        $this->actingAs($belum)
            ->get(route('penghuni.surat-lapor'))
            ->assertRedirect();

        // Admin mencatat batch penyerahan RT/RW
        $this->actingAs($admin)
            ->post(route('admin.penghuni.penyerahan.store'), [
                'tanggal_setor' => '2026-12-29',
                'tujuan_rt' => 'RT 04 / RW 02',
                'catatan' => 'Diserahkan langsung ke pengurus RT.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $penghuni->refresh();
        $this->assertNotNull($penghuni->penyerahan_rt_id);
        $this->assertEquals('RT04/2026/12/001', $penghuni->penyerahanRt->nomor_surat);
        $this->assertNull($belum->fresh()->penyerahan_rt_id);

        // Batch kosong lagi harus memberi peringatan
        $this->actingAs($admin)
            ->post(route('admin.penghuni.penyerahan.store'), [
                'tanggal_setor' => '2026-12-29',
                'tujuan_rt' => 'RT 04 / RW 02',
            ])
            ->assertRedirect()
            ->assertSessionHas('warning');

        // Dashboard penghuni menampilkan nomor surat batch & tombol unduh bukti PDF
        $this->actingAs($penghuni)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('RT04/2026/12/001')
            ->assertSee('Unduh Bukti PDF');

        // Penghuni tercatat bisa mengunduh surat bukti lapor PDF sendiri
        $this->actingAs($penghuni)
            ->get(route('penghuni.surat-lapor'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Batal verifikasi melepas tautan batch penyerahan
        $this->actingAs($admin)
            ->patch(route('admin.penghuni.batal-verifikasi', $penghuni))
            ->assertRedirect();

        $this->assertNull($penghuni->fresh()->penyerahan_rt_id);
    }

    public function test_masa_tinggal_status_helper_and_admin_demografi(): void
    {
        $admin = $this->createAdmin();
        $lewat = $this->createPenghuni([
            'name' => 'Penghuni Lewat',
            'estimasi_selesai' => now()->subDays(3)->toDateString(),
            'status_penghuni' => 'mahasiswa',
            'asal_daerah' => 'Surabaya',
        ]);
        $segera = $this->createPenghuni([
            'name' => 'Penghuni Segera',
            'estimasi_selesai' => now()->addDays(7)->toDateString(),
            'status_penghuni' => 'pekerja',
            'asal_daerah' => 'Surabaya',
        ]);
        $normal = $this->createPenghuni([
            'name' => 'Penghuni Normal',
            'estimasi_selesai' => now()->addDays(60)->toDateString(),
            'status_penghuni' => 'mahasiswa',
            'asal_daerah' => 'Malang',
        ]);

        $this->assertSame('lewat', $lewat->masaTinggalStatus());
        $this->assertSame('segera', $segera->masaTinggalStatus());
        $this->assertNull($normal->masaTinggalStatus());

        $this->actingAs($admin)
            ->get(route('admin.penghuni.index'))
            ->assertOk()
            ->assertSee('Top 3 Asal Daerah')
            ->assertSee('Komposisi Penghuni')
            ->assertSee('Lewat Estimasi')
            ->assertSee('Segera Berakhir');

        $this->actingAs($admin)
            ->get(route('admin.penghuni.index', ['masa_tinggal' => 'lewat']))
            ->assertOk()
            ->assertSee('Penghuni Lewat')
            ->assertDontSee('Penghuni Normal');
    }

    public function test_public_qr_verification_page_hides_sensitive_data_and_rejects_invalid_code(): void
    {
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar Q-07']);
        $penghuni = $this->createPenghuni([
            'name' => 'Raka Pratama',
            'email' => 'raka.rahasia@hunianhub.test',
            'no_hp' => '081234567899',
            'nik' => '3578999988887777',
            'asal_daerah' => 'Bandung',
            'status_penghuni' => 'mahasiswa',
            'unit_id' => $unit->id,
            'status_lapor_rt' => 'tercatat_rt',
            'foto_ktp_path' => 'ktp/rahasia.jpg',
        ]);

        // Pastikan kode dibuat saat mencetak bukti lapor PDF
        $this->actingAs($penghuni)
            ->get(route('penghuni.surat-lapor'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $kode = $penghuni->fresh()->kode_verifikasi_lapor;
        $this->assertNotEmpty($kode);

        // Akses publik tanpa login menampilkan status & menyembunyikan data sensitif
        auth()->logout();
        $this->get(route('lapor.verifikasi', $kode))
            ->assertOk()
            ->assertSee('Raka Pratama')
            ->assertSee('Kamar Q-07')
            ->assertSee('Bandung')
            ->assertDontSee('3578999988887777')
            ->assertDontSee('raka.rahasia@hunianhub.test')
            ->assertDontSee('081234567899')
            ->assertDontSee('ktp/rahasia.jpg');

        // Kode tidak valid mengembalikan 404
        $this->get(route('lapor.verifikasi', '00000000-0000-0000-0000-000000000000'))
            ->assertNotFound()
            ->assertSee('Kode Verifikasi Tidak Valid');
    }
}
