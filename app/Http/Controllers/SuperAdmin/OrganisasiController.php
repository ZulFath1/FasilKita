<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\StatusLangganan;
use App\Enums\StatusOrganisasi;
use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganisasiController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $paketFilter = (string) $request->query('paket', '');

        $organisasiList = Organisasi::with(['langgananAktif.paket'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('slug', 'like', "%{$cari}%")
                        ->orWhere('jenis', 'like', "%{$cari}%");
                });
            })
            ->when(in_array($status, ['aktif', 'ditangguhkan'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Organisasi $org) {
                $org->paket_aktif_resolved = $this->langgananService->paketAktif($org);
                return $org;
            });

        if ($paketFilter !== '') {
            $organisasiList = $organisasiList->filter(
                fn (Organisasi $org) => $org->paket_aktif_resolved->nama === $paketFilter
            )->values();
        }

        $tagihanMenunggu = Langganan::with(['organisasi', 'paket'])
            ->where('status', StatusLangganan::Menunggu->value)
            ->orderBy('created_at')
            ->get();

        $paketList = Paket::orderBy('harga_bulanan')->get();

        $stats = [
            'total_organisasi' => Organisasi::count(),
            'organisasi_aktif' => Organisasi::where('status', StatusOrganisasi::Aktif->value)->count(),
            'ditangguhkan' => Organisasi::where('status', StatusOrganisasi::Ditangguhkan->value)->count(),
            'tagihan_menunggu' => $tagihanMenunggu->count(),
        ];

        return view('super-admin.organisasi.index', [
            'organisasiList' => $organisasiList,
            'tagihanMenunggu' => $tagihanMenunggu,
            'paketList' => $paketList,
            'stats' => $stats,
            'filters' => compact('cari', 'status', 'paketFilter'),
        ]);
    }

    public function toggleStatus(Organisasi $organisasi): RedirectResponse
    {
        $baru = $organisasi->isAktif()
            ? StatusOrganisasi::Ditangguhkan
            : StatusOrganisasi::Aktif;

        $organisasi->update(['status' => $baru]);

        $pesan = $baru === StatusOrganisasi::Ditangguhkan
            ? "Organisasi {$organisasi->nama} ditangguhkan. Penggunanya tidak dapat login sampai diaktifkan kembali."
            : "Organisasi {$organisasi->nama} kembali diaktifkan.";

        return back()->with('success', $pesan);
    }
}
