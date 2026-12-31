<?php

use App\Http\Controllers\Public\DaftarOrganisasiController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\LoginController as PublicLoginController;
use App\Http\Controllers\Public\MidtransWebhookController;
use App\Http\Controllers\SuperAdmin\AuthController as SuperAdminAuthController;
use App\Http\Controllers\SuperAdmin\OrganisasiController as SuperAdminOrganisasiController;
use App\Http\Controllers\SuperAdmin\PaketController as SuperAdminPaketController;
use App\Http\Controllers\SuperAdmin\TagihanController as SuperAdminTagihanController;
use App\Http\Controllers\Tenant\AlatController;
use App\Http\Controllers\Tenant\AnggotaController;
use App\Http\Controllers\Tenant\AuthController as TenantAuthController;
use App\Http\Controllers\Tenant\AvailabilityController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\JadwalController;
use App\Http\Controllers\Tenant\LanggananController;
use App\Http\Controllers\Tenant\LaporanController;
use App\Http\Controllers\Tenant\PeminjamanController;
use App\Http\Controllers\Tenant\PengaturanController;
use App\Http\Controllers\Tenant\PengembalianController;
use App\Http\Controllers\Tenant\ProfileController;
use App\Http\Controllers\Tenant\RuanganController;
use App\Http\Controllers\Tenant\VerifikasiController;
use Illuminate\Support\Facades\Route;

// 1. Halaman Publik FasilKita
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/login', [PublicLoginController::class, 'showLogin'])->name('login');
Route::post('/login', [PublicLoginController::class, 'login'])->name('login.post');
Route::get('/daftar', [DaftarOrganisasiController::class, 'create'])->name('daftar.create');
Route::post('/daftar', [DaftarOrganisasiController::class, 'store'])->name('daftar.store');

// Notifikasi pembayaran dari Midtrans (server ke server, dikecualikan dari CSRF)
Route::post('/midtrans/notifikasi', MidtransWebhookController::class)->name('midtrans.notifikasi');

// 2. Panel Super Admin (Tim Penyedia — tanpa halaman isi peminjaman pelanggan)
Route::prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/login', [SuperAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->name('login.post');

    Route::middleware(['auth', 'role:super_admin'])->group(function () {
        Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => redirect()->route('super-admin.organisasi.index'));

        Route::get('/organisasi', [SuperAdminOrganisasiController::class, 'index'])->name('organisasi.index');
        Route::patch('/organisasi/{organisasi:id}/status', [SuperAdminOrganisasiController::class, 'toggleStatus'])->name('organisasi.toggle-status');

        Route::get('/paket', [SuperAdminPaketController::class, 'index'])->name('paket.index');
        Route::put('/paket/{paket}', [SuperAdminPaketController::class, 'update'])->name('paket.update');

        Route::get('/tagihan', [SuperAdminTagihanController::class, 'index'])->name('tagihan.index');
        Route::post('/tagihan/{langganan}/konfirmasi', [SuperAdminTagihanController::class, 'konfirmasi'])->name('tagihan.konfirmasi');
        Route::post('/tagihan/cek-masa-aktif', [SuperAdminTagihanController::class, 'jalankanCekMasaAktif'])->name('tagihan.cek-masa-aktif');
    });
});

// 3. Halaman Multi-Tenant Organisasi: /<slug>/...
Route::prefix('{organisasi:slug}')
    ->middleware(['resolve.organisasi'])
    ->name('tenant.')
    ->group(function () {
        Route::get('/', fn ($organisasi) => redirect()->route('tenant.login', $organisasi));

        // Autentikasi & Pendaftaran Anggota
        Route::get('/login', [TenantAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [TenantAuthController::class, 'login'])->name('login.post');
        Route::get('/daftar-anggota', [TenantAuthController::class, 'showRegister'])->name('register');
        Route::post('/daftar-anggota', [TenantAuthController::class, 'register'])->name('register.post');

        // Area Terautentikasi Anggota Organisasi
        Route::middleware(['auth', 'org.member'])->group(function () {
            Route::post('/logout', [TenantAuthController::class, 'logout'])->name('logout');

            Route::get('/dasbor', [DashboardController::class, 'index'])->name('dasbor');
            Route::post('/notifikasi/baca', [DashboardController::class, 'bacaNotifikasi'])->name('notifikasi.baca');

            // Jadwal & Katalog (Semua Peran)
            Route::get('/jadwal', [JadwalController::class, 'ruangan'])->name('jadwal.ruangan');
            Route::get('/katalog-alat', [JadwalController::class, 'alat'])->name('jadwal.alat');
            Route::get('/api/availability', [AvailabilityController::class, 'check'])->name('api.availability');

            // Peminjaman (CRUD Peminjam + Detail/Dokumen ber-Policy)
            Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
            Route::get('/peminjaman/buat', [PeminjamanController::class, 'create'])->name('peminjaman.create');
            Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
            Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])->name('peminjaman.show');
            Route::get('/peminjaman/{peminjaman}/ubah', [PeminjamanController::class, 'edit'])->name('peminjaman.edit');
            Route::put('/peminjaman/{peminjaman}', [PeminjamanController::class, 'update'])->name('peminjaman.update');
            Route::post('/peminjaman/{peminjaman}/batal', [PeminjamanController::class, 'cancel'])->name('peminjaman.cancel');
            Route::post('/peminjaman/{peminjaman}/lapor-kembali', [PeminjamanController::class, 'reportReturn'])->name('peminjaman.report-return');
            Route::delete('/peminjaman/{peminjaman}', [PeminjamanController::class, 'destroy'])->name('peminjaman.destroy');
            Route::get('/peminjaman/{peminjaman}/dokumen', [PeminjamanController::class, 'dokumen'])->name('peminjaman.dokumen');

            // Profil Pribadi
            Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
            Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

            // Area Petugas & Admin Organisasi
            Route::middleware(['role:petugas,admin'])->group(function () {
                Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
                Route::post('/verifikasi/{peminjaman}/setujui', [VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
                Route::post('/verifikasi/{peminjaman}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');

                Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
                Route::post('/pengembalian/{peminjaman}', [PengembalianController::class, 'store'])->name('pengembalian.store');
                Route::put('/pengembalian/{pengembalian}', [PengembalianController::class, 'update'])->name('pengembalian.update');

                Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
                Route::get('/laporan/ekspor-csv', [LaporanController::class, 'exportCsv'])->name('laporan.csv');
                Route::get('/laporan/ekspor-pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
            });

            // Area Khusus Admin Organisasi
            Route::middleware(['role:admin'])->group(function () {
                Route::delete('/pengembalian/{pengembalian}', [PengembalianController::class, 'destroy'])->name('pengembalian.destroy');

                Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.index');
                Route::get('/ruangan/tambah', [RuanganController::class, 'create'])->name('ruangan.create');
                Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
                Route::get('/ruangan/{ruangan}', [RuanganController::class, 'show'])->name('ruangan.show');
                Route::get('/ruangan/{ruangan}/ubah', [RuanganController::class, 'edit'])->name('ruangan.edit');
                Route::put('/ruangan/{ruangan}', [RuanganController::class, 'update'])->name('ruangan.update');
                Route::delete('/ruangan/{ruangan}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');

                Route::get('/alat', [AlatController::class, 'index'])->name('alat.index');
                Route::get('/alat/tambah', [AlatController::class, 'create'])->name('alat.create');
                Route::post('/alat', [AlatController::class, 'store'])->name('alat.store');
                Route::get('/alat/{alat}/ubah', [AlatController::class, 'edit'])->name('alat.edit');
                Route::put('/alat/{alat}', [AlatController::class, 'update'])->name('alat.update');
                Route::delete('/alat/{alat}', [AlatController::class, 'destroy'])->name('alat.destroy');

                Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
                Route::get('/anggota/tambah', [AnggotaController::class, 'create'])->name('anggota.create');
                Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
                Route::get('/anggota/{anggota}/ubah', [AnggotaController::class, 'edit'])->name('anggota.edit');
                Route::put('/anggota/{anggota}', [AnggotaController::class, 'update'])->name('anggota.update');
                Route::patch('/anggota/{anggota}/status', [AnggotaController::class, 'toggleActive'])->name('anggota.toggle-active');

                Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan.edit');
                Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
                Route::post('/pengaturan/kode-gabung', [PengaturanController::class, 'regenerateKode'])->name('pengaturan.regenerate-kode');

                Route::get('/langganan', [LanggananController::class, 'index'])->name('langganan.index');
                Route::post('/langganan/pilih', [LanggananController::class, 'pilihPaket'])->name('langganan.pilih');
                Route::post('/langganan/{langganan}/bayar', [LanggananController::class, 'bayar'])->name('langganan.bayar');
                Route::post('/langganan/{langganan}/cek-status', [LanggananController::class, 'cekStatus'])->name('langganan.cek-status');
            });
        });
    });
