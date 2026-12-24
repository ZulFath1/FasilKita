<?php

namespace Tests\Feature;

use App\Enums\StatusLangganan;
use App\Enums\StatusPeminjaman;
use App\Enums\UserRole;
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
use Illuminate\Support\Facades\DB;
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

    public function test_seeded_roles_and_realistic_dummy_data_counts(): void
    {
        $this->assertGreaterThanOrEqual(2, User::where('role', UserRole::SuperAdmin->value)->count());
        $this->assertGreaterThanOrEqual(6, User::where('role', UserRole::Admin->value)->count());
        $this->assertGreaterThanOrEqual(5, User::where('role', UserRole::Petugas->value)->count());
        $this->assertGreaterThanOrEqual(12, User::where('role', UserRole::Peminjam->value)->count());

        $kampus = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $kantor = Organisasi::where('slug', 'borneo-digital')->firstOrFail();

        $this->assertEquals(10, Ruangan::withoutGlobalScopes()->where('organisasi_id', $kampus->id)->count());
        $this->assertEquals(10, Alat::withoutGlobalScopes()->where('organisasi_id', $kampus->id)->count());
        $this->assertEquals(10, Peminjaman::withoutGlobalScopes()->where('organisasi_id', $kampus->id)->count());

        $this->assertEquals(10, Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->count());
        $this->assertEquals(10, Alat::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->count());
    }

    public function test_public_pages_render_cleanly(): void
    {
        $this->get('/')->assertOk()->assertSee('FasilKita')->assertSee('Fakultas Teknik ULM');
        $this->get('/daftar')->assertOk()->assertSee('Daftarkan Organisasi Anda');
        $this->get('/super-admin/login')->assertOk()->assertSee('Panel Penyedia FasilKita');
        $this->get('/ft-ulm/login')->assertOk()->assertSee('Email atau NIM');
        $this->get('/borneo-digital/login')->assertOk()->assertSee('Email atau Nomor Karyawan');
    }

    public function test_authenticated_ui_views_render_without_errors(): void
    {
        $admin = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();
        $petugas = User::where('email', 'petugas@ftulm.ac.id')->firstOrFail();
        $mhs = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@fasilkita.id')->firstOrFail();

        $this->actingAs($mhs)->get('/ft-ulm/dasbor')->assertOk();
        $this->actingAs($mhs)->get('/ft-ulm/jadwal')->assertOk();
        $this->actingAs($mhs)->get('/ft-ulm/katalog-alat')->assertOk();
        $this->actingAs($mhs)->get('/ft-ulm/peminjaman')->assertOk();
        $this->actingAs($mhs)->get('/ft-ulm/peminjaman/buat')->assertOk();
        $this->actingAs($mhs)->get('/ft-ulm/profil')->assertOk();

        $this->actingAs($petugas)->get('/ft-ulm/dasbor')->assertOk();
        $this->actingAs($petugas)->get('/ft-ulm/verifikasi')->assertOk();
        $this->actingAs($petugas)->get('/ft-ulm/pengembalian')->assertOk();
        $this->actingAs($petugas)->get('/ft-ulm/laporan')->assertOk();

        $this->actingAs($admin)->get('/ft-ulm/dasbor')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/verifikasi')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/pengembalian')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/ruangan')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/alat')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/anggota')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/pengaturan')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/langganan')->assertOk();
        $this->actingAs($admin)->get('/ft-ulm/laporan')->assertOk();

        $this->actingAs($superAdmin)->get('/super-admin/organisasi')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/paket')->assertOk();
        $this->actingAs($superAdmin)->get('/super-admin/tagihan')->assertOk();
    }

    public function test_tc01_tc02_daftar_organisasi_dan_tolak_slug_duplikat_atau_khusus(): void
    {
        $gratis = Paket::where('nama', 'Gratis')->firstOrFail();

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
        $this->post('/nada-studio/daftar-anggota', [
            'kode_gabung' => 'SALAH-999',
            'nama' => 'Anggota Baru',
            'nomor_identitas' => 'ANG-100',
            'email' => 'baru@nadastudio.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('kode_gabung');

        $this->post('/nada-studio/daftar-anggota', [
            'kode_gabung' => 'NADA-7K2P',
            'nama' => 'Anggota Baru',
            'nomor_identitas' => 'ANG-100',
            'email' => 'baru@nadastudio.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/nada-studio/dasbor');
    }

    public function test_tc04_tc05_tc06_tc07_isolasi_multi_tenant_4_lapis(): void
    {
        $kantor = Organisasi::where('slug', 'borneo-digital')->firstOrFail();

        $adminKampus = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();
        $mhsKampus = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $ruanganKantor = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->where('status', 'tersedia')->firstOrFail();

        // TC-04: Admin FT ULM buka detail ruangan milik Borneo Digital lewat URL FT ULM -> 404 (Global Scope)
        $this->actingAs($adminKampus)
            ->get("/ft-ulm/ruangan/{$ruanganKantor->id}")
            ->assertNotFound();

        // TC-05: Pengguna FT ULM buka dasbor Borneo Digital -> 403 (EnsureOrganisasiMember)
        $this->actingAs($mhsKampus)
            ->get('/borneo-digital/dasbor')
            ->assertForbidden();

        // TC-06: Peminjam FT ULM kirim ruangan_id milik Borneo Digital -> ditolak validasi
        Storage::fake('local');
        $pdf = UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf');
        $this->actingAs($mhsKampus)
            ->post('/ft-ulm/peminjaman', [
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
        $kantor = Organisasi::where('slug', 'borneo-digital')->firstOrFail();
        $kampus = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $andiKantor = User::where('email', 'andi@borneodigital.id')->firstOrFail();
        $mhsKampus = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $ruanganKantor = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->where('status', 'tersedia')->firstOrFail();
        $ruanganKampus = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kampus->id)->where('status', 'tersedia')->firstOrFail();

        // TC-08: FT ULM mewajibkan dokumen PDF
        $this->actingAs($mhsKampus)
            ->post('/ft-ulm/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruanganKampus->id,
                'waktu_mulai' => now()->addDays(4)->setTime(9, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(4)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'keperluan' => 'Rapat tanpa surat',
            ])
            ->assertSessionHasErrors('dokumen');

        // TC-09: Borneo Digital tanpa dokumen & mode otomatis -> langsung disetujui
        $this->actingAs($andiKantor)
            ->post('/borneo-digital/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruanganKantor->id,
                'waktu_mulai' => now()->addDays(4)->setTime(9, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(4)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'keperluan' => 'Rapat mingguan tim produk',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('peminjaman', [
            'organisasi_id' => $kantor->id,
            'keperluan' => 'Rapat mingguan tim produk',
            'status' => StatusPeminjaman::Disetujui->value,
        ]);
    }

    public function test_tc10_tc11_tc12_tc13_batas_paket_konfirmasi_kedaluwarsa_dan_penangguhan(): void
    {
        $studio = Organisasi::where('slug', 'nada-studio')->firstOrFail();
        $adminStudio = User::where('email', 'admin@nadastudio.id')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@fasilkita.id')->firstOrFail();

        // TC-10: Nada Kreatif Studio (Gratis, 2/3 ruangan) -> ruangan ke-3 diterima, ke-4 ditolak
        $this->actingAs($adminStudio)
            ->post('/nada-studio/ruangan', [
                'kode_ruangan' => 'STD-3',
                'nama_ruangan' => 'Studio C',
                'lokasi' => 'Lantai 2',
                'kapasitas' => 6,
                'status' => 'tersedia',
            ])
            ->assertRedirect('/nada-studio/ruangan');

        $this->actingAs($adminStudio)
            ->post('/nada-studio/ruangan', [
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
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->actingAs($adminStudio)
            ->post('/nada-studio/ruangan', [
                'kode_ruangan' => 'STD-4',
                'nama_ruangan' => 'Studio D',
                'lokasi' => 'Lantai 2',
                'kapasitas' => 6,
                'status' => 'tersedia',
            ])
            ->assertRedirect('/nada-studio/ruangan');

        // TC-12: Kedaluwarsa kembali ke Gratis, 4 ruangan lama tetap utuh
        $tagihan->refresh();
        $tagihan->update(['berakhir_pada' => now()->subDay()]);
        app(LanggananService::class)->cekMasaAktifSemua();

        $this->assertEquals(StatusLangganan::Berakhir, $tagihan->fresh()->status);
        $this->assertEquals(4, Ruangan::withoutGlobalScopes()->where('organisasi_id', $studio->id)->count());

        // TC-13: Super admin menangguhkan Nada Kreatif Studio -> halaman diblokir 403, FT ULM tetap normal
        $this->actingAs($superAdmin)
            ->patch("/super-admin/organisasi/{$studio->id}/status")
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->get('/nada-studio/login')->assertForbidden();
        $this->get('/ft-ulm/login')->assertOk();
    }

    public function test_tc16_tc17_bentrok_dan_batas_waktu_tepat_serta_alat_terlambat(): void
    {
        $kantor = Organisasi::where('slug', 'borneo-digital')->firstOrFail();
        $andi = User::where('email', 'andi@borneodigital.id')->firstOrFail();
        $ruang = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->where('status', 'tersedia')->firstOrFail();
        $alat = Alat::withoutGlobalScopes()->where('organisasi_id', $kantor->id)->firstOrFail();

        $mulai1 = now()->addDays(5)->setTime(9, 0);
        $selesai1 = now()->addDays(5)->setTime(10, 0);

        $this->actingAs($andi)->post('/borneo-digital/peminjaman', [
            'jenis' => 'ruangan',
            'ruangan_id' => $ruang->id,
            'waktu_mulai' => $mulai1->format('Y-m-d\TH:i'),
            'waktu_selesai' => $selesai1->format('Y-m-d\TH:i'),
            'keperluan' => 'Sesi Pertama',
        ])->assertRedirect();

        // TC-16: Beririsan 09:30–10:30 ditolak
        $this->actingAs($andi)->post('/borneo-digital/peminjaman', [
            'jenis' => 'ruangan',
            'ruangan_id' => $ruang->id,
            'waktu_mulai' => now()->addDays(5)->setTime(9, 30)->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addDays(5)->setTime(10, 30)->format('Y-m-d\TH:i'),
            'keperluan' => 'Sesi Bentrok',
        ])->assertSessionHasErrors('ruangan_id');

        // TC-17: Tepat setelah selesai 10:00–11:00 diterima
        $this->actingAs($andi)->post('/borneo-digital/peminjaman', [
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

    public function test_client_return_report_and_petugas_verification_flow(): void
    {
        $kampus = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $nadia = User::where('email', 'nadia@ftulm.ac.id')->firstOrFail();
        $daffa = User::where('email', 'daffa@ftulm.ac.id')->firstOrFail();
        $petugas = User::where('email', 'petugas@ftulm.ac.id')->firstOrFail();

        // PJM-0004 milik Nadia berstatus Disetujui (terlambat, belum dilaporkan kembali)
        $pjmNadia = Peminjaman::withoutGlobalScopes()
            ->where('organisasi_id', $kampus->id)
            ->where('kode_peminjaman', 'PJM-0004')
            ->firstOrFail();

        // Keamanan IDOR: Peminjam lain (Daffa) dilarang melihat atau melaporkan pengembalian milik Nadia
        $this->actingAs($daffa)->get("/ft-ulm/peminjaman/{$pjmNadia->id}")->assertForbidden();
        $this->actingAs($daffa)->post("/ft-ulm/peminjaman/{$pjmNadia->id}/lapor-kembali", [
            'catatan_peminjam_kembali' => 'Coba-coba',
        ])->assertForbidden();

        // Nadia melaporkan sudah mengembalikan kamera & tripod
        $this->actingAs($nadia)
            ->post("/ft-ulm/peminjaman/{$pjmNadia->id}/lapor-kembali", [
                'catatan_peminjam_kembali' => 'Kamera & tripod sudah ditaruh di loket Sarpras.',
            ])
            ->assertRedirect("/ft-ulm/peminjaman/{$pjmNadia->id}");

        $pjmNadia->refresh();
        $this->assertNotNull($pjmNadia->dilaporkan_kembali_pada);
        $this->assertTrue($pjmNadia->sudahDilaporkanKembali());

        // Di halaman peminjam langsung tampil status 'Menunggu Cek Petugas'
        $this->actingAs($nadia)
            ->get("/ft-ulm/peminjaman/{$pjmNadia->id}")
            ->assertOk()
            ->assertSee('Menunggu Cek Petugas');

        // Petugas menerima notifikasi & melihat laporan di halaman pengembalian
        $this->assertGreaterThan(0, $petugas->unreadNotifications()->count());
        $this->actingAs($petugas)
            ->get('/ft-ulm/pengembalian')
            ->assertOk()
            ->assertSee('Dilaporkan Kembali');

        // Petugas mencatat pengembalian -> status langsung berubah menjadi Selesai & Nadia menerima notifikasi
        $this->actingAs($petugas)
            ->post("/ft-ulm/pengembalian/{$pjmNadia->id}", [
                'waktu_kembali' => now()->format('Y-m-d\TH:i'),
                'kondisi_kembali' => 'baik',
                'catatan' => 'Kamera lengkap dan baterai penuh.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertEquals(StatusPeminjaman::Selesai, $pjmNadia->fresh()->status);
        $this->assertGreaterThan(0, $nadia->unreadNotifications()->count());
    }

    public function test_security_rbac_privilege_escalation_and_throttle_login(): void
    {
        $mhs = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $petugas = User::where('email', 'petugas@ftulm.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();

        // Peminjam dilarang akses area Petugas & Admin
        $this->actingAs($mhs)->get('/ft-ulm/ruangan')->assertForbidden();
        $this->actingAs($mhs)->get('/ft-ulm/verifikasi')->assertForbidden();
        $this->actingAs($mhs)->get('/ft-ulm/pengembalian')->assertForbidden();
        $this->actingAs($mhs)->get('/super-admin/organisasi')->assertForbidden();

        // Petugas dilarang akses area khusus Admin (ruangan, pengaturan, langganan)
        $this->actingAs($petugas)->get('/ft-ulm/ruangan')->assertForbidden();
        $this->actingAs($petugas)->get('/ft-ulm/pengaturan')->assertForbidden();
        $this->actingAs($petugas)->get('/ft-ulm/langganan')->assertForbidden();

        // Admin Organisasi dilarang akses Super Admin
        $this->actingAs($admin)->get('/super-admin/organisasi')->assertForbidden();

        // TC-24: Salah password 6x dalam 1 menit -> ditunda (throttle)
        auth()->logout();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/ft-ulm/login', [
                'identifier' => 'dzul@ftulm.ac.id',
                'password' => 'salah-terus',
            ]);
        }
        $res6 = $this->post('/ft-ulm/login', [
            'identifier' => 'dzul@ftulm.ac.id',
            'password' => 'salah-terus',
        ]);
        $res6->assertSessionHasErrors('identifier');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('identifier'));
    }

    public function test_unified_login_deactivated_user_and_file_upload_security(): void
    {
        // Unified /login routes Tim Penyedia -> /super-admin/organisasi
        $this->post('/login', [
            'email' => 'superadmin@fasilkita.id',
            'password' => 'password123',
        ])->assertRedirect('/super-admin/organisasi');
        auth()->logout();

        // Unified /login routes Peminjam FT ULM -> /ft-ulm/dasbor
        $this->post('/login', [
            'email' => 'dzul@ftulm.ac.id',
            'password' => 'password123',
        ])->assertRedirect('/ft-ulm/dasbor');
        auth()->logout();

        // Akun nonaktif ditolak saat login dan ditendang jika sesi masih ada
        $farhan = User::where('email', 'farhan@ftulm.ac.id')->firstOrFail();
        $farhan->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'farhan@ftulm.ac.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($farhan)
            ->get('/ft-ulm/dasbor')
            ->assertRedirect('/ft-ulm/login');

        // Upload file non-PDF (misal .php / .txt) ditolak validasi
        Storage::fake('local');
        $kampus = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $ruang = Ruangan::withoutGlobalScopes()->where('organisasi_id', $kampus->id)->where('status', 'tersedia')->firstOrFail();
        $mhs = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $fakeScript = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');

        $this->actingAs($mhs)
            ->post('/ft-ulm/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruang->id,
                'waktu_mulai' => now()->addDays(7)->setTime(9, 0)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(7)->setTime(10, 0)->format('Y-m-d\TH:i'),
                'keperluan' => 'Uji keamanan upload non PDF',
                'dokumen' => $fakeScript,
            ])
            ->assertSessionHasErrors('dokumen');
    }

    public function test_laporan_export_csv_and_pdf_permissions_by_paket(): void
    {
        $adminPro = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();
        $adminDasar = User::where('email', 'admin@borneodigital.id')->firstOrFail();
        $adminGratis = User::where('email', 'admin@nadastudio.id')->firstOrFail();

        // Paket Pro: CSV & PDF boleh
        $this->actingAs($adminPro)->get('/ft-ulm/laporan/ekspor-csv')->assertOk();
        $this->actingAs($adminPro)->get('/ft-ulm/laporan/ekspor-pdf')->assertOk();

        // Paket Dasar: CSV boleh, PDF diblokir
        $this->actingAs($adminDasar)->get('/borneo-digital/laporan/ekspor-csv')->assertOk();
        $resPdfDasar = $this->actingAs($adminDasar)->get('/borneo-digital/laporan/ekspor-pdf');
        $this->assertTrue(in_array($resPdfDasar->status(), [302, 403], true));

        // Paket Gratis: CSV & PDF diblokir
        $resCsvGratis = $this->actingAs($adminGratis)->get('/nada-studio/laporan/ekspor-csv');
        $this->assertTrue(in_array($resCsvGratis->status(), [302, 403], true));
    }

    public function test_performance_query_count_and_response_time(): void
    {
        $admin = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();
        $mhs = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $penyedia = User::where('email', 'superadmin@fasilkita.id')->firstOrFail();

        $checks = [
            ['user' => null, 'url' => '/', 'maxQueries' => 10],
            ['user' => $admin, 'url' => '/ft-ulm/dasbor', 'maxQueries' => 25],
            ['user' => $admin, 'url' => '/ft-ulm/verifikasi', 'maxQueries' => 20],
            ['user' => $mhs, 'url' => '/ft-ulm/jadwal', 'maxQueries' => 20],
            ['user' => $mhs, 'url' => '/ft-ulm/katalog-alat', 'maxQueries' => 30],
            ['user' => $penyedia, 'url' => '/super-admin/organisasi', 'maxQueries' => 20],
        ];

        foreach ($checks as $c) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $start = microtime(true);

            $req = $c['user'] ? $this->actingAs($c['user']) : $this;
            $req->get($c['url'])->assertOk();

            $elapsedMs = (microtime(true) - $start) * 1000;
            $queryCount = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual($c['maxQueries'], $queryCount, "Terlalu banyak query ({$queryCount}) di {$c['url']}");
            $this->assertLessThan(1500, $elapsedMs, "Respons terlalu lambat ({$elapsedMs}ms) di {$c['url']}");
        }
    }

    public function test_no_secret_leaks_or_unwanted_jargon_on_public_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('FTULM-2026')
            ->assertDontSee('BORNEO-2026')
            ->assertDontSee('NADA-7K2P')
            ->assertDontSee('WHERE org_id')
            ->assertDontSee('lockForUpdate')
            ->assertDontSee('Super Admin');

        $this->get('/ft-ulm/daftar-anggota')
            ->assertOk()
            ->assertDontSee('FTULM-2026');

        $this->get('/super-admin/login')
            ->assertOk()
            ->assertDontSee('Super Admin')
            ->assertSee('Email Penyedia');
    }
}
