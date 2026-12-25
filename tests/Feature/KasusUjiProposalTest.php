<?php

namespace Tests\Feature;

use App\Models\Alat;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Kasus uji TC-01 s.d. TC-14 dari Tabel 4.3 proposal UTS, dijalankan pada FasilKita.
 * TC-05 dan TC-15 s.d. TC-17 diuji langsung pada mesin virtual.
 */
class KasusUjiProposalTest extends TestCase
{
    use RefreshDatabase;

    private Organisasi $org;
    private User $admin;
    private User $peminjam;
    private Ruangan $ruang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $this->org = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $this->admin = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();
        $this->peminjam = User::where('email', 'dzul@ftulm.ac.id')->firstOrFail();
        $this->ruang = Ruangan::withoutGlobalScopes()
            ->where('organisasi_id', $this->org->id)->where('status', 'tersedia')->firstOrFail();
    }

    private function pengajuan(array $ubah = []): array
    {
        return array_merge([
            'jenis' => 'ruangan',
            'ruangan_id' => $this->ruang->id,
            'waktu_mulai' => now()->addDays(40)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addDays(40)->setTime(11, 0)->format('Y-m-d\TH:i'),
            'keperluan' => 'Kasus uji proposal',
            'dokumen' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ], $ubah);
    }

    private function terakhir(): Peminjaman
    {
        return Peminjaman::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    public function test_tc01_tc02_tc03_admin_menambah_mengubah_menghapus_ruangan(): void
    {
        $data = ['kode_ruangan' => 'R-TC', 'nama_ruangan' => 'Ruang TC', 'lokasi' => 'Gedung A', 'kapasitas' => 20, 'status' => 'tersedia'];

        $this->actingAs($this->admin)->post('/ft-ulm/ruangan', $data)->assertSessionHasNoErrors();
        $this->get('/ft-ulm/ruangan?q=R-TC')->assertSee('Ruang TC');
        $ruang = Ruangan::withoutGlobalScopes()->where('kode_ruangan', 'R-TC')->firstOrFail();

        $this->put("/ft-ulm/ruangan/{$ruang->id}", ['kapasitas' => 35] + $data)->assertSessionHasNoErrors();
        $this->assertSame(35, (int) $ruang->fresh()->kapasitas);

        $this->delete("/ft-ulm/ruangan/{$ruang->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted('ruangan', ['id' => $ruang->id]);
    }

    public function test_tc04_peminjam_membuat_mengubah_membatalkan_pengajuan(): void
    {
        $this->actingAs($this->peminjam)->post('/ft-ulm/peminjaman', $this->pengajuan())->assertSessionHasNoErrors();
        $pjm = $this->terakhir();
        $this->assertSame('menunggu', $pjm->status->value);

        $this->put("/ft-ulm/peminjaman/{$pjm->id}", $this->pengajuan(['keperluan' => 'Keperluan diubah']))->assertSessionHasNoErrors();
        $this->assertSame('Keperluan diubah', $pjm->fresh()->keperluan);

        $this->post("/ft-ulm/peminjaman/{$pjm->id}/batal")->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $pjm->fresh()->status->value);
    }

    public function test_tc06_tc07_kolom_wajib_kosong_dan_jam_selesai_lebih_awal_ditolak(): void
    {
        $jumlah = Peminjaman::withoutGlobalScopes()->count();

        $this->actingAs($this->peminjam)->post('/ft-ulm/peminjaman', ['jenis' => 'ruangan'])
            ->assertSessionHasErrors(['ruangan_id', 'waktu_mulai', 'waktu_selesai', 'keperluan', 'dokumen']);

        $this->post('/ft-ulm/peminjaman', $this->pengajuan([
            'waktu_selesai' => now()->addDays(40)->setTime(8, 0)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('waktu_selesai');

        $this->assertSame($jumlah, Peminjaman::withoutGlobalScopes()->count());
    }

    public function test_tc08_jpg_dan_pdf_lebih_dari_2_mb_ditolak_pdf_2_mb_diterima(): void
    {
        $this->actingAs($this->peminjam);

        $this->post('/ft-ulm/peminjaman', $this->pengajuan(['dokumen' => UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')]))
            ->assertSessionHasErrors('dokumen');
        $this->post('/ft-ulm/peminjaman', $this->pengajuan(['dokumen' => UploadedFile::fake()->create('besar.pdf', 2150, 'application/pdf')]))
            ->assertSessionHasErrors('dokumen');
        $this->post('/ft-ulm/peminjaman', $this->pengajuan(['dokumen' => UploadedFile::fake()->create('pas.pdf', 2048, 'application/pdf')]))
            ->assertSessionHasNoErrors();
    }

    public function test_tc09_alat_melebihi_sisa_stok_ditolak(): void
    {
        $alat = Alat::withoutGlobalScopes()->where('organisasi_id', $this->org->id)->where('kondisi', 'baik')->firstOrFail();
        $jumlah = Peminjaman::withoutGlobalScopes()->count();

        $this->actingAs($this->peminjam)->post('/ft-ulm/peminjaman', $this->pengajuan([
            'jenis' => 'alat',
            'ruangan_id' => null,
            'alat' => [['alat_id' => $alat->id, 'jumlah' => $alat->jumlah_total + 1]],
        ]))->assertSessionHasErrors();

        $this->assertSame($jumlah, Peminjaman::withoutGlobalScopes()->count());
    }

    public function test_tc10_ruangan_beririsan_dengan_yang_disetujui_ditolak(): void
    {
        $this->actingAs($this->peminjam)->post('/ft-ulm/peminjaman', $this->pengajuan())->assertSessionHasNoErrors();
        $pjm = $this->terakhir();
        $this->actingAs($this->admin)->post("/ft-ulm/verifikasi/{$pjm->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame('disetujui', $pjm->fresh()->status->value);

        $this->actingAs($this->peminjam)->post('/ft-ulm/peminjaman', $this->pengajuan([
            'waktu_mulai' => now()->addDays(40)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'waktu_selesai' => now()->addDays(40)->setTime(12, 0)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('ruangan_id');
    }

    public function test_tc11_tc12_akses_admin_dan_pengajuan_orang_lain_ditolak(): void
    {
        $this->actingAs($this->peminjam)->get('/ft-ulm/anggota')->assertForbidden();

        $this->post('/ft-ulm/peminjaman', $this->pengajuan())->assertSessionHasNoErrors();
        $pjm = $this->terakhir();
        $lain = User::where('email', 'daffa@ftulm.ac.id')->firstOrFail();

        $this->actingAs($lain)->put("/ft-ulm/peminjaman/{$pjm->id}", $this->pengajuan())->assertForbidden();
    }

    public function test_tc13_percobaan_login_keenam_ditunda(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $respons = $this->post('/login', ['email' => 'dzul@ftulm.ac.id', 'password' => 'salah-terus']);
        }

        $respons->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
    }

    public function test_tc14_teks_sql_injection_dan_xss_dianggap_data_biasa(): void
    {
        $this->post('/ft-ulm/login', ['identifier' => "' OR '1'='1", 'password' => "' OR '1'='1"])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();

        $this->actingAs($this->admin)->get('/ft-ulm/ruangan?q=' . urlencode("' OR '1'='1"))
            ->assertOk()->assertDontSee($this->ruang->nama_ruangan);

        $this->actingAs($this->peminjam)->post('/ft-ulm/peminjaman', $this->pengajuan(['keperluan' => '<script>alert(1)</script>']))
            ->assertSessionHasNoErrors();
        $this->get('/ft-ulm/peminjaman/' . $this->terakhir()->id)
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
