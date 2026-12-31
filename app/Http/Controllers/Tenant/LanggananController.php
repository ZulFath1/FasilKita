<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Enums\StatusLangganan;
use App\Services\LanggananService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LanggananController extends Controller
{
    public function __construct(
        private readonly LanggananService $langgananService,
        private readonly MidtransService $midtransService,
    ) {}

    public function index(Organisasi $organisasi): View
    {
        $paketList = Paket::orderBy('harga_bulanan')->get();
        $riwayatTagihan = Langganan::with('paket')
            ->where('organisasi_id', $organisasi->id)
            ->orderByDesc('created_at')
            ->get();

        return view('tenant.langganan.index', [
            'paketList' => $paketList,
            'riwayatTagihan' => $riwayatTagihan,
            'gatewayAktif' => $this->midtransService->aktif(),
        ]);
    }

    public function pilihPaket(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $validated = $request->validate([
            'paket_id' => ['required', 'exists:paket,id'],
        ]);

        $paket = Paket::findOrFail($validated['paket_id']);

        if ($paket->harga_bulanan === 0) {
            return back()->with('success', 'Paket Gratis aktif otomatis ketika tidak ada langganan berbayar yang aktif.');
        }

        $tagihan = $this->langgananService->buatTagihan($organisasi, $paket);

        $lanjutan = $this->midtransService->aktif()
            ? 'Klik Bayar Sekarang pada riwayat tagihan untuk membayar lewat Midtrans.'
            : 'Menunggu konfirmasi dari Super Admin FasilKita.';

        return back()->with(
            'success',
            "Tagihan {$tagihan->nomor_tagihan} ({$paket->nama} — {$tagihan->formatJumlah()}) berhasil dibuat. {$lanjutan}"
        );
    }

    public function bayar(Organisasi $organisasi, Langganan $langganan): JsonResponse
    {
        $this->pastikanMilikOrganisasi($organisasi, $langganan);

        return response()->json([
            'snap_token' => $this->midtransService->buatSnapToken($langganan),
        ]);
    }

    public function cekStatus(Organisasi $organisasi, Langganan $langganan): RedirectResponse
    {
        $this->pastikanMilikOrganisasi($organisasi, $langganan);

        $langganan = $this->midtransService->cekStatus($langganan);

        if ($langganan->status === StatusLangganan::Aktif) {
            return back()->with('success', "Pembayaran {$langganan->nomor_tagihan} berhasil. Paket {$langganan->paket->nama} aktif hingga {$langganan->berakhir_pada->format('d/m/Y H:i')} WITA.");
        }

        if ($langganan->status === StatusLangganan::Dibatalkan) {
            return back()->withErrors(['tagihan' => "Pembayaran {$langganan->nomor_tagihan} gagal atau kedaluwarsa. Silakan pilih paket lagi untuk membuat tagihan baru."]);
        }

        return back()->with('success', "Pembayaran {$langganan->nomor_tagihan} belum selesai. Selesaikan pembayaran di Midtrans lalu cek lagi.");
    }

    private function pastikanMilikOrganisasi(Organisasi $organisasi, Langganan $langganan): void
    {
        if ((int) $langganan->organisasi_id !== (int) $organisasi->id) {
            abort(404);
        }
    }
}
