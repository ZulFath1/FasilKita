<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $status = (string) $request->query('status', 'menunggu');
        $tanggal = (string) $request->query('tanggal', '');
        $cari = trim((string) $request->query('q', ''));

        $peminjamanList = Peminjaman::with(['peminjam', 'ruangan', 'detailAlat.alat'])
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($tanggal !== '', fn ($q) => $q->whereDate('waktu_mulai', $tanggal))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('kode_peminjaman', 'like', "%{$cari}%")
                        ->orWhere('keperluan', 'like', "%{$cari}%")
                        ->orWhereHas('peminjam', fn ($u) => $u->where('nama', 'like', "%{$cari}%"));
                });
            })
            ->orderBy('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('tenant.verifikasi.index', [
            'peminjamanList' => $peminjamanList,
            'statusFilter' => $status,
            'tanggalFilter' => $tanggal,
            'cari' => $cari,
        ]);
    }

    public function setujui(Request $request, Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_petugas' => ['nullable', 'string', 'max:500'],
        ]);

        $this->peminjamanService->setujui($peminjaman, $request->user(), $validated['catatan_petugas'] ?? null);

        return back()->with('success', "Pengajuan {$peminjaman->kode_peminjaman} telah disetujui.");
    }

    public function tolak(Request $request, Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_petugas' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'catatan_petugas.required' => 'Alasan penolakan wajib diisi.',
            'catatan_petugas.min' => 'Tuliskan alasan penolakan minimal 5 karakter.',
        ]);

        $this->peminjamanService->tolak($peminjaman, $request->user(), $validated['catatan_petugas']);

        return back()->with('success', "Pengajuan {$peminjaman->kode_peminjaman} telah ditolak.");
    }
}
