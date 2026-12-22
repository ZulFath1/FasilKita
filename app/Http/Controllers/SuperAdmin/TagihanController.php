<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\StatusLangganan;
use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagihanController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');

        $tagihanList = Langganan::with(['organisasi', 'paket'])
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('super-admin.tagihan.index', [
            'tagihanList' => $tagihanList,
            'statusFilter' => $status,
        ]);
    }

    public function konfirmasi(Langganan $langganan): RedirectResponse
    {
        if ($langganan->status !== StatusLangganan::Menunggu) {
            return back()->withErrors(['tagihan' => 'Hanya tagihan berstatus menunggu yang dapat dikonfirmasi.']);
        }

        $aktif = $this->langgananService->konfirmasiTagihan($langganan);

        return back()->with(
            'success',
            "Tagihan {$aktif->nomor_tagihan} dikonfirmasi. Paket {$aktif->paket->nama} untuk {$aktif->organisasi->nama} aktif hingga {$aktif->berakhir_pada->format('d/m/Y H:i')} WITA."
        );
    }

    public function jalankanCekMasaAktif(): RedirectResponse
    {
        $jumlah = $this->langgananService->cekMasaAktifSemua();

        return back()->with('success', "Pemeriksaan masa aktif selesai. {$jumlah} langganan kedaluwarsa ditandai berakhir.");
    }
}
