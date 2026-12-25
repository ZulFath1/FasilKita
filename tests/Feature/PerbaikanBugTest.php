<?php

namespace Tests\Feature;

use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerbaikanBugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_pengajuan_tanggal_lampau_ditolak_dengan_pesan_indonesia(): void
    {
        $org = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $ruang = Ruangan::withoutGlobalScopes()->where('organisasi_id', $org->id)->firstOrFail();

        $this->actingAs($this->user('dzul@ftulm.ac.id'))
            ->post('/ft-ulm/peminjaman', [
                'jenis' => 'ruangan',
                'ruangan_id' => $ruang->id,
                'waktu_mulai' => now()->subDays(3)->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->subDays(3)->addHour()->format('Y-m-d\TH:i'),
                'keperluan' => 'Uji tanggal lampau',
            ])
            ->assertSessionHasErrors('waktu_mulai');

        $this->assertStringContainsString('tidak boleh sebelum', session('errors')->first('waktu_mulai'));
    }

    public function test_admin_tidak_bisa_menurunkan_peran_sendiri(): void
    {
        $admin = $this->user('admin@ftulm.ac.id');

        $this->actingAs($admin)->put("/ft-ulm/anggota/{$admin->id}", [
            'nama' => $admin->nama,
            'nomor_identitas' => $admin->nomor_identitas,
            'email' => $admin->email,
            'role' => 'peminjam',
        ])->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role->value);
    }

    public function test_kode_ruangan_terhapus_bisa_dipakai_lagi(): void
    {
        $admin = $this->user('admin@ftulm.ac.id');
        $data = ['kode_ruangan' => 'R-UJI', 'nama_ruangan' => 'Ruang Uji', 'lokasi' => 'Gedung Uji', 'kapasitas' => 10, 'status' => 'tersedia'];

        $this->actingAs($admin)->post('/ft-ulm/ruangan', $data)->assertSessionHasNoErrors();
        $ruang = Ruangan::withoutGlobalScopes()->where('kode_ruangan', 'R-UJI')->firstOrFail();
        $this->actingAs($admin)->delete("/ft-ulm/ruangan/{$ruang->id}");
        $this->actingAs($admin)->post('/ft-ulm/ruangan', $data)->assertSessionHasNoErrors();

        $this->assertSame(1, Ruangan::withoutGlobalScopes()->where('kode_ruangan', 'R-UJI')->whereNull('deleted_at')->count());
    }

    public function test_pengembalian_sebelum_waktu_pinjam_ditolak(): void
    {
        $org = Organisasi::where('slug', 'ft-ulm')->firstOrFail();
        $pjm = Peminjaman::withoutGlobalScopes()->where('organisasi_id', $org->id)->where('status', 'disetujui')->firstOrFail();

        $this->actingAs($this->user('petugas@ftulm.ac.id'))
            ->post("/ft-ulm/pengembalian/{$pjm->id}", [
                'waktu_kembali' => $pjm->waktu_mulai->copy()->subDay()->format('Y-m-d\TH:i'),
                'kondisi_kembali' => 'baik',
            ])
            ->assertSessionHasErrors('waktu_kembali');
    }
}
