<?php

namespace Tests\Feature;

use App\Enums\StatusLangganan;
use App\Enums\UserRole;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Models\User;
use App\Services\LanggananService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uji batas kuota tiap paket langganan: Gratis (25 pengguna, 3 ruangan, 10 alat),
 * Dasar (300 pengguna, 15 ruangan, 100 alat), dan Pro (tanpa batas).
 */
class BatasPaketLanggananTest extends TestCase
{
    use RefreshDatabase;

    private int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public static function paketBerbatasProvider(): array
    {
        return [
            'paket Gratis (25 pengguna)' => ['Gratis', 25],
            'paket Dasar (300 pengguna)' => ['Dasar', 300],
        ];
    }

    #[DataProvider('paketBerbatasProvider')]
    public function test_batas_pengguna_aktif_ditegakkan_di_semua_jalur(string $namaPaket, int $batas): void
    {
        [$org, $admin] = $this->buatOrganisasi($namaPaket);
        $this->assertSame($batas, Paket::where('nama', $namaPaket)->value('maks_pengguna'));

        // Isi sampai tersisa satu kursi (admin ikut dihitung).
        $this->isiPengguna($org, $batas - 2);
        $nonaktif = $this->isiPengguna($org, 1, aktif: false)[0];
        $this->assertSame($batas - 1, $this->jumlahAktif($org));

        // Kursi terakhir masih boleh diisi admin.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('terakhir'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");
        $this->assertSame($batas, $this->jumlahAktif($org));

        // 1) Admin menambah anggota saat penuh -> ditolak.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('lebih'))
            ->assertSessionHasErrors('paket');

        // 2) Pendaftaran mandiri dengan kode gabung saat penuh -> ditolak.
        auth()->logout();
        $this->post("/{$org->slug}/daftar-anggota", $this->dataDaftar($org, 'mandiri'))
            ->assertSessionHasErrors('paket');
        $this->assertGuest();

        // 3) Mengaktifkan kembali akun nonaktif saat penuh -> ditolak.
        $this->actingAs($admin)
            ->patch("/{$org->slug}/anggota/{$nonaktif->id}/status")
            ->assertSessionHasErrors('paket');
        $this->assertFalse($nonaktif->fresh()->is_active);

        $this->assertSame($batas, $this->jumlahAktif($org));
        $this->assertDatabaseMissing('users', ['email' => 'lebih@contoh.id']);
        $this->assertDatabaseMissing('users', ['email' => 'mandiri@contoh.id']);

        // Akun nonaktif tidak dihitung: setelah satu anggota dinonaktifkan, kursi terbuka lagi.
        $anggotaAktif = User::where('organisasi_id', $org->id)->where('email', 'terakhir@contoh.id')->firstOrFail();
        $this->actingAs($admin)->patch("/{$org->slug}/anggota/{$anggotaAktif->id}/status")->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch("/{$org->slug}/anggota/{$nonaktif->id}/status")->assertSessionHasNoErrors();
        $this->assertTrue($nonaktif->fresh()->is_active);
        $this->assertSame($batas, $this->jumlahAktif($org));
    }

    #[DataProvider('paketBerbatasProvider')]
    public function test_pesan_batas_menyebut_paket_dan_angka_kuota(string $namaPaket, int $batas): void
    {
        [$org, $admin] = $this->buatOrganisasi($namaPaket);
        $this->isiPengguna($org, $batas - 1);

        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('lebih'))
            ->assertSessionHasErrors([
                'paket' => "Batas paket {$namaPaket} tercapai ({$batas} dari {$batas} pengguna aktif). Tingkatkan paket langganan untuk menambah data baru.",
            ]);

        $this->actingAs($admin)
            ->get("/{$org->slug}/langganan")
            ->assertOk()
            ->assertSee("{$batas}/{$batas}");
    }

    public function test_paket_pro_tanpa_batas_pengguna(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Pro');
        $this->assertNull(Paket::where('nama', 'Pro')->value('maks_pengguna'));

        // Melewati batas paket Dasar (300) sekalipun tetap diterima.
        $this->isiPengguna($org, 320);
        $nonaktif = $this->isiPengguna($org, 1, aktif: false)[0];

        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('pro'))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch("/{$org->slug}/anggota/{$nonaktif->id}/status")
            ->assertSessionHasNoErrors();

        auth()->logout();
        $this->post("/{$org->slug}/daftar-anggota", $this->dataDaftar($org, 'mandiri'))
            ->assertSessionHasNoErrors();

        $this->assertSame(324, $this->jumlahAktif($org));
        $this->assertFalse(app(LanggananService::class)->ringkasanKuota($org)['pengguna']['penuh']);
    }

    public function test_upgrade_lewat_pembayaran_menaikkan_batas_dan_kedaluwarsa_kembali_ke_gratis(): void
    {
        config(['midtrans.server_key' => 'SB-Mid-server-UJI', 'midtrans.client_key' => 'SB-Mid-client-UJI', 'midtrans.signature_key' => '']);
        [$org, $admin] = $this->buatOrganisasi('Gratis');
        $this->isiPengguna($org, 24);

        $this->actingAs($admin)->post("/{$org->slug}/anggota", $this->dataAnggota('a26'))->assertSessionHasErrors('paket');

        // Bayar paket Dasar; Midtrans mengirim notifikasi settlement.
        $dasar = Paket::where('nama', 'Dasar')->firstOrFail();
        $tagihan = app(LanggananService::class)->buatTagihan($org, $dasar);
        $tagihan->update(['midtrans_order_id' => $tagihan->nomor_tagihan . '-UJI001']);
        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan->fresh(), 'settlement'))->assertOk();

        $this->actingAs($admin)->post("/{$org->slug}/anggota", $this->dataAnggota('a26'))->assertSessionHasNoErrors();
        $this->assertSame(26, $this->jumlahAktif($org));

        // Masa aktif habis -> kembali ke batas Gratis; data lama tetap, anggota baru ditolak.
        $tagihan->refresh()->update(['berakhir_pada' => now()->subMinute()]);
        app(LanggananService::class)->cekMasaAktifSemua();

        $this->assertSame('Gratis', app(LanggananService::class)->paketAktif($org)->nama);
        $this->assertSame(26, $this->jumlahAktif($org));
        $this->actingAs($admin)->post("/{$org->slug}/anggota", $this->dataAnggota('a27'))->assertSessionHasErrors('paket');
    }

    public static function kuotaLainProvider(): array
    {
        return [
            'Gratis ruangan' => ['Gratis', 'ruangan', 3],
            'Gratis alat' => ['Gratis', 'alat', 10],
            'Dasar ruangan' => ['Dasar', 'ruangan', 15],
            'Dasar alat' => ['Dasar', 'alat', 100],
        ];
    }

    #[DataProvider('kuotaLainProvider')]
    public function test_batas_ruangan_dan_alat_tiap_paket(string $namaPaket, string $jenis, int $batas): void
    {
        [$org, $admin] = $this->buatOrganisasi($namaPaket);
        $this->isiData($org, $jenis, $batas - 1);

        $this->actingAs($admin)->post("/{$org->slug}/{$jenis}", $this->dataInventaris($jenis, 'X1'))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/{$org->slug}/{$jenis}", $this->dataInventaris($jenis, 'X2'))
            ->assertSessionHasErrors('paket');

        $this->assertSame($batas, DB::table($jenis)->where('organisasi_id', $org->id)->whereNull('deleted_at')->count());
    }

    public function test_paket_pro_tanpa_batas_ruangan_dan_alat(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Pro');
        $this->isiData($org, 'ruangan', 20);
        $this->isiData($org, 'alat', 120);

        $this->actingAs($admin)->post("/{$org->slug}/ruangan", $this->dataInventaris('ruangan', 'X1'))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/{$org->slug}/alat", $this->dataInventaris('alat', 'X1'))->assertSessionHasNoErrors();
    }

    /** @return array{0: Organisasi, 1: User} */
    private function buatOrganisasi(string $namaPaket): array
    {
        $slug = 'uji-' . strtolower($namaPaket) . '-' . (++$this->urutan);
        $org = Organisasi::create([
            'nama' => "Organisasi Uji {$namaPaket}",
            'slug' => $slug,
            'jenis' => 'Komunitas dan Lembaga Sosial',
            'kode_gabung' => strtoupper('UJI' . $this->urutan . substr($namaPaket, 0, 3)),
            'label_identitas' => 'Nomor Anggota',
            'wajib_dokumen' => false,
            'mode_persetujuan' => 'manual',
            'status' => 'aktif',
        ]);

        $admin = User::create([
            'organisasi_id' => $org->id,
            'nama' => 'Admin Uji',
            'nomor_identitas' => 'ADM-001',
            'email' => "admin@{$slug}.id",
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $paket = Paket::where('nama', $namaPaket)->firstOrFail();
        if ($paket->harga_bulanan > 0) {
            Langganan::create([
                'organisasi_id' => $org->id,
                'paket_id' => $paket->id,
                'nomor_tagihan' => 'UJI-' . $org->id,
                'jumlah_tagihan' => $paket->harga_bulanan,
                'mulai_pada' => now()->subDay(),
                'berakhir_pada' => now()->addDays(29),
                'status' => StatusLangganan::Aktif,
                'metode_pembayaran' => 'manual',
            ]);
        }

        $this->assertSame($namaPaket, app(LanggananService::class)->paketAktif($org)->nama);

        return [$org, $admin];
    }

    /** @return list<User> */
    private function isiPengguna(Organisasi $org, int $jumlah, bool $aktif = true): array
    {
        $hash = Hash::make('password123');
        $baris = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $n = ++$this->urutan;
            $baris[] = [
                'organisasi_id' => $org->id,
                'nama' => "Anggota {$n}",
                'nomor_identitas' => "AGT-{$n}",
                'email' => "anggota{$n}@{$org->slug}.id",
                'password' => $hash,
                'role' => UserRole::Peminjam->value,
                'is_active' => $aktif,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        foreach (array_chunk($baris, 100) as $potongan) {
            DB::table('users')->insert($potongan);
        }

        return User::where('organisasi_id', $org->id)
            ->whereIn('email', array_column($baris, 'email'))
            ->get()
            ->all();
    }

    private function isiData(Organisasi $org, string $jenis, int $jumlah): void
    {
        $baris = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $baris[] = $jenis === 'ruangan'
                ? ['organisasi_id' => $org->id, 'kode_ruangan' => "R-{$i}", 'nama_ruangan' => "Ruang {$i}", 'lokasi' => 'Gedung A', 'kapasitas' => 10, 'status' => 'tersedia', 'created_at' => now(), 'updated_at' => now()]
                : ['organisasi_id' => $org->id, 'kode_alat' => "A-{$i}", 'nama_alat' => "Alat {$i}", 'kategori' => 'Elektronik', 'jumlah_total' => 1, 'kondisi' => 'baik', 'lokasi_simpan' => 'Gudang', 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($baris, 100) as $potongan) {
            DB::table($jenis)->insert($potongan);
        }
    }

    private function jumlahAktif(Organisasi $org): int
    {
        return User::where('organisasi_id', $org->id)->where('is_active', true)->count();
    }

    private function dataAnggota(string $nama): array
    {
        return [
            'nama' => "Anggota {$nama}",
            'nomor_identitas' => "NEW-{$nama}",
            'email' => "{$nama}@contoh.id",
            'role' => 'peminjam',
            'password' => 'password123',
        ];
    }

    private function dataDaftar(Organisasi $org, string $nama): array
    {
        return [
            'kode_gabung' => $org->kode_gabung,
            'nama' => "Anggota {$nama}",
            'nomor_identitas' => "REG-{$nama}",
            'email' => "{$nama}@contoh.id",
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    private function dataInventaris(string $jenis, string $kode): array
    {
        return $jenis === 'ruangan'
            ? ['kode_ruangan' => $kode, 'nama_ruangan' => "Ruang {$kode}", 'lokasi' => 'Gedung B', 'kapasitas' => 8, 'status' => 'tersedia']
            : ['kode_alat' => $kode, 'nama_alat' => "Alat {$kode}", 'kategori' => 'Elektronik', 'jumlah_total' => 2, 'kondisi' => 'baik', 'lokasi_simpan' => 'Gudang'];
    }

    private function notifikasi(Langganan $tagihan, string $status): array
    {
        $payload = [
            'order_id' => $tagihan->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $tagihan->jumlah_tagihan . '.00',
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . config('midtrans.server_key'));

        return $payload;
    }
}
