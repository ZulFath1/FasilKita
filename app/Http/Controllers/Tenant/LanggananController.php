<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LanggananController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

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

        return back()->with(
            'success',
            "Tagihan simulasi {$tagihan->nomor_tagihan} ({$paket->nama} — {$tagihan->formatJumlah()}) berhasil dibuat. Menunggu konfirmasi dari Super Admin FasilKita."
        );
    }
}
