<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Services\LanggananService;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
        private readonly LanggananService $langgananService,
    ) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $dari = $request->query('dari', now()->startOfMonth()->format('Y-m-d'));
        $sampai = $request->query('sampai', now()->endOfMonth()->format('Y-m-d'));
        $status = (string) $request->query('status', 'semua');

        $items = $this->laporanService->queryLaporan($organisasi, $dari, $sampai, $status);
        $ringkasan = $this->laporanService->ringkasan($items);
        $paket = $this->langgananService->paketAktif($organisasi);

        return view('tenant.laporan.index', [
            'items' => $items,
            'ringkasan' => $ringkasan,
            'paket' => $paket,
            'filters' => compact('dari', 'sampai', 'status'),
        ]);
    }

    public function exportCsv(Request $request, Organisasi $organisasi): Response
    {
        $paket = $this->langgananService->paketAktif($organisasi);
        if (! $paket->bolehEksporCsv()) {
            abort(403, 'Ekspor CSV hanya tersedia pada paket Dasar dan Pro.');
        }

        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $status = (string) $request->query('status', 'semua');

        $items = $this->laporanService->queryLaporan($organisasi, $dari, $sampai, $status);

        return $this->laporanService->exportCsv($organisasi, $items, $dari, $sampai);
    }

    public function exportPdf(Request $request, Organisasi $organisasi): Response
    {
        $paket = $this->langgananService->paketAktif($organisasi);
        if (! $paket->bolehEksporPdf()) {
            abort(403, 'Ekspor PDF hanya tersedia pada paket Pro.');
        }

        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $status = (string) $request->query('status', 'semua');

        $items = $this->laporanService->queryLaporan($organisasi, $dari, $sampai, $status);

        return $this->laporanService->exportPdf($organisasi, $items, $dari, $sampai);
    }
}
