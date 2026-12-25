<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\KondisiBarang;
use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengembalianController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $aktifList = Peminjaman::with(['peminjam', 'ruangan', 'detailAlat.alat'])
            ->where('status', StatusPeminjaman::Disetujui->value)
            ->orderByRaw('CASE WHEN dilaporkan_kembali_pada IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('waktu_selesai')
            ->get();

        $riwayatList = Peminjaman::with(['peminjam', 'ruangan', 'detailAlat.alat', 'pengembalian.pencatat'])
            ->where('status', StatusPeminjaman::Selesai->value)
            ->orderByDesc('updated_at')
            ->paginate(10);

        return view('tenant.pengembalian.index', [
            'aktifList' => $aktifList,
            'riwayatList' => $riwayatList,
            'kondisiOptions' => KondisiBarang::cases(),
        ]);
    }

    public function store(Request $request, Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        $validated = $request->validate([
            'waktu_kembali' => ['required', 'date', 'after_or_equal:' . $peminjaman->waktu_mulai->format('Y-m-d H:i:s')],
            'kondisi_kembali' => ['required', Rule::in(array_column(KondisiBarang::cases(), 'value'))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->peminjamanService->catatPengembalian($peminjaman, $request->user(), $validated);

        return back()->with('success', "Pengembalian {$peminjaman->kode_peminjaman} berhasil dicatat dan status diubah menjadi selesai.");
    }

    public function update(Request $request, Organisasi $organisasi, Pengembalian $pengembalian): RedirectResponse
    {
        if ((int) $pengembalian->peminjaman->organisasi_id !== (int) $organisasi->id) {
            abort(404);
        }

        $validated = $request->validate([
            'kondisi_kembali' => ['required', Rule::in(array_column(KondisiBarang::cases(), 'value'))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $pengembalian->update($validated);

        return back()->with('success', 'Catatan kondisi pengembalian berhasil diperbarui.');
    }

    public function destroy(Organisasi $organisasi, Pengembalian $pengembalian): RedirectResponse
    {
        if ((int) $pengembalian->peminjaman->organisasi_id !== (int) $organisasi->id) {
            abort(404);
        }

        $peminjaman = $pengembalian->peminjaman;
        $pengembalian->delete();
        $peminjaman->update(['status' => StatusPeminjaman::Disetujui]);

        return back()->with('success', 'Catatan pengembalian dihapus dan status peminjaman dikembalikan ke disetujui.');
    }
}
