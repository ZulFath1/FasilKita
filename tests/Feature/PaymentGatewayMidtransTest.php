<?php

namespace Tests\Feature;

use App\Enums\StatusLangganan;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Models\User;
use App\Services\LanggananService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Alur pembayaran tagihan langganan lewat Midtrans Snap. API Midtrans di-mock
 * dengan Http::fake sehingga test tidak butuh internet maupun key asli.
 */
class PaymentGatewayMidtransTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-UJI';

    private Organisasi $studio;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        config([
            'midtrans.server_key' => self::SERVER_KEY,
            'midtrans.client_key' => 'SB-Mid-client-UJI',
            'midtrans.signature_key' => '',
        ]);

        $this->studio = Organisasi::where('slug', 'nada-studio')->firstOrFail();
        $this->admin = User::where('email', 'admin@nadastudio.id')->firstOrFail();
    }

    public function test_halaman_langganan_menampilkan_tombol_bayar_dan_snap_js(): void
    {
        $this->actingAs($this->admin)
            ->get('/nada-studio/langganan')
            ->assertOk()
            ->assertSee('Bayar Sekarang')
            ->assertSee('app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('data-client-key="SB-Mid-client-UJI"', false);
    }

    public function test_tanpa_key_midtrans_kembali_ke_konfirmasi_manual(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);
        $tagihan = $this->tagihanBaru();

        $this->actingAs($this->admin)
            ->get('/nada-studio/langganan')
            ->assertOk()
            ->assertDontSee('Bayar Sekarang')
            ->assertDontSee('snap.js')
            ->assertSee('Menunggu konfirmasi Tim Penyedia');

        $this->actingAs($this->admin)
            ->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")
            ->assertStatus(422)
            ->assertJsonValidationErrors('tagihan');
    }

    public function test_bayar_membuat_transaksi_snap_dan_menyimpan_token(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-token-123', 'redirect_url' => 'https://x'], 201)]);
        $tagihan = $this->tagihanBaru();

        $this->actingAs($this->admin)
            ->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")
            ->assertOk()
            ->assertExactJson(['snap_token' => 'snap-token-123']);

        Http::assertSent(function (Request $request) use ($tagihan) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic ' . base64_encode(self::SERVER_KEY . ':'))
                && str_starts_with($request['transaction_details']['order_id'], $tagihan->nomor_tagihan . '-')
                && $request['transaction_details']['gross_amount'] === 99000
                && $request['item_details'][0]['price'] === 99000;
        });

        $tagihan->refresh();
        $this->assertSame('snap-token-123', $tagihan->snap_token);
        $this->assertNotNull($tagihan->midtrans_order_id);
        $this->assertSame(StatusLangganan::Menunggu, $tagihan->status);

        // Klik kedua memakai token yang sama, tidak membuat transaksi baru.
        $this->actingAs($this->admin)
            ->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")
            ->assertExactJson(['snap_token' => 'snap-token-123']);
        Http::assertSentCount(1);
    }

    public function test_gagal_menghubungi_midtrans_dijawab_pesan_rapi(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Access denied']], 401)]);
        $tagihan = $this->tagihanBaru();

        $this->actingAs($this->admin)
            ->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")
            ->assertStatus(422)
            ->assertJsonValidationErrors('tagihan');

        $this->assertNull($tagihan->fresh()->snap_token);
    }

    public function test_notifikasi_settlement_mengaktifkan_paket(): void
    {
        $tagihan = $this->tagihanSiapBayar();

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'settlement'))
            ->assertOk()
            ->assertJson(['status' => 'aktif']);

        $tagihan->refresh();
        $this->assertSame(StatusLangganan::Aktif, $tagihan->status);
        $this->assertSame('bank_transfer', $tagihan->metode_pembayaran);
        $this->assertNotNull($tagihan->dibayar_pada);
        $this->assertTrue($tagihan->berakhir_pada->between(now()->addDays(29), now()->addDays(31)));

        // Batas langsung naik ke paket Dasar: ruangan ke-4 kini diterima (sebelumnya maks 3).
        $this->actingAs($this->admin)
            ->post('/nada-studio/ruangan', ['kode_ruangan' => 'STD-3', 'nama_ruangan' => 'Studio C', 'lokasi' => 'Lt 2', 'kapasitas' => 6, 'status' => 'tersedia'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post('/nada-studio/ruangan', ['kode_ruangan' => 'STD-4', 'nama_ruangan' => 'Studio D', 'lokasi' => 'Lt 2', 'kapasitas' => 6, 'status' => 'tersedia'])
            ->assertSessionHasNoErrors();
    }

    public function test_notifikasi_capture_kartu_kredit_hanya_aktif_jika_fraud_accept(): void
    {
        $tagihan = $this->tagihanSiapBayar();

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'capture', ['fraud_status' => 'challenge']))->assertOk();
        $this->assertSame(StatusLangganan::Menunggu, $tagihan->fresh()->status);

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'capture', ['fraud_status' => 'accept', 'payment_type' => 'credit_card']))->assertOk();
        $this->assertSame(StatusLangganan::Aktif, $tagihan->fresh()->status);
    }

    public function test_notifikasi_dengan_signature_palsu_ditolak(): void
    {
        $tagihan = $this->tagihanSiapBayar();
        $payload = $this->notifikasi($tagihan, 'settlement');
        $payload['signature_key'] = hash('sha512', 'palsu');

        $this->postJson('/midtrans/notifikasi', $payload)->assertForbidden();
        $this->post('/midtrans/notifikasi', [])->assertForbidden();

        $this->assertSame(StatusLangganan::Menunggu, $tagihan->fresh()->status);
    }

    public function test_notifikasi_diverifikasi_dengan_signature_secret_key_bila_diisi(): void
    {
        $tagihan = $this->tagihanSiapBayar();
        $payload = $this->notifikasi($tagihan, 'settlement');
        config(['midtrans.signature_key' => 'Mid-signature-UJI']);

        // Tanda tangan memakai server key tidak lagi diterima.
        $this->postJson('/midtrans/notifikasi', $payload)->assertForbidden();

        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . 'Mid-signature-UJI');
        $this->postJson('/midtrans/notifikasi', $payload)->assertOk()->assertJson(['status' => 'aktif']);
    }

    public function test_notifikasi_dengan_nominal_berbeda_diabaikan(): void
    {
        $tagihan = $this->tagihanSiapBayar();

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'settlement', ['gross_amount' => '1000.00']))->assertOk();

        $this->assertSame(StatusLangganan::Menunggu, $tagihan->fresh()->status);
    }

    public function test_notifikasi_expire_membatalkan_tagihan(): void
    {
        $tagihan = $this->tagihanSiapBayar();

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'pending'))->assertOk();
        $this->assertSame('pending', $tagihan->fresh()->status_pembayaran);

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'expire'))->assertOk();
        $this->assertSame(StatusLangganan::Dibatalkan, $tagihan->fresh()->status);
        $this->assertSame('Gratis', $this->paketAktifStudio());
    }

    public function test_notifikasi_ganda_tidak_memperpanjang_masa_aktif_dua_kali(): void
    {
        $tagihan = $this->tagihanSiapBayar();
        $payload = $this->notifikasi($tagihan, 'settlement');

        $this->postJson('/midtrans/notifikasi', $payload)->assertOk();
        $berakhir = $tagihan->fresh()->berakhir_pada;

        $this->travel(2)->hours();
        $this->postJson('/midtrans/notifikasi', $payload)->assertOk();

        $this->assertEquals($berakhir, $tagihan->fresh()->berakhir_pada);
    }

    public function test_tagihan_yang_tergantikan_tetap_aktif_jika_ternyata_dibayar(): void
    {
        $lama = $this->tagihanSiapBayar();
        // Tenant memilih paket lain sebelum notifikasi tiba -> tagihan lama dibatalkan.
        $this->actingAs($this->admin)->post('/nada-studio/langganan/pilih', ['paket_id' => Paket::where('nama', 'Pro')->value('id')]);
        $this->assertSame(StatusLangganan::Dibatalkan, $lama->fresh()->status);

        $this->postJson('/midtrans/notifikasi', $this->notifikasi($lama, 'settlement'))->assertOk();

        $this->assertSame(StatusLangganan::Aktif, $lama->fresh()->status);
        $this->assertSame('Dasar', $this->paketAktifStudio());
    }

    public function test_cek_status_mengambil_status_dari_midtrans(): void
    {
        $tagihan = $this->tagihanSiapBayar();
        Http::fake([
            "api.sandbox.midtrans.com/v2/{$tagihan->midtrans_order_id}/status" => Http::response([
                'status_code' => '200',
                'order_id' => $tagihan->midtrans_order_id,
                'gross_amount' => '99000.00',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        $this->actingAs($this->admin)
            ->from('/nada-studio/langganan')
            ->post("/nada-studio/langganan/{$tagihan->id}/cek-status")
            ->assertRedirect('/nada-studio/langganan')
            ->assertSessionHas('success');

        $this->assertSame(StatusLangganan::Aktif, $tagihan->fresh()->status);
        $this->assertSame('qris', $tagihan->fresh()->metode_pembayaran);
        $this->assertSame('Dasar', $this->paketAktifStudio());
    }

    public function test_cek_status_belum_dibayar_tidak_mengubah_tagihan(): void
    {
        $tagihan = $this->tagihanSiapBayar();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."])]);

        $this->actingAs($this->admin)
            ->post("/nada-studio/langganan/{$tagihan->id}/cek-status")
            ->assertSessionHas('success');

        $this->assertSame(StatusLangganan::Menunggu, $tagihan->fresh()->status);
    }

    public function test_tagihan_organisasi_lain_dan_peran_non_admin_ditolak(): void
    {
        $tagihan = $this->tagihanBaru();
        $adminFt = User::where('email', 'admin@ftulm.ac.id')->firstOrFail();
        $petugasStudio = User::where('organisasi_id', $this->studio->id)->where('role', '!=', 'admin')->firstOrFail();

        $this->actingAs($adminFt)->postJson("/ft-ulm/langganan/{$tagihan->id}/bayar")->assertNotFound();
        $this->actingAs($petugasStudio)->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")->assertForbidden();
    }

    public function test_tagihan_yang_sudah_aktif_tidak_bisa_dibayar_lagi(): void
    {
        $tagihan = $this->tagihanSiapBayar();
        $this->postJson('/midtrans/notifikasi', $this->notifikasi($tagihan, 'settlement'));

        $this->actingAs($this->admin)
            ->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")
            ->assertStatus(422)
            ->assertJsonValidationErrors('tagihan');
        Http::assertSentCount(1);
    }

    public function test_konfirmasi_manual_super_admin_tetap_berjalan(): void
    {
        $tagihan = $this->tagihanBaru();
        $superAdmin = User::where('email', 'superadmin@fasilkita.id')->firstOrFail();

        $this->actingAs($superAdmin)->post("/super-admin/tagihan/{$tagihan->id}/konfirmasi")->assertSessionHasNoErrors();

        $this->assertSame(StatusLangganan::Aktif, $tagihan->fresh()->status);
        $this->assertSame('manual', $tagihan->fresh()->metode_pembayaran);
        $this->actingAs($superAdmin)->get('/super-admin/tagihan')->assertOk()->assertSee('Konfirmasi manual');
    }

    private function tagihanBaru(): Langganan
    {
        $this->actingAs($this->admin)
            ->post('/nada-studio/langganan/pilih', ['paket_id' => Paket::where('nama', 'Dasar')->value('id')])
            ->assertSessionHasNoErrors();

        return Langganan::where('organisasi_id', $this->studio->id)
            ->where('status', StatusLangganan::Menunggu->value)
            ->latest('id')
            ->firstOrFail();
    }

    private function tagihanSiapBayar(): Langganan
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-token-uji'], 201)]);
        $tagihan = $this->tagihanBaru();
        $this->actingAs($this->admin)->postJson("/nada-studio/langganan/{$tagihan->id}/bayar")->assertOk();

        return $tagihan->fresh();
    }

    private function notifikasi(Langganan $tagihan, string $status, array $ubah = []): array
    {
        $payload = array_merge([
            'order_id' => $tagihan->midtrans_order_id,
            'status_code' => $status === 'pending' ? '201' : '200',
            'gross_amount' => $tagihan->jumlah_tagihan . '.00',
            'transaction_status' => $status,
            'transaction_id' => 'trx-uji-1',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ], $ubah);
        $payload['signature_key'] = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . self::SERVER_KEY);

        return $payload;
    }

    private function paketAktifStudio(): string
    {
        return app(LanggananService::class)->paketAktif($this->studio)->nama;
    }
}
