<?php

namespace Database\Seeders;

use App\Enums\KondisiBarang;
use App\Enums\ModePersetujuan;
use App\Enums\StatusLangganan;
use App\Enums\StatusOrganisasi;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusRuangan;
use App\Enums\UserRole;
use App\Models\Alat;
use App\Models\DetailPeminjamanAlat;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Tiga Paket Langganan
        $paketGratis = Paket::create([
            'nama' => 'Gratis',
            'harga_bulanan' => 0,
            'maks_ruangan' => 3,
            'maks_alat' => 10,
            'maks_pengguna' => 25,
            'fitur' => ['ekspor_csv' => false, 'ekspor_pdf' => false],
        ]);

        $paketDasar = Paket::create([
            'nama' => 'Dasar',
            'harga_bulanan' => 99000,
            'maks_ruangan' => 15,
            'maks_alat' => 100,
            'maks_pengguna' => 300,
            'fitur' => ['ekspor_csv' => true, 'ekspor_pdf' => false],
        ]);

        $paketPro = Paket::create([
            'nama' => 'Pro',
            'harga_bulanan' => 249000,
            'maks_ruangan' => null,
            'maks_alat' => null,
            'maks_pengguna' => null,
            'fitur' => ['ekspor_csv' => true, 'ekspor_pdf' => true],
        ]);

        // 2. Super Admin (2 akun, organisasi_id = NULL)
        User::create([
            'organisasi_id' => null,
            'nama' => 'Tim Penyedia FasilKita',
            'nomor_identitas' => 'SA-001',
            'email' => 'superadmin@fasilkita.id',
            'password' => $password,
            'no_hp' => '081151170447',
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => null,
            'nama' => 'Operasional FasilKita',
            'nomor_identitas' => 'SA-002',
            'email' => 'operasional@fasilkita.id',
            'password' => $password,
            'no_hp' => '081151170448',
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
        ]);

        // =====================================================================
        // 3. Organisasi 1: Fakultas Teknik ULM (Paket Pro, wajib PDF, Manual)
        //    2 Admin, 2 Petugas, 5 Peminjam, 10 Ruangan, 10 Alat, 10 Peminjaman
        // =====================================================================
        $kampus = Organisasi::create([
            'nama' => 'Fakultas Teknik ULM',
            'slug' => 'ft-ulm',
            'jenis' => 'Kampus dan Sekolah',
            'kode_gabung' => 'FTULM-2026',
            'label_identitas' => 'NIM',
            'wajib_dokumen' => true,
            'mode_persetujuan' => ModePersetujuan::Manual,
            'status' => StatusOrganisasi::Aktif,
        ]);

        Langganan::create([
            'organisasi_id' => $kampus->id,
            'paket_id' => $paketPro->id,
            'nomor_tagihan' => 'INV-0001',
            'jumlah_tagihan' => $paketPro->harga_bulanan,
            'mulai_pada' => now()->subDays(5),
            'berakhir_pada' => now()->addDays(25),
            'status' => StatusLangganan::Aktif,
        ]);

        // Admin (2)
        User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Dr. Hendra Kusuma',
            'nomor_identitas' => '198501012010121001',
            'email' => 'admin@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '081258362016',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Siti Rahmawati, M.T.',
            'nomor_identitas' => '198703142012122003',
            'email' => 'admin2@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '081258362019',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        // Petugas Sarpras (2)
        $petugas1 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Budi Santoso (Sarpras)',
            'nomor_identitas' => '199004122015041002',
            'email' => 'petugas@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '085787045730',
            'role' => UserRole::Petugas,
            'is_active' => true,
        ]);

        $petugas2 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Rudi Hartono (Sarpras)',
            'nomor_identitas' => '199208202018031005',
            'email' => 'petugas2@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '085787045739',
            'role' => UserRole::Petugas,
            'is_active' => true,
        ]);

        // Peminjam / Mahasiswa (5)
        $mhs1 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Muhammad Dzul Fathi Ahyan',
            'nomor_identitas' => '2410817210011',
            'email' => 'dzul@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '081151170447',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $mhs2 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Akhmad Daffa Azzikri',
            'nomor_identitas' => '2410817110002',
            'email' => 'daffa@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '085787045731',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $mhs3 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Nadia Putri Lestari',
            'nomor_identitas' => '2410817220019',
            'email' => 'nadia@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '085249112203',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $mhs4 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Farhan Maulana',
            'nomor_identitas' => '2410817310008',
            'email' => 'farhan@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '085249112204',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $mhs5 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Aisyah Nurhaliza',
            'nomor_identitas' => '2410817220025',
            'email' => 'aisyah@ftulm.ac.id',
            'password' => $password,
            'no_hp' => '085249112205',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        // 10 Ruangan Fakultas Teknik ULM
        $ruanganKampusData = [
            ['R-01', 'Ruang Seminar Lt. 2', 'Gedung Kuliah Utama', 80, 'AC, Proyektor Gantung, Layar 3m, Podium, Sound System', StatusRuangan::Tersedia],
            ['R-02', 'Lab. Komputer 1', 'Gedung Teknologi Informasi Lt. 1', 40, '40 PC, AC, Proyektor, Papan Tulis Kaca', StatusRuangan::Tersedia],
            ['R-03', 'Lab. Jaringan & Keamanan', 'Gedung Teknologi Informasi Lt. 2', 35, '35 PC, Rak Router Cisco/Mikrotik, Switch Managed, AC', StatusRuangan::Tersedia],
            ['R-04', 'Aula Fakultas Teknik', 'Gedung Dekanat Lt. 1', 200, 'Panggung, Sound System Besar, AC Sentral, Kursi 200', StatusRuangan::Tersedia],
            ['R-05', 'Ruang Sidang Tugas Akhir', 'Gedung TI Lt. 2', 20, 'Meja Sidang, Smart TV 65 inci, AC', StatusRuangan::Perbaikan],
            ['R-06', 'Ruang Kuliah TI-201', 'Gedung Kuliah Baru Lt. 2', 50, 'Proyektor Epson, Whiteboard, AC Split, Sound Mini', StatusRuangan::Tersedia],
            ['R-07', 'Ruang Kuliah TI-202', 'Gedung Kuliah Baru Lt. 2', 50, 'Proyektor Epson, Whiteboard, AC Split', StatusRuangan::Tersedia],
            ['R-08', 'Ruang Rapat Senat', 'Gedung Dekanat Lt. 2', 30, 'Meja Konferensi Oval, Mic Meja 12 Unit, TV 75 inci', StatusRuangan::Tersedia],
            ['R-09', 'Studio Multimedia TI', 'Gedung Lab Terpadu Lt. 3', 18, 'Green Screen, Lighting Studio, Komputer Editing', StatusRuangan::Tersedia],
            ['R-10', 'Co-Working Mahasiswa', 'Perpustakaan FT Lt. 2', 28, 'Meja Diskusi, Stop Kontak Tiap Meja, Wi-Fi 1 Gbps', StatusRuangan::Tersedia],
        ];

        $rKampus = [];
        foreach ($ruanganKampusData as [$kode, $nama, $lok, $kap, $fas, $st]) {
            $rKampus[$kode] = Ruangan::create([
                'organisasi_id' => $kampus->id,
                'kode_ruangan' => $kode,
                'nama_ruangan' => $nama,
                'lokasi' => $lok,
                'kapasitas' => $kap,
                'fasilitas' => $fas,
                'status' => $st,
            ]);
        }

        // 10 Alat Fakultas Teknik ULM
        $alatKampusData = [
            ['ALT-01', 'Proyektor Epson EB-X51', 'Audio Visual', 5, KondisiBarang::Baik, 'Ruang Sarpras Lt. 1'],
            ['ALT-02', 'Sound System Portable + 2 Mic', 'Audio Visual', 3, KondisiBarang::Baik, 'Ruang Sarpras Lt. 1'],
            ['ALT-03', 'Layar Proyektor Tripod 70"', 'Audio Visual', 4, KondisiBarang::Baik, 'Ruang Sarpras Lt. 1'],
            ['ALT-04', 'Kabel HDMI 10 Meter', 'Kabel & Konektor', 8, KondisiBarang::Baik, 'Lemari A2 Sarpras'],
            ['ALT-05', 'Kamera Mirrorless Sony A6400', 'Dokumentasi', 2, KondisiBarang::Baik, 'Drybox Sarpras'],
            ['ALT-06', 'Tripod Video Manfrotto', 'Dokumentasi', 4, KondisiBarang::Baik, 'Rak Dokumentasi'],
            ['ALT-07', 'Pointer Presenter Logitech R500', 'Aksesori Presentasi', 6, KondisiBarang::Baik, 'Loker B1 Sarpras'],
            ['ALT-08', 'Router Mikrotik RB951Ui', 'Perangkat Jaringan', 10, KondisiBarang::Baik, 'Lab Jaringan Lemari 2'],
            ['ALT-09', 'Kabel Roll Extension 15 Meter', 'Kelistrikan', 7, KondisiBarang::RusakRingan, 'Gudang Bawah'],
            ['ALT-10', 'Mic Wireless Shure Dual Channel', 'Audio Visual', 4, KondisiBarang::Baik, 'Ruang Sarpras Lt. 1'],
        ];

        $aKampus = [];
        foreach ($alatKampusData as [$kode, $nama, $kat, $jml, $kond, $lok]) {
            $aKampus[$kode] = Alat::create([
                'organisasi_id' => $kampus->id,
                'kode_alat' => $kode,
                'nama_alat' => $nama,
                'kategori' => $kat,
                'jumlah_total' => $jml,
                'kondisi' => $kond,
                'lokasi_simpan' => $lok,
            ]);
        }

        // 10 Peminjaman Realistis Fakultas Teknik ULM (semua status terwakili)
        $p1 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0001',
            'user_id' => $mhs1->id,
            'ruangan_id' => $rKampus['R-01']->id,
            'waktu_mulai' => now()->addDay()->setTime(9, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 0),
            'keperluan' => 'Seminar Proposal Mahasiswa Teknologi Informasi',
            'status' => StatusPeminjaman::Menunggu,
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p1->id, 'alat_id' => $aKampus['ALT-01']->id, 'jumlah' => 1]);

        $p2 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0002',
            'user_id' => $mhs2->id,
            'ruangan_id' => $rKampus['R-02']->id,
            'waktu_mulai' => now()->addDay()->setTime(13, 0),
            'waktu_selesai' => now()->addDay()->setTime(15, 0),
            'keperluan' => 'Workshop Jaringan Komputer HMTI',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_oleh' => $petugas1->id,
            'diverifikasi_pada' => now()->subHours(4),
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p2->id, 'alat_id' => $aKampus['ALT-02']->id, 'jumlah' => 1]);

        // Peminjaman yang SUDAH DILAPORKAN KEMBALI oleh peminjam & menunggu cek petugas
        $p3 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0003',
            'user_id' => $mhs1->id,
            'ruangan_id' => $rKampus['R-06']->id,
            'waktu_mulai' => now()->subHours(5),
            'waktu_selesai' => now()->subHours(2),
            'keperluan' => 'Asistensi Praktikum Pemrograman Web',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_oleh' => $petugas1->id,
            'diverifikasi_pada' => now()->subDay(),
            'dilaporkan_kembali_pada' => now()->subMinutes(35),
            'catatan_peminjam_kembali' => 'Kunci ruangan dan proyektor sudah diserahkan di meja Sarpras.',
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p3->id, 'alat_id' => $aKampus['ALT-04']->id, 'jumlah' => 2]);

        // Peminjaman TERLAMBAT belum dilaporkan kembali (menguji deteksi terlambat & stok)
        $p4 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0004',
            'user_id' => $mhs3->id,
            'ruangan_id' => null,
            'waktu_mulai' => now()->subDays(1)->setTime(9, 0),
            'waktu_selesai' => now()->subDays(1)->setTime(16, 0),
            'keperluan' => 'Liputan Dokumentasi Kuliah Umum Dekanat',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_oleh' => $petugas2->id,
            'diverifikasi_pada' => now()->subDays(2),
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p4->id, 'alat_id' => $aKampus['ALT-05']->id, 'jumlah' => 1]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p4->id, 'alat_id' => $aKampus['ALT-06']->id, 'jumlah' => 1]);

        $p5 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0005',
            'user_id' => $mhs4->id,
            'ruangan_id' => $rKampus['R-04']->id,
            'waktu_mulai' => now()->addDays(2)->setTime(8, 0),
            'waktu_selesai' => now()->addDays(2)->setTime(12, 0),
            'keperluan' => 'Pelantikan Pengurus BEM Fakultas Teknik 2026',
            'status' => StatusPeminjaman::Menunggu,
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p5->id, 'alat_id' => $aKampus['ALT-10']->id, 'jumlah' => 2]);

        $p6 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0006',
            'user_id' => $mhs5->id,
            'ruangan_id' => $rKampus['R-09']->id,
            'waktu_mulai' => now()->addDays(3)->setTime(10, 0),
            'waktu_selesai' => now()->addDays(3)->setTime(13, 0),
            'keperluan' => 'Perekaman Video Profil Prodi TI',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_oleh' => $petugas2->id,
            'diverifikasi_pada' => now()->subHours(6),
        ]);

        // Selesai (2)
        $p7 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0007',
            'user_id' => $mhs1->id,
            'ruangan_id' => $rKampus['R-01']->id,
            'waktu_mulai' => now()->subDays(3)->setTime(8, 0),
            'waktu_selesai' => now()->subDays(3)->setTime(10, 0),
            'keperluan' => 'Rapat Koordinasi Panitia Lomba IT',
            'status' => StatusPeminjaman::Selesai,
            'diverifikasi_oleh' => $petugas1->id,
            'diverifikasi_pada' => now()->subDays(4),
        ]);
        Pengembalian::create([
            'peminjaman_id' => $p7->id,
            'waktu_kembali' => now()->subDays(3)->setTime(10, 10),
            'kondisi_kembali' => KondisiBarang::Baik,
            'catatan' => 'Ruangan bersih dan AC sudah dimatikan.',
            'dicatat_oleh' => $petugas1->id,
        ]);

        $p8 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0008',
            'user_id' => $mhs2->id,
            'ruangan_id' => $rKampus['R-03']->id,
            'waktu_mulai' => now()->subDays(4)->setTime(13, 0),
            'waktu_selesai' => now()->subDays(4)->setTime(16, 0),
            'keperluan' => 'Simulasi Konfigurasi Firewall & VPN',
            'status' => StatusPeminjaman::Selesai,
            'diverifikasi_oleh' => $petugas2->id,
            'diverifikasi_pada' => now()->subDays(5),
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p8->id, 'alat_id' => $aKampus['ALT-08']->id, 'jumlah' => 4]);
        Pengembalian::create([
            'peminjaman_id' => $p8->id,
            'waktu_kembali' => now()->subDays(4)->setTime(16, 5),
            'kondisi_kembali' => KondisiBarang::Baik,
            'catatan' => '4 unit router kembali lengkap beserta adaptor.',
            'dicatat_oleh' => $petugas2->id,
        ]);

        // Ditolak (1)
        Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0009',
            'user_id' => $mhs3->id,
            'ruangan_id' => $rKampus['R-08']->id,
            'waktu_mulai' => now()->addDays(1)->setTime(10, 0),
            'waktu_selesai' => now()->addDays(1)->setTime(12, 0),
            'keperluan' => 'Diskusi Internal Komunitas',
            'status' => StatusPeminjaman::Ditolak,
            'catatan_petugas' => 'Ruang Rapat Senat khusus kegiatan pimpinan fakultas. Silakan gunakan Co-Working Mahasiswa (R-10).',
            'diverifikasi_oleh' => $petugas1->id,
            'diverifikasi_pada' => now()->subHours(8),
        ]);

        // Dibatalkan (1)
        Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0010',
            'user_id' => $mhs4->id,
            'ruangan_id' => $rKampus['R-07']->id,
            'waktu_mulai' => now()->addDays(5)->setTime(14, 0),
            'waktu_selesai' => now()->addDays(5)->setTime(16, 0),
            'keperluan' => 'Kelas Tambahan Algoritma',
            'status' => StatusPeminjaman::Dibatalkan,
        ]);

        // =====================================================================
        // 4. Organisasi 2: PT Borneo Solusi Digital (Paket Dasar, Opsional PDF, Otomatis)
        //    2 Admin, 2 Petugas, 4 Peminjam, 10 Ruangan, 10 Alat, 6 Peminjaman
        // =====================================================================
        $kantor = Organisasi::create([
            'nama' => 'PT Borneo Solusi Digital',
            'slug' => 'borneo-digital',
            'jenis' => 'Perusahaan dan Kantor',
            'kode_gabung' => 'BORNEO-2026',
            'label_identitas' => 'Nomor Karyawan',
            'wajib_dokumen' => false,
            'mode_persetujuan' => ModePersetujuan::Otomatis,
            'status' => StatusOrganisasi::Aktif,
        ]);

        Langganan::create([
            'organisasi_id' => $kantor->id,
            'paket_id' => $paketDasar->id,
            'nomor_tagihan' => 'INV-0002',
            'jumlah_tagihan' => $paketDasar->harga_bulanan,
            'mulai_pada' => now()->subDays(10),
            'berakhir_pada' => now()->addDays(20),
            'status' => StatusLangganan::Aktif,
        ]);

        // Admin (2)
        User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Rina Wijaya (GA Manager)',
            'nomor_identitas' => 'KRY-001',
            'email' => 'admin@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567801',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Dimas Saputra (Operations)',
            'nomor_identitas' => 'KRY-002',
            'email' => 'admin2@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567802',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        // Petugas (2)
        $petugasKantor1 = User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Agus Setiawan (Facility)',
            'nomor_identitas' => 'KRY-005',
            'email' => 'petugas@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567805',
            'role' => UserRole::Petugas,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Dewi Anggraini (IT Support)',
            'nomor_identitas' => 'KRY-006',
            'email' => 'petugas2@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567806',
            'role' => UserRole::Petugas,
            'is_active' => true,
        ]);

        // Peminjam / Karyawan (4)
        $kry1 = User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Andi Pratama',
            'nomor_identitas' => 'KRY-014',
            'email' => 'andi@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567814',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $kry2 = User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Clara Wijaya',
            'nomor_identitas' => 'KRY-021',
            'email' => 'clara@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567821',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $kry3 = User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Bagas Ramadhan',
            'nomor_identitas' => 'KRY-033',
            'email' => 'bagas@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567833',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Maya Kusuma',
            'nomor_identitas' => 'KRY-045',
            'email' => 'maya@borneodigital.id',
            'password' => $password,
            'no_hp' => '081234567845',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        // 10 Ruangan PT Borneo Solusi Digital (R-01 sengaja sama kode dengan FT ULM untuk uji TC-07)
        $ruanganKantorData = [
            ['R-01', 'Ruang Rapat Meranti', 'Lantai 3 Sayap Barat', 14, 'Smart TV 55 inci, Konferensi Video, Papan Tulis', StatusRuangan::Tersedia],
            ['R-02', 'Ruang Rapat Ulin', 'Lantai 3 Sayap Timur', 8, 'Monitor 43 inci, AC, Wi-Fi Khusus', StatusRuangan::Tersedia],
            ['R-03', 'Boardroom Eksekutif', 'Lantai 5', 20, 'Meja Direksi, Video Wall 85 inci, Audio Conferencing', StatusRuangan::Tersedia],
            ['R-04', 'Ruang Training Lt. 4', 'Lantai 4 Sayap Utara', 32, 'Proyektor Laser, Sound System, 16 Meja Lipat', StatusRuangan::Tersedia],
            ['R-05', 'Ruang Brainstorming A', 'Lantai 2 Zona Kreatif', 6, 'Papan Tulis Kaca Penuh, Beanbag, TV 43 inci', StatusRuangan::Tersedia],
            ['R-06', 'Ruang Brainstorming B', 'Lantai 2 Zona Kreatif', 6, 'Papan Tulis Kaca, Monitor HDMI, AC', StatusRuangan::Tersedia],
            ['R-07', 'Podcast & Demo Room', 'Lantai 4 Sayap Selatan', 4, 'Peredam Akustik, Mic Broadcast, Kamera 4K', StatusRuangan::Tersedia],
            ['R-08', 'Ruang Wawancara HR', 'Lantai 2 Dekat Resepsionis', 4, 'Meja Diskusi, TV 32 inci, Kedap Suara', StatusRuangan::Tersedia],
            ['R-09', 'Lounge Presentasi Klien', 'Lantai 5', 12, 'Sofa Lounge, Layar Presentasi 65 inci, Coffee Bar', StatusRuangan::Tersedia],
            ['R-10', 'Lab QA & Pengujian Perangkat', 'Lantai 3', 10, 'Rak Device Testing, Jaringan Isolasi', StatusRuangan::Perbaikan],
        ];

        $rKantor = [];
        foreach ($ruanganKantorData as [$kode, $nama, $lok, $kap, $fas, $st]) {
            $rKantor[$kode] = Ruangan::create([
                'organisasi_id' => $kantor->id,
                'kode_ruangan' => $kode,
                'nama_ruangan' => $nama,
                'lokasi' => $lok,
                'kapasitas' => $kap,
                'fasilitas' => $fas,
                'status' => $st,
            ]);
        }

        // 10 Alat PT Borneo Solusi Digital
        $alatKantorData = [
            ['ALT-01', 'Laptop Presentasi ThinkPad X1', 'Perangkat IT', 4, KondisiBarang::Baik, 'Ruang GA Lt. 2'],
            ['ALT-02', 'Kamera Sony Alpha A6400', 'Dokumentasi', 2, KondisiBarang::Baik, 'Drybox GA Lt. 2'],
            ['ALT-03', 'Speakerphone Konferensi Jabra 710', 'Audio Konferensi', 5, KondisiBarang::Baik, 'Lemari IT Lt. 3'],
            ['ALT-04', 'Webcam Logitech Brio 4K', 'Audio Konferensi', 6, KondisiBarang::Baik, 'Lemari IT Lt. 3'],
            ['ALT-05', 'Proyektor Mini Anker Nebula', 'Audio Visual', 3, KondisiBarang::Baik, 'Ruang GA Lt. 2'],
            ['ALT-06', 'Tablet iPad Air Demo Klien', 'Perangkat IT', 4, KondisiBarang::Baik, 'Loker IT Lt. 3'],
            ['ALT-07', 'Ring Light Studio LED', 'Dokumentasi', 3, KondisiBarang::Baik, 'Podcast Room Lt. 4'],
            ['ALT-08', 'Adaptor USB-C Hub Multiport', 'Aksesori IT', 10, KondisiBarang::Baik, 'Lemari IT Lt. 3'],
            ['ALT-09', 'Laser Presenter Logitech Spotlight', 'Aksesori Presentasi', 5, KondisiBarang::Baik, 'Ruang GA Lt. 2'],
            ['ALT-10', 'Papan Tulis Interaktif Mobile', 'Presentasi', 2, KondisiBarang::Baik, 'Koridor Lt. 4'],
        ];

        $aKantor = [];
        foreach ($alatKantorData as [$kode, $nama, $kat, $jml, $kond, $lok]) {
            $aKantor[$kode] = Alat::create([
                'organisasi_id' => $kantor->id,
                'kode_alat' => $kode,
                'nama_alat' => $nama,
                'kategori' => $kat,
                'jumlah_total' => $jml,
                'kondisi' => $kond,
                'lokasi_simpan' => $lok,
            ]);
        }

        // 6 Peminjaman PT Borneo Solusi Digital
        $pk1 = Peminjaman::create([
            'organisasi_id' => $kantor->id,
            'kode_peminjaman' => 'PJM-0001',
            'user_id' => $kry1->id,
            'ruangan_id' => $rKantor['R-01']->id,
            'waktu_mulai' => now()->addDay()->setTime(10, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 30),
            'keperluan' => 'Sprint Planning Tim Produk Q1',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_pada' => now()->subHours(2),
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $pk1->id, 'alat_id' => $aKantor['ALT-03']->id, 'jumlah' => 1]);

        $pk2 = Peminjaman::create([
            'organisasi_id' => $kantor->id,
            'kode_peminjaman' => 'PJM-0002',
            'user_id' => $kry2->id,
            'ruangan_id' => $rKantor['R-09']->id,
            'waktu_mulai' => now()->subHours(4),
            'waktu_selesai' => now()->subHours(1),
            'keperluan' => 'Presentasi Proposal Klien Perbankan',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_pada' => now()->subDay(),
            'dilaporkan_kembali_pada' => now()->subMinutes(20),
            'catatan_peminjam_kembali' => 'Laptop & pointer sudah dikembalikan ke meja GA.',
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $pk2->id, 'alat_id' => $aKantor['ALT-01']->id, 'jumlah' => 1]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $pk2->id, 'alat_id' => $aKantor['ALT-09']->id, 'jumlah' => 1]);

        $pk3 = Peminjaman::create([
            'organisasi_id' => $kantor->id,
            'kode_peminjaman' => 'PJM-0003',
            'user_id' => $kry3->id,
            'ruangan_id' => $rKantor['R-07']->id,
            'waktu_mulai' => now()->subDays(2)->setTime(14, 0),
            'waktu_selesai' => now()->subDays(2)->setTime(16, 0),
            'keperluan' => 'Rekaman Demo Produk Versi 2.4',
            'status' => StatusPeminjaman::Selesai,
            'diverifikasi_pada' => now()->subDays(3),
        ]);
        Pengembalian::create([
            'peminjaman_id' => $pk3->id,
            'waktu_kembali' => now()->subDays(2)->setTime(16, 10),
            'kondisi_kembali' => KondisiBarang::Baik,
            'catatan' => 'Studio rapi dan peralatan sudah dimatikan.',
            'dicatat_oleh' => $petugasKantor1->id,
        ]);

        // =====================================================================
        // 5. Organisasi 3: Nada Kreatif Studio (Paket Gratis: 2/3 ruangan + tagihan INV-0007)
        //    2 Admin, 1 Petugas, 3 Peminjam, 2 Ruangan, 6 Alat
        // =====================================================================
        $studio = Organisasi::create([
            'nama' => 'Nada Kreatif Studio',
            'slug' => 'nada-studio',
            'jenis' => 'Studio, Gedung, dan Persewaan',
            'kode_gabung' => 'NADA-7K2P',
            'label_identitas' => 'Nomor Anggota',
            'wajib_dokumen' => false,
            'mode_persetujuan' => ModePersetujuan::Manual,
            'status' => StatusOrganisasi::Aktif,
        ]);

        // Tagihan menunggu konfirmasi Super Admin (untuk uji TC-11)
        Langganan::create([
            'organisasi_id' => $studio->id,
            'paket_id' => $paketDasar->id,
            'nomor_tagihan' => 'INV-0007',
            'jumlah_tagihan' => $paketDasar->harga_bulanan,
            'mulai_pada' => null,
            'berakhir_pada' => null,
            'status' => StatusLangganan::Menunggu,
        ]);

        // Admin (2)
        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Raka Pratama (Pengelola)',
            'nomor_identitas' => 'STD-ADM1',
            'email' => 'admin@nadastudio.id',
            'password' => $password,
            'no_hp' => '081347399899',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Gita Permata (Admin)',
            'nomor_identitas' => 'STD-ADM2',
            'email' => 'admin2@nadastudio.id',
            'password' => $password,
            'no_hp' => '081347399898',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        // Petugas (1)
        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Yoga Mahendra (Sound Engineer)',
            'nomor_identitas' => 'STD-PTG1',
            'email' => 'petugas@nadastudio.id',
            'password' => $password,
            'no_hp' => '081347399895',
            'role' => UserRole::Petugas,
            'is_active' => true,
        ]);

        // Peminjam (3)
        $ang1 = User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Fadhil Syahdama',
            'nomor_identitas' => 'ANG-009',
            'email' => 'fadhil@nadastudio.id',
            'password' => $password,
            'no_hp' => '081347399800',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Kevin Saputra',
            'nomor_identitas' => 'ANG-012',
            'email' => 'kevin@nadastudio.id',
            'password' => $password,
            'no_hp' => '081347399812',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Tari Wulandari',
            'nomor_identitas' => 'ANG-018',
            'email' => 'tari@nadastudio.id',
            'password' => $password,
            'no_hp' => '081347399818',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        // 2 Ruangan (dari batas 3 Paket Gratis agar uji kuota TC-10 tetap akurat)
        $std1 = Ruangan::create([
            'organisasi_id' => $studio->id,
            'kode_ruangan' => 'STD-1',
            'nama_ruangan' => 'Studio A (Band)',
            'lokasi' => 'Lantai 1',
            'kapasitas' => 6,
            'fasilitas' => 'Drum Akustik, 2 Ampli Gitar, 1 Ampli Bass, Mixer 12 Channel',
            'status' => StatusRuangan::Tersedia,
        ]);

        Ruangan::create([
            'organisasi_id' => $studio->id,
            'kode_ruangan' => 'STD-2',
            'nama_ruangan' => 'Studio B (Rekaman)',
            'lokasi' => 'Lantai 2',
            'kapasitas' => 8,
            'fasilitas' => 'Peredam Akustik, Audio Interface 8 Input, Monitor Studio',
            'status' => StatusRuangan::Perbaikan,
        ]);

        // 6 Alat Nada Kreatif Studio
        $alatStudioData = [
            ['MUS-01', 'Mikrofon Kondensor Audio-Technica', 'Audio', 3, KondisiBarang::Baik, 'Rak Studio B'],
            ['MUS-02', 'Headphone Monitor Audio-Technica M50x', 'Monitoring', 5, KondisiBarang::Baik, 'Lemari Studio A'],
            ['MUS-03', 'Keyboard Roland XPS-10', 'Instrumen', 2, KondisiBarang::Baik, 'Studio A'],
            ['MUS-04', 'Gitar Akustik Yamaha APX600', 'Instrumen', 2, KondisiBarang::Baik, 'Rak Instrumen Lt. 1'],
            ['MUS-05', 'Audio Interface Focusrite Scarlett 18i20', 'Rekaman', 2, KondisiBarang::Baik, 'Meja Operator Lt. 2'],
            ['MUS-06', 'Stand Mikrofon Boom Hercules', 'Aksesori', 6, KondisiBarang::Baik, 'Gudang Studio'],
        ];

        $aStudio = [];
        foreach ($alatStudioData as [$kode, $nama, $kat, $jml, $kond, $lok]) {
            $aStudio[$kode] = Alat::create([
                'organisasi_id' => $studio->id,
                'kode_alat' => $kode,
                'nama_alat' => $nama,
                'kategori' => $kat,
                'jumlah_total' => $jml,
                'kondisi' => $kond,
                'lokasi_simpan' => $lok,
            ]);
        }

        $ps1 = Peminjaman::create([
            'organisasi_id' => $studio->id,
            'kode_peminjaman' => 'PJM-0001',
            'user_id' => $ang1->id,
            'ruangan_id' => $std1->id,
            'waktu_mulai' => now()->addDay()->setTime(16, 0),
            'waktu_selesai' => now()->addDay()->setTime(18, 0),
            'keperluan' => 'Latihan Persiapan Festival Musik Kampus',
            'status' => StatusPeminjaman::Menunggu,
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $ps1->id, 'alat_id' => $aStudio['MUS-02']->id, 'jumlah' => 2]);
    }
}
