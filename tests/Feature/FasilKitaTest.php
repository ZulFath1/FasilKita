<?php

namespace Tests\Feature;

use App\Enums\StatusLangganan;
use App\Enums\StatusPeminjaman;
use App\Models\Alat;
use App\Models\DetailPeminjamanAlat;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\LanggananService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FasilKitaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render_cleanly(): void
    {
        $this->get('/')->assertOk()->assertSee('FasilKita')->assertSee('Kampus Contoh');
        $this->get('/daftar')->assertOk()->assertSee('Daftarkan Organisasi Anda');
        $this->get('/super-admin/login')->assertOk()->assertSee('Panel Penyedia FasilKita');
        $this->get('/kampus-contoh/login')->assertOk()->assertSee('Email atau NIM');
        $this->get('/kantor-contoh/login')->assertOk()->assertSee('Email atau Nomor Karyawan');
    }

    public function test_authenticated_ui_views_render_without_errors(): void
    {
        $admin = User::where('email', 'admin@kampus.contoh.id')->firstOrFail();
        $mhs = User::where('email', 'dzul@kampus.contoh.id')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@fasilkita.id')->firstOrFail();

        $this->actingAs($mhs)->get('/kampus-contoh/dasbor')->assertOk();
        $this->actingAs($mhs)->get('/kampus-contoh/jadwal')->assertOk();
        $this->actingAs($mhs)->get('/kampus-contoh/katalog-alat')->assertOk();
        $this->actingAs($mhs)->get('/kampus-contoh/peminjaman')->assertOk();
        $this->actingAs($mhs)->get('/kampus-contoh/peminjaman/buat')->assertOk();
        $this->actingAs($mhs)->get('/kampus-contoh/profil')->assertOk();

        $this->actingAs($admin)->get('/kampus-contoh/dasbor')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/verifikasi')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/pengembalian')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/ruangan')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/alat')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/anggota')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/pengaturan')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/langganan')->assertOk();
        $this->actingAs($admin)->get('/kampus-contoh/laporan')->assertOk();

        $this->actingAs($superAdmin)->get('/super-admin/organisasi')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/paket')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/tagihan')->assertOk();
    }

    public function test_tc01_tc02_daftar_organisasi_dan_tolak_slug_duplikat_atau_khusus(): void
    {
        $gratis = Paket::where('nama', 'Gratis')->firstOrFail();

        // TC-01: Daftar organisasi baru
        $res = $this->post('/daftar', [
            'nama_organisasi' => 'Komunitas Riset Borneo',
            'jenis' => 'Komunitas dan Lembaga Sosial',
            'slug' => 'riset-borneo',
            'nama_admin' => 'Ketua Riset',
            'email_admin' => 'ketua@risetborneo.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'paket_id' => $gratis->id,
        ]);

        $res->assertRedirect('/riset-borneo/dasbor');
        $this->assertDatabaseHas('organisasi', ['slug' => 'riset-borneo']);

        // TC-02: Slug duplikat dan slug khusus sistem ditolak
        $this->post('/daftar', [
            'nama_organisasi' => 'Duplikat',
            'jenis' => 'Komunitas dan Lembaga Sosial',
            'slug' => 'riset-borneo',
            'nama_admin' => 'Admin',
            'email_admin' => 'a@b.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'paket_id' => $gratis->id,
        ])->assertSessionHasErrors('slug');

        $this->post('/daftar', [
            'nama_organisasi' => 'Reserved',
            'jenis' => 'Komunitas dan Lembaga Sosial',
            'slug' => 'daftar',
            'nama_admin' => 'Admin',
            'email_admin' => 'a2@b.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'paket_id' => $gratis->id,
        ])->assertSessionHasErrors('slug');
    }

    public function test_tc03_pendaftaran_anggota_dengan_kode_gabung(): void
    {
        // Kode salah ditolak
        $this->post('/studio-nada/daftar-anggota', [
            'kode_gabung' => 'SALAH-999',
            'nama' => 'Anggota Baru',
            'nomor_identitas' => 'ANG-100',
            'email' => 'baru@studio.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('kode_gabung');

        // Kode benar diterima
        $this->post('/studio-nada/daftar-anggota', [
            'kode_gabung' => 'NADA-7K2P',
            'nama' => 'Anggota Baru',
            'nomor_identitas' => 'ANG-100',
            'email' => 'baru@studio.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/studio-nada/dasbor');
    }

    public function test_tc04_tc05_tc06_tc07_isolasi_multi_tenant_4_lapis(): void
    {
        $kampus = Organisasi::where('slug', 'kampus-contoh')->firstOrFail();
        $kantor = Organisasi::where('slug', 'kantor-contoh')->firstOrFail();

        $adminKampus = User::where('email', 'admin@kampus.contoh.id')->firstOrFail();
        $mhsKampus = User::where('email', 'dzul@kampus.contoh.id')->firstOrFail();
        $ruanganKantor = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->firstOrFail();

        // TC-04: Admin Kampus buka detail ruangan milik Kantor lewat URL Kampus -> 404 (Global Scope)
        $this->actingAs($adminKampus)
            ->get("/kampus-contoh/ruangan/{$ruanganKantor->id}")
            ->assertNotFound();

        // TC-05: Pengguna Kampus buka dasbor Kantor -> 403 (EnsureOrganisasiMember)
        $this->actingAs($mhsKampus)
            ->get('/kantor-contoh/dasbor')
            ->assertForbidden();

        // TC-06: Peminjam Kampus kirim ruangan_id milik Kantor (simulasi Postman) -> ditolak validasi
        Storage::fake('local');
        $pdf = UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf');
        $this->actingAs($mhsKampus)
            ->post('/kampus-contoh/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruanganKantor->id,
                'waktu_mulai' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(3)->setTime(11, 0)->format('Y-m-d\TH:i'),
                'keperluan' => 'Uji lintas organisasi',
                'dokumen' => $pdf,
            ])
            ->assertSessionHasErrors('ruangan_id');

        // TC-07: Dua organisasi sama-sama punya kode R-01 dan terpisah
        $this->assertEquals(
            2,
            Ruangan::withoutGlobalScopes()->where('kode_ruangan', 'R-01')->count()
        );
    }

    public function test_tc08_tc09_aturan_dokumen_dan_persetujuan_otomatis(): void
    {
        $kantor = Organisasi::where('slug', 'kantor-contoh')->firstOrFail();
        $kampus = Organisasi::where('slug', 'kampus-contoh')->firstOrFail();
        $andiKantor = User::where('email', 'andi@kantor.contoh.id')->firstOrFail();
        $mhsKampus = User::where('email', 'dzul@kampus.contoh.id')->firstOrFail();
        $ruanganKantor = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->firstOrFail();
        $ruanganKampus = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kampus->id)->where('status', 'tersedia')->firstOrFail();

        // TC-08: Kampus mewajibkan dokumen PDF
        $this->actingAs($mhsKampus)
            ->post('/kampus-contoh/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruanganKampus->id,
                'waktu_mulai' => now()->addDays(4)->setTime(9, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(4)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'keperluan' => 'Rapat tanpa surat',
            ])
            ->assertSessionHasErrors('dokumen');

        // TC-09: Kantor tanpa dokumen & mode otomatis -> langsung disetujui
        $this->actingAs($andiKantor)
            ->post('/kantor-contoh/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruanganKantor->id,
                'waktu_mulai' => now()->addDays(4)->setTime(9, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(4)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'keperluan' => 'Rapat mingguan tim produk',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('peminjaman', [
            'organisasi_id' => $kantor->id,
            'keperluan' => 'Rapat mingguan tim produk',
            'status' => StatusPeminjaman::Disetujui->value,
        ]);
    }

    public function test_tc10_tc11_tc12_tc13_batas_paket_konfirmasi_kedaluwarsa_dan_penangguhan(): void
    {
        $studio = Organisasi::where('slug', 'studio-nada')->firstOrFail();
        $adminStudio = User::where('email', 'admin@studionada.contoh.id')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@fasilkita.id')->firstOrFail();

        // TC-10: Studio Nada (Gratis, 2/3 ruangan) -> ruangan ke-3 diterima, ke-4 ditolak
        $this->actingAs($adminStudio)
            ->post('/studio-nada/ruangan', [
                'kode_ruangan' => 'STD-3',
                'nama_ruangan' => 'Studio C',
                'lokasi' => 'Lantai 2',
                'kapasitas' => 6,
                'status' => 'tersedia',
            ])
            ->assertRedirect('/studio-nada/ruangan');

        $this->actingAs($adminStudio)
            ->post('/studio-nada/ruangan', [
                'kode_ruangan' => 'STD-4',
                'nama_ruangan' => 'Studio D',
                'lokasi' => 'Lantai 2',
                'kapasitas' => 6,
                'status' => 'tersedia',
            ])
            ->assertSessionHasErrors('paket');

        // TC-11: Super admin konfirmasi tagihan INV-0007 (paket Dasar -> 15 ruangan)
        $tagihan = Langganan::where('nomor_tagihan', 'INV-0007')->firstOrFail();
        $this->actingAs($superAdmin)
            ->post("/super-admin/tagihan/{$tagihan->id}/konfirmasi")
            ->assertRedirect();

        $this->actingAs($adminStudio)
            ->post('/studio-nada/ruangan', [
                'kode_ruangan' => 'STD-4',
                'nama_ruangan' => 'Studio D',
                'lokasi' => 'Lantai 2',
                'kapasitas' => 6,
                'status' => 'tersedia',
            ])
            ->assertRedirect('/studio-nada/ruangan');

        // TC-12: Kedaluwarsa kembali ke Gratis, 4 ruangan lama tetap utuh
        $tagihan->refresh();
        $tagihan->update(['berakhir_pada' => now()->subDay()]);
        app(LanggananService::class)->cekMasaAktifSemua();

        $this->assertEquals(StatusLangganan::Berakhir, $tagihan->fresh()->status);
        $this->assertEquals(4, Ruangan::withoutGlobalScopes()->where('organisasi_id', $studio->id)->count());

        // TC-13: Super admin menangguhkan Studio Nada -> halaman diblokir 403, Kampus tetap normal
        $this->actingAs($superAdmin)
            ->patch("/super-admin/organisasi/{$studio->id}/status")
            ->assertRedirect();

        $this->get('/studio-nada/login')->assertForbidden();
        $this->get('/kampus-contoh/login')->assertOk();
    }

    public function test_tc16_tc17_bentrok_dan_batas_waktu_tepat_serta_alat_terlambat(): void
    {
        $kantor = Organisasi::where('slug', 'kantor-contoh')->firstOrFail();
        $andi = User::where('email', 'andi@kantor.contoh.id')->firstOrFail();
        $ruang = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->firstOrFail();
        $alat = Alat::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->firstOrFail();

        $mulai1 = now()->addDays(5)->setTime(9, 0);
        $selesai1 = now()->addDays(5)->setTime(10, 0);

        $this->actingAs($andi)->post('/kantor-contoh/peminjaman', [
            'jenis' => 'ruangan',
            'ruangan_id' => $ruang->id,
            'waktu_mulai' => $mulai1->format('Y-m-d\TH:i'),
            'waktu_selesai' => $selesai1->format('Y-m-d\TH:i'),
            'keperluan' => 'Sesi Pertama',
        ])->assertRedirect();

        // TC-16: Beririsan 09:30–10:30 ditolak
        $this->actingAs($andi)->post('/kantor-contoh/peminjaman', [
            'jenis' => 'ruangan',
            'ruangan_id' => $ruang->id,
            'waktu_mulai' => now()->addDays(5)->setTime(9, 30)->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addDays(5)->setTime(10, 30)->format('Y-m-d\TH:i'),
            'keperluan' => 'Sesi Bentrok',
        ])->assertSessionHasErrors('ruangan_id');

        // TC-17: Tepat setelah selesai 10:00–11:00 diterima
        $this->actingAs($andi)->post('/kantor-contoh/peminjaman', [
            'jenis' => 'ruangan',
            'ruangan_id' => $ruang->id,
            'waktu_mulai' => now()->addDays(5)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addDays(5)->setTime(11, 0)->format('Y-m-d\TH:i'),
            'keperluan' => 'Sesi Berikutnya',
        ])->assertRedirect();

        // Aturan alat terlambat dikembalikan tetap mengurangi stok
        $lateBooking = Peminjaman::withoutGlobalScopes()->create([
            'organisasi_id' => $kantor->id,
            'kode_peminjaman' => 'PJM-LATE',
            'user_id' => $andi->id,
            'ruangan_id' => null,
            'waktu_mulai' => now()->subDays(2),
            'waktu_selesai' => now()->subDay(),
            'keperluan' => 'Belum dikembalikan',
            'status' => StatusPeminjaman::Disetujui,
        ]);
        DetailPeminjamanAlat::create([
            'peminjaman_id' => $lateBooking->id,
            'alat_id' => $alat->id,
            'jumlah' => 2,
        ]);

        $stok = app(AvailabilityService::class)->sisaStokAlat(
            $kantor->id,
            $alat,
            now()->addDays(6)->setTime(9, 0),
            now()->addDays(6)->setTime(11, 0),
        );

        $this->assertEquals(2, $stok['terlambat']);
        $this->assertEquals($alat->jumlah_total - 2, $stok['sisa']);
    }

    public function test_tc22_tc24_rbac_dan_throttle_login(): void
    {
        $mhs = User::where('email', 'dzul@kampus.contoh.id')->firstOrFail();

        // TC-22: Peminjam buka halaman admin ruangan -> 403
        $this->actingAs($mhs)
            ->get('/kampus-contoh/ruangan')
            ->assertForbidden();

        // TC-24: Salah password 6x dalam 1 menit -> ditunda
        auth()->logout();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/kampus-contoh/login', [
                'identifier' => 'dzul@kampus.contoh.id',
                'password' => 'salah-terus',
            ]);
        }
        $res6 = $this->post('/kampus-contoh/login', [
            'identifier' => 'dzul@kampus.contoh.id',
            'password' => 'salah-terus',
        ]);
        $res6->assertSessionHasErrors('identifier');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('identifier'));
    }
}
