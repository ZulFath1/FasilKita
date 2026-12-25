<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\StatusRuangan;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PeminjamanController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $status = (string) $request->query('status', '');
        $cari = trim((string) $request->query('q', ''));

        $peminjamanList = Peminjaman::with(['ruangan', 'detailAlat.alat', 'pengembalian'])
            ->where('user_id', $request->user()->id)
            ->when($status !== '' && $status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('kode_peminjaman', 'like', "%{$cari}%")
                        ->orWhere('keperluan', 'like', "%{$cari}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('tenant.peminjaman.index', [
            'peminjamanList' => $peminjamanList,
            'statusFilter' => $status,
            'cari' => $cari,
        ]);
    }

    public function create(Request $request, Organisasi $organisasi): View
    {
        $ruanganList = Ruangan::where('status', StatusRuangan::Tersedia->value)
            ->orderBy('kode_ruangan')
            ->get();

        $alatList = Alat::where('jumlah_total', '>', 0)
            ->orderBy('kode_alat')
            ->get();

        return view('tenant.peminjaman.form', [
            'peminjaman' => null,
            'ruanganList' => $ruanganList,
            'alatList' => $alatList,
            'preselectRuanganId' => $request->query('ruangan_id'),
            'preselectTanggal' => $request->query('tanggal'),
        ]);
    }

    public function store(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $validated = $this->validatePeminjaman($request, $organisasi, false);

        $peminjaman = $this->peminjamanService->buatPengajuan(
            $organisasi,
            $request->user(),
            $validated,
            $request->file('dokumen'),
        );

        $pesan = $peminjaman->status->value === 'disetujui'
            ? "Pengajuan {$peminjaman->kode_peminjaman} berhasil dikirim dan langsung disetujui otomatis."
            : "Pengajuan {$peminjaman->kode_peminjaman} berhasil dikirim dan menunggu verifikasi petugas.";

        return redirect()->route('tenant.peminjaman.show', [$organisasi, $peminjaman])
            ->with('success', $pesan);
    }

    public function show(Organisasi $organisasi, Peminjaman $peminjaman): View
    {
        Gate::authorize('view', $peminjaman);
        $peminjaman->load(['peminjam', 'ruangan', 'detailAlat.alat', 'verifikator', 'pengembalian.pencatat']);

        return view('tenant.peminjaman.show', [
            'peminjaman' => $peminjaman,
        ]);
    }

    public function edit(Organisasi $organisasi, Peminjaman $peminjaman): View
    {
        Gate::authorize('update', $peminjaman);
        $peminjaman->load('detailAlat');

        $ruanganList = Ruangan::where('status', StatusRuangan::Tersedia->value)
            ->orderBy('kode_ruangan')
            ->get();

        $alatList = Alat::where('jumlah_total', '>', 0)
            ->orderBy('kode_alat')
            ->get();

        return view('tenant.peminjaman.form', [
            'peminjaman' => $peminjaman,
            'ruanganList' => $ruanganList,
            'alatList' => $alatList,
            'preselectRuanganId' => null,
            'preselectTanggal' => null,
        ]);
    }

    public function update(Request $request, Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        Gate::authorize('update', $peminjaman);
        $validated = $this->validatePeminjaman($request, $organisasi, true, $peminjaman);

        $this->peminjamanService->ubahPengajuan(
            $peminjaman,
            $validated,
            $request->file('dokumen'),
        );

        return redirect()->route('tenant.peminjaman.show', [$organisasi, $peminjaman])
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} berhasil diperbarui.");
    }

    public function cancel(Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        Gate::authorize('cancel', $peminjaman);
        $this->peminjamanService->batalkan($peminjaman);

        return redirect()->route('tenant.peminjaman.index', $organisasi)
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} telah dibatalkan.");
    }

    public function reportReturn(Request $request, Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        Gate::authorize('reportReturn', $peminjaman);

        $validated = $request->validate([
            'catatan_peminjam_kembali' => ['nullable', 'string', 'max:300'],
        ]);

        $this->peminjamanService->laporkanPengembalian(
            $peminjaman,
            $request->user(),
            $validated['catatan_peminjam_kembali'] ?? null,
        );

        return redirect()->route('tenant.peminjaman.show', [$organisasi, $peminjaman])
            ->with('success', "Laporan pengembalian {$peminjaman->kode_peminjaman} telah dikirim ke petugas untuk verifikasi.");
    }

    public function destroy(Organisasi $organisasi, Peminjaman $peminjaman): RedirectResponse
    {
        Gate::authorize('delete', $peminjaman);
        $kode = $peminjaman->kode_peminjaman;
        $peminjaman->delete();

        return back()->with('success', "Pengajuan {$kode} dihapus dari daftar (soft delete).");
    }

    public function dokumen(Organisasi $organisasi, Peminjaman $peminjaman): StreamedResponse
    {
        Gate::authorize('view', $peminjaman);

        if (! $peminjaman->dokumen || ! Storage::disk('local')->exists($peminjaman->dokumen)) {
            abort(404, 'Dokumen pendukung tidak ditemukan.');
        }

        return Storage::disk('local')->response(
            $peminjaman->dokumen,
            $peminjaman->kode_peminjaman . '-dokumen.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    private function validatePeminjaman(
        Request $request,
        Organisasi $organisasi,
        bool $isEdit,
        ?Peminjaman $existing = null,
    ): array {
        $jenis = (string) $request->input('jenis', 'ruangan');

        $dokumenRule = ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'];
        if ($organisasi->wajib_dokumen && (! $isEdit || empty($existing?->dokumen))) {
            $dokumenRule[0] = 'required';
        }

        $rules = [
            'jenis' => ['required', Rule::in(['ruangan', 'alat', 'keduanya'])],
            'ruangan_id' => [
                in_array($jenis, ['ruangan', 'keduanya'], true) ? 'required' : 'nullable',
                'integer',
                Rule::exists('ruangan', 'id')
                    ->where('organisasi_id', $organisasi->id)
                    ->whereNull('deleted_at'),
            ],
            'waktu_mulai' => array_merge(['required', 'date'], $isEdit ? [] : ['after_or_equal:' . now()->subMinutes(5)->format('Y-m-d H:i:s')]),
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
            'keperluan' => ['required', 'string', 'min:5', 'max:1000'],
            'dokumen' => $dokumenRule,
            'alat' => [in_array($jenis, ['alat', 'keduanya'], true) ? 'required' : 'nullable', 'array'],
            'alat.*.alat_id' => [
                'nullable',
                'integer',
                Rule::exists('alat', 'id')
                    ->where('organisasi_id', $organisasi->id)
                    ->whereNull('deleted_at'),
            ],
            'alat.*.jumlah' => ['nullable', 'integer', 'min:1'],
        ];

        $validated = $request->validate($rules, [
            'ruangan_id.exists' => 'Ruangan tidak valid atau bukan milik organisasi ini.',
            'alat.*.alat_id.exists' => 'Alat tidak valid atau bukan milik organisasi ini.',
            'waktu_selesai.after' => 'Waktu selesai harus lebih akhir daripada waktu mulai.',
            'dokumen.required' => 'Organisasi ini mewajibkan unggahan dokumen pendukung berformat PDF.',
            'dokumen.mimetypes' => 'Dokumen pendukung harus berformat PDF.',
            'dokumen.max' => 'Ukuran dokumen PDF maksimal 2 MB.',
        ]);

        if ($jenis === 'alat') {
            $validated['ruangan_id'] = null;
        }
        if ($jenis === 'ruangan') {
            $validated['alat'] = [];
        }

        return $validated;
    }
}
