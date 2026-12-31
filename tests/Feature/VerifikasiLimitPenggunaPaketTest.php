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
use Tests\TestCase;

/**
 * Audit & verifikasi menyeluruh atas 12 skenario batas pengguna aktif (maks_pengguna)
 * pada setiap paket langganan FasilKita: Gratis (25), Dasar (300), dan Pro (tanpa batas).
 */
class VerifikasiLimitPenggunaPaketTest extends TestCase
{
    use RefreshDatabase;

    private int $urutan = 0;

    private static ?string $cachedHash = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bva_gratis_batas_pas_24_ke_25_berhasil(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Gratis');
        $this->assertSame(25, Paket::where('nama', 'Gratis')->value('maks_pengguna'));

        // Admin = 1 user aktif; tambah 23 -> total 24 user aktif.
        $this->isiPenggunaBulk($org, 23);
        $this->assertSame(24, $this->jumlahAktif($org));

        // Tambah user aktif ke-25 harus berhasil (total 25/25).
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('ke25'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");

        $this->assertSame(25, $this->jumlahAktif($org));
        $this->assertDatabaseHas('users', [
            'organisasi_id' => $org->id,
            'email' => 'ke25@audit.id',
            'is_active' => true,
        ]);
    }

    public function test_bva_gratis_melebihi_batas_25_ke_26_ditolak(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Gratis');

        // Admin + 24 = 25 user aktif (penuh).
        $this->isiPenggunaBulk($org, 24);
        $this->assertSame(25, $this->jumlahAktif($org));

        // Tambah user ke-26 harus ditolak.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('ke26'))
            ->assertSessionHasErrors('paket');

        $this->assertSame(25, $this->jumlahAktif($org));
        $this->assertDatabaseMissing('users', [
            'organisasi_id' => $org->id,
            'email' => 'ke26@audit.id',
        ]);
    }

    public function test_bva_dasar_batas_pas_299_ke_300_berhasil(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Dasar');
        $this->assertSame(300, Paket::where('nama', 'Dasar')->value('maks_pengguna'));

        // Admin + 298 = 299 user aktif.
        $this->isiPenggunaBulk($org, 298);
        $this->assertSame(299, $this->jumlahAktif($org));

        // Tambah user aktif ke-300 harus berhasil (total 300/300).
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('ke300'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");

        $this->assertSame(300, $this->jumlahAktif($org));
        $this->assertDatabaseHas('users', [
            'organisasi_id' => $org->id,
            'email' => 'ke300@audit.id',
            'is_active' => true,
        ]);
    }

    public function test_bva_dasar_melebihi_batas_300_ke_301_ditolak(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Dasar');

        // Admin + 299 = 300 user aktif (penuh).
        $this->isiPenggunaBulk($org, 299);
        $this->assertSame(300, $this->jumlahAktif($org));

        // Tambah user ke-301 harus ditolak.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('ke301'))
            ->assertSessionHasErrors('paket');

        $this->assertSame(300, $this->jumlahAktif($org));
        $this->assertDatabaseMissing('users', [
            'organisasi_id' => $org->id,
            'email' => 'ke301@audit.id',
        ]);
    }

    public function test_bva_pro_tanpa_batas_di_atas_300_berhasil(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Pro');
        $this->assertNull(Paket::where('nama', 'Pro')->value('maks_pengguna'));

        // Admin + 299 = 300 user aktif.
        $this->isiPenggunaBulk($org, 299);
        $this->assertSame(300, $this->jumlahAktif($org));

        // User ke-301 dan ke-302 tetap berhasil ditambahkan.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('pro301'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");

        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('pro302'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");

        $this->assertSame(302, $this->jumlahAktif($org));
        $this->assertFalse(app(LanggananService::class)->ringkasanKuota($org)['pengguna']['penuh']);
    }

    public function test_jalur_admin_tambah_anggota_ditolak_saat_kuota_penuh_dan_tidak_tersimpan(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Gratis');
        $this->isiPenggunaBulk($org, 24);
        $this->assertSame(25, $this->jumlahAktif($org));

        $totalAwal = User::where('organisasi_id', $org->id)->count();

        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('jalur1'))
            ->assertSessionHasErrors('paket');

        $this->assertSame($totalAwal, User::where('organisasi_id', $org->id)->count());
        $this->assertDatabaseMissing('users', ['email' => 'jalur1@audit.id']);
    }

    public function test_jalur_daftar_mandiri_kode_gabung_ditolak_saat_kuota_penuh_dan_tidak_tersimpan(): void
    {
        [$org] = $this->buatOrganisasi('Gratis');
        $this->isiPenggunaBulk($org, 24);
        $this->assertSame(25, $this->jumlahAktif($org));

        $totalAwal = User::where('organisasi_id', $org->id)->count();

        $this->post("/{$org->slug}/daftar-anggota", $this->dataDaftarMandiri($org, 'jalur2'))
            ->assertSessionHasErrors('paket');

        $this->assertGuest();
        $this->assertSame($totalAwal, User::where('organisasi_id', $org->id)->count());
        $this->assertDatabaseMissing('users', ['email' => 'jalur2@audit.id']);
    }

    public function test_jalur_reaktivasi_akun_nonaktif_ditolak_saat_kuota_penuh_dan_tetap_nonaktif(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Gratis');
        $this->isiPenggunaBulk($org, 24, aktif: true);
        $nonaktif = $this->isiPenggunaBulk($org, 1, aktif: false)[0];

        $this->assertSame(25, $this->jumlahAktif($org));
        $this->assertFalse($nonaktif->is_active);

        $this->actingAs($admin)
            ->patch("/{$org->slug}/anggota/{$nonaktif->id}/status")
            ->assertSessionHasErrors('paket');

        $this->assertFalse($nonaktif->fresh()->is_active);
        $this->assertSame(25, $this->jumlahAktif($org));
    }

    public function test_edge_case_menonaktifkan_satu_user_membuka_slot_untuk_user_baru(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Gratis');
        $anggota = $this->isiPenggunaBulk($org, 24, aktif: true);
        $this->assertSame(25, $this->jumlahAktif($org));

        // Nonaktifkan 1 user aktif -> total aktif turun menjadi 24.
        $target = $anggota[0];
        $this->actingAs($admin)
            ->patch("/{$org->slug}/anggota/{$target->id}/status")
            ->assertSessionHasNoErrors();

        $this->assertFalse($target->fresh()->is_active);
        $this->assertSame(24, $this->jumlahAktif($org));

        // Tambah 1 user baru harus berhasil.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('pengganti'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");

        $this->assertSame(25, $this->jumlahAktif($org));
        $this->assertDatabaseHas('users', [
            'organisasi_id' => $org->id,
            'email' => 'pengganti@audit.id',
            'is_active' => true,
        ]);
    }

    public function test_transisi_upgrade_paket_gratis_ke_dasar_via_super_admin_membuka_slot_ke_26(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Gratis');
        $this->isiPenggunaBulk($org, 24);
        $this->assertSame(25, $this->jumlahAktif($org));

        // Saat masih Gratis & penuh, user ke-26 ditolak.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('upgrade26'))
            ->assertSessionHasErrors('paket');

        // Admin memilih paket Dasar -> membuat tagihan menunggu.
        $dasar = Paket::where('nama', 'Dasar')->firstOrFail();
        $this->actingAs($admin)
            ->post("/{$org->slug}/langganan/pilih", ['paket_id' => $dasar->id])
            ->assertSessionHasNoErrors();

        $tagihan = Langganan::where('organisasi_id', $org->id)
            ->where('status', StatusLangganan::Menunggu->value)
            ->latest('id')
            ->firstOrFail();

        // Super Admin mengonfirmasi tagihan secara manual (tanpa payment gateway live).
        $superAdmin = User::where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $this->actingAs($superAdmin)
            ->post("/super-admin/tagihan/{$tagihan->id}/konfirmasi")
            ->assertSessionHasNoErrors();

        $this->assertSame('Dasar', app(LanggananService::class)->paketAktif($org)->nama);

        // Setelah upgrade aktif, penambahan user ke-26 berhasil.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('upgrade26'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$org->slug}/anggota");

        $this->assertSame(26, $this->jumlahAktif($org));
    }

    public function test_transisi_kedaluwarsa_command_cek_langganan_mengembalikan_ke_gratis_tanpa_menghapus_user_lama(): void
    {
        [$org, $admin] = $this->buatOrganisasi('Dasar');

        // Admin + 29 = 30 user aktif di paket Dasar.
        $this->isiPenggunaBulk($org, 29);
        $this->assertSame(30, $this->jumlahAktif($org));

        // Simulasikan langganan Dasar melewati berakhir_pada.
        Langganan::where('organisasi_id', $org->id)
            ->where('status', StatusLangganan::Aktif->value)
            ->update(['berakhir_pada' => now()->subMinute()]);

        // Jalankan Artisan command fasilkita:cek-langganan.
        $this->artisan('fasilkita:cek-langganan')
            ->expectsOutputToContain('1 langganan ditandai berakhir.')
            ->assertSuccessful();

        // Paket aktif kembali ke Gratis, 30 user lama tetap utuh & aktif.
        $this->assertSame('Gratis', app(LanggananService::class)->paketAktif($org)->nama);
        $this->assertSame(30, $this->jumlahAktif($org));

        // Penambahan user ke-31 ditolak.
        $this->actingAs($admin)
            ->post("/{$org->slug}/anggota", $this->dataAnggota('ke31'))
            ->assertSessionHasErrors('paket');

        $this->assertSame(30, $this->jumlahAktif($org));
        $this->assertDatabaseMissing('users', ['email' => 'ke31@audit.id']);
    }

    public function test_isolasi_multi_tenant_kuota_penuh_org_a_tidak_memengaruhi_org_b(): void
    {
        [$orgA, $adminA] = $this->buatOrganisasi('Gratis');
        [$orgB, $adminB] = $this->buatOrganisasi('Gratis');

        // Org A penuh 25/25; Org B hanya 5/25 (Admin + 4).
        $this->isiPenggunaBulk($orgA, 24);
        $this->isiPenggunaBulk($orgB, 4);

        $this->assertSame(25, $this->jumlahAktif($orgA));
        $this->assertSame(5, $this->jumlahAktif($orgB));

        // Org A ditolak menambah user ke-26.
        $this->actingAs($adminA)
            ->post("/{$orgA->slug}/anggota", $this->dataAnggota('orgA26'))
            ->assertSessionHasErrors('paket');

        // Org B tetap berhasil menambah user ke-6.
        $this->actingAs($adminB)
            ->post("/{$orgB->slug}/anggota", $this->dataAnggota('orgB6'))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/{$orgB->slug}/anggota");

        $this->assertSame(25, $this->jumlahAktif($orgA));
        $this->assertSame(6, $this->jumlahAktif($orgB));
    }

    /** @return array{0: Organisasi, 1: User} */
    private function buatOrganisasi(string $namaPaket): array
    {
        $seq = ++$this->urutan;
        $slug = 'audit-' . strtolower($namaPaket) . '-' . $seq;

        $org = Organisasi::create([
            'nama' => "Organisasi Audit {$namaPaket} {$seq}",
            'slug' => $slug,
            'jenis' => 'Komunitas dan Lembaga Sosial',
            'kode_gabung' => strtoupper('AUD' . $seq . substr($namaPaket, 0, 3)),
            'label_identitas' => 'Nomor Anggota',
            'wajib_dokumen' => false,
            'mode_persetujuan' => 'manual',
            'status' => 'aktif',
        ]);

        $admin = User::create([
            'organisasi_id' => $org->id,
            'nama' => "Admin Audit {$seq}",
            'nomor_identitas' => "ADM-{$seq}",
            'email' => "admin@{$slug}.id",
            'password' => $this->passwordHash(),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $paket = Paket::where('nama', $namaPaket)->firstOrFail();
        if ($paket->harga_bulanan > 0) {
            Langganan::create([
                'organisasi_id' => $org->id,
                'paket_id' => $paket->id,
                'nomor_tagihan' => 'AUD-' . $org->id,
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
    private function isiPenggunaBulk(Organisasi $org, int $jumlah, bool $aktif = true): array
    {
        $hash = $this->passwordHash();
        $now = now();
        $baris = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $n = ++$this->urutan;
            $baris[] = [
                'organisasi_id' => $org->id,
                'nama' => "Anggota Audit {$n}",
                'nomor_identitas' => "AUD-AGT-{$n}",
                'email' => "anggota{$n}@{$org->slug}.id",
                'password' => $hash,
                'role' => UserRole::Peminjam->value,
                'is_active' => $aktif,
                'created_at' => $now,
                'updated_at' => $now,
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

    private function jumlahAktif(Organisasi $org): int
    {
        return User::where('organisasi_id', $org->id)
            ->where('is_active', true)
            ->count();
    }

    private function dataAnggota(string $suffix): array
    {
        return [
            'nama' => "Anggota {$suffix}",
            'nomor_identitas' => "ID-{$suffix}",
            'email' => "{$suffix}@audit.id",
            'role' => 'peminjam',
            'password' => 'password123',
        ];
    }

    private function dataDaftarMandiri(Organisasi $org, string $suffix): array
    {
        return [
            'kode_gabung' => $org->kode_gabung,
            'nama' => "Mandiri {$suffix}",
            'nomor_identitas' => "REG-{$suffix}",
            'email' => "{$suffix}@audit.id",
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    private function passwordHash(): string
    {
        return self::$cachedHash ??= Hash::make('password123');
    }
}
