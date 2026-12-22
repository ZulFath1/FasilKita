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

        // 2. Super Admin (organisasi_id = NULL)
        User::create([
            'organisasi_id' => null,
            'nama' => 'Tim Penyedia FasilKita',
            'nomor_identitas' => 'SA-001',
            'email' => 'superadmin@fasilkita.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081151170447',
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
        ]);

        // 3. Organisasi 1: Kampus Contoh (Paket Pro, wajib dokumen, manual, label NIM)
        $kampus = Organisasi::create([
            'nama' => 'Kampus Contoh',
            'slug' => 'kampus-contoh',
            'jenis' => 'Kampus dan Sekolah',
            'kode_gabung' => 'KAMPUS-2026',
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

        $adminKampus = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Admin Kampus Contoh',
            'nomor_identitas' => '198501012010121001',
            'email' => 'admin@kampus.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081258362016',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $petugasKampus = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Budi Santoso (Sarpras)',
            'nomor_identitas' => '199004122015041002',
            'email' => 'petugas@kampus.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '085787045730',
            'role' => UserRole::Petugas,
            'is_active' => true,
        ]);

        $mhs1 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Muhammad Dzul Fathi Ahyan',
            'nomor_identitas' => '2410817210011',
            'email' => 'dzul@kampus.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081151170447',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $mhs2 = User::create([
            'organisasi_id' => $kampus->id,
            'nama' => 'Akhmad Daffa Azzikri',
            'nomor_identitas' => '2410817110002',
            'email' => 'daffa@kampus.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '085787045730',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        $rSem = Ruangan::create([
            'organisasi_id' => $kampus->id,
            'kode_ruangan' => 'R-01',
            'nama_ruangan' => 'Ruang Seminar Lt. 2',
            'lokasi' => 'Gedung Kuliah Utama',
            'kapasitas' => 80,
            'fasilitas' => 'AC, Proyektor Gantung, Layar 3m, Podium, Sound System',
            'status' => StatusRuangan::Tersedia,
        ]);

        $rLab = Ruangan::create([
            'organisasi_id' => $kampus->id,
            'kode_ruangan' => 'R-LAB1',
            'nama_ruangan' => 'Lab. Komputer 1',
            'lokasi' => 'Gedung Teknologi Informasi',
            'kapasitas' => 40,
            'fasilitas' => '40 PC, AC, Proyektor, Papan Tulis Kaca',
            'status' => StatusRuangan::Tersedia,
        ]);

        Ruangan::create([
            'organisasi_id' => $kampus->id,
            'kode_ruangan' => 'R-AULA',
            'nama_ruangan' => 'Aula Fakultas',
            'lokasi' => 'Gedung Dekanat Lt. 1',
            'kapasitas' => 200,
            'fasilitas' => 'Panggung, Sound System Besar, AC Sentral, Kursi 200',
            'status' => StatusRuangan::Tersedia,
        ]);

        Ruangan::create([
            'organisasi_id' => $kampus->id,
            'kode_ruangan' => 'R-SIDANG',
            'nama_ruangan' => 'Ruang Sidang Tugas Akhir',
            'lokasi' => 'Gedung TI Lt. 2',
            'kapasitas' => 20,
            'fasilitas' => 'Meja Sidang, TV 65 inci, AC',
            'status' => StatusRuangan::Perbaikan,
        ]);

        $aPrj = Alat::create([
            'organisasi_id' => $kampus->id,
            'kode_alat' => 'ALT-01',
            'nama_alat' => 'Proyektor Epson EB-X51',
            'kategori' => 'Audio Visual',
            'jumlah_total' => 5,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Ruang Sarpras Lt. 1',
        ]);

        $aSnd = Alat::create([
            'organisasi_id' => $kampus->id,
            'kode_alat' => 'ALT-02',
            'nama_alat' => 'Sound System Portable + 2 Mic',
            'kategori' => 'Audio Visual',
            'jumlah_total' => 2,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Ruang Sarpras Lt. 1',
        ]);

        Alat::create([
            'organisasi_id' => $kampus->id,
            'kode_alat' => 'ALT-03',
            'nama_alat' => 'Layar Proyektor Tripod',
            'kategori' => 'Audio Visual',
            'jumlah_total' => 4,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Ruang Sarpras Lt. 1',
        ]);

        Alat::create([
            'organisasi_id' => $kampus->id,
            'kode_alat' => 'ALT-04',
            'nama_alat' => 'Kabel HDMI 10 Meter',
            'kategori' => 'Kabel & Konektor',
            'jumlah_total' => 6,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Lemari A2 Sarpras',
        ]);

        // Contoh peminjaman Kampus Contoh
        $p1 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0001',
            'user_id' => $mhs1->id,
            'ruangan_id' => $rSem->id,
            'waktu_mulai' => now()->addDay()->setTime(9, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 0),
            'keperluan' => 'Seminar Proposal Mahasiswa Teknologi Informasi',
            'status' => StatusPeminjaman::Menunggu,
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p1->id, 'alat_id' => $aPrj->id, 'jumlah' => 1]);

        $p2 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0002',
            'user_id' => $mhs2->id,
            'ruangan_id' => $rLab->id,
            'waktu_mulai' => now()->addDay()->setTime(13, 0),
            'waktu_selesai' => now()->addDay()->setTime(15, 0),
            'keperluan' => 'Workshop Jaringan Komputer Himpunan',
            'status' => StatusPeminjaman::Disetujui,
            'diverifikasi_oleh' => $petugasKampus->id,
            'diverifikasi_pada' => now()->subHours(3),
        ]);
        DetailPeminjamanAlat::create(['peminjaman_id' => $p2->id, 'alat_id' => $aSnd->id, 'jumlah' => 1]);

        $p3 = Peminjaman::create([
            'organisasi_id' => $kampus->id,
            'kode_peminjaman' => 'PJM-0003',
            'user_id' => $mhs1->id,
            'ruangan_id' => $rSem->id,
            'waktu_mulai' => now()->subDays(2)->setTime(8, 0),
            'waktu_selesai' => now()->subDays(2)->setTime(10, 0),
            'keperluan' => 'Rapat Koordinasi Panitia Lomba',
            'status' => StatusPeminjaman::Selesai,
            'diverifikasi_oleh' => $petugasKampus->id,
            'diverifikasi_pada' => now()->subDays(3),
        ]);
        Pengembalian::create([
            'peminjaman_id' => $p3->id,
            'waktu_kembali' => now()->subDays(2)->setTime(10, 15),
            'kondisi_kembali' => KondisiBarang::Baik,
            'catatan' => 'Ruangan bersih dan AC sudah dimatikan.',
            'dicatat_oleh' => $petugasKampus->id,
        ]);

        // 4. Organisasi 2: Kantor Contoh (Paket Dasar, tanpa dokumen, otomatis, label Nomor Karyawan)
        $kantor = Organisasi::create([
            'nama' => 'Kantor Contoh',
            'slug' => 'kantor-contoh',
            'jenis' => 'Perusahaan dan Kantor',
            'kode_gabung' => 'KANTOR-2026',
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

        User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Rina Wijaya (GA Admin)',
            'nomor_identitas' => 'KRY-001',
            'email' => 'admin@kantor.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567801',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $kantor->id,
            'nama' => 'Andi Pratama',
            'nomor_identitas' => 'KRY-014',
            'email' => 'andi@kantor.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567814',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        Ruangan::create([
            'organisasi_id' => $kantor->id,
            'kode_ruangan' => 'R-01', // sengaja sama dengan Kampus Contoh (uji TC-07)
            'nama_ruangan' => 'Ruang Rapat Meranti',
            'lokasi' => 'Lantai 3 Sayap Barat',
            'kapasitas' => 14,
            'fasilitas' => 'Smart TV 55 inci, Konferensi Video, Papan Tulis',
            'status' => StatusRuangan::Tersedia,
        ]);

        Ruangan::create([
            'organisasi_id' => $kantor->id,
            'kode_ruangan' => 'R-02',
            'nama_ruangan' => 'Ruang Rapat Ulin',
            'lokasi' => 'Lantai 3 Sayap Timur',
            'kapasitas' => 8,
            'fasilitas' => 'Monitor 43 inci, AC, Wi-Fi Khusus',
            'status' => StatusRuangan::Tersedia,
        ]);

        Alat::create([
            'organisasi_id' => $kantor->id,
            'kode_alat' => 'ALT-01',
            'nama_alat' => 'Laptop Presentasi ThinkPad',
            'kategori' => 'Perangkat IT',
            'jumlah_total' => 4,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Ruang GA Lt. 2',
        ]);

        Alat::create([
            'organisasi_id' => $kantor->id,
            'kode_alat' => 'ALT-02',
            'nama_alat' => 'Kamera Sony Alpha A6400',
            'kategori' => 'Dokumentasi',
            'jumlah_total' => 2,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Drybox GA Lt. 2',
        ]);

        // 5. Organisasi 3: Studio Nada Contoh (Paket Gratis, 2 dari 3 ruangan terpakai + tagihan INV-0007 menunggu)
        $studio = Organisasi::create([
            'nama' => 'Studio Nada Contoh',
            'slug' => 'studio-nada',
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

        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Raka Pratama (Pengelola)',
            'nomor_identitas' => 'STD-ADM',
            'email' => 'admin@studionada.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081347399899',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        User::create([
            'organisasi_id' => $studio->id,
            'nama' => 'Fadhil Syahdama',
            'nomor_identitas' => 'ANG-009',
            'email' => 'fadhil@studionada.contoh.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081347399800',
            'role' => UserRole::Peminjam,
            'is_active' => true,
        ]);

        Ruangan::create([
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

        Alat::create([
            'organisasi_id' => $studio->id,
            'kode_alat' => 'MUS-01',
            'nama_alat' => 'Mikrofon Kondensor Audio-Technica',
            'kategori' => 'Audio',
            'jumlah_total' => 3,
            'kondisi' => KondisiBarang::Baik,
            'lokasi_simpan' => 'Rak Studio B',
        ]);
    }
}
