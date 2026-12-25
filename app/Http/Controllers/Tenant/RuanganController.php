<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\StatusRuangan;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\Ruangan;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $cari = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $ruanganList = Ruangan::query()
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('kode_ruangan', 'like', "%{$cari}%")
                        ->orWhere('nama_ruangan', 'like', "%{$cari}%")
                        ->orWhere('lokasi', 'like', "%{$cari}%");
                });
            })
            ->when(in_array($status, ['tersedia', 'perbaikan'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('kode_ruangan')
            ->paginate(10)
            ->withQueryString();

        return view('tenant.ruangan.index', [
            'ruanganList' => $ruanganList,
            'cari' => $cari,
            'statusFilter' => $status,
        ]);
    }

    public function create(Organisasi $organisasi): View
    {
        return view('tenant.ruangan.form', [
            'ruangan' => null,
            'statusOptions' => StatusRuangan::cases(),
        ]);
    }

    public function store(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $this->langgananService->cekBatas($organisasi, 'ruangan');

        $validated = $this->validateRuangan($request, $organisasi, null);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('organisasi/' . $organisasi->id . '/ruangan', 'public');
        }

        $validated['organisasi_id'] = $organisasi->id;
        // Kode milik data yang sudah dihapus boleh dipakai lagi: baris lama dipulihkan dan diisi data baru.
        $terhapus = Ruangan::onlyTrashed()
            ->where('organisasi_id', $organisasi->id)
            ->where('kode_ruangan', $validated['kode_ruangan'])
            ->first();

        if ($terhapus) {
            $terhapus->restore();
            $terhapus->update($validated);
        } else {
            Ruangan::create($validated);
        }

        return redirect()->route('tenant.ruangan.index', $organisasi)
            ->with('success', 'Ruangan baru berhasil ditambahkan.');
    }

    public function show(Organisasi $organisasi, Ruangan $ruangan): View
    {
        $ruangan->loadCount('peminjaman');

        return view('tenant.ruangan.show', [
            'ruangan' => $ruangan,
        ]);
    }

    public function edit(Organisasi $organisasi, Ruangan $ruangan): View
    {
        return view('tenant.ruangan.form', [
            'ruangan' => $ruangan,
            'statusOptions' => StatusRuangan::cases(),
        ]);
    }

    public function update(Request $request, Organisasi $organisasi, Ruangan $ruangan): RedirectResponse
    {
        $validated = $this->validateRuangan($request, $organisasi, $ruangan);

        if ($request->hasFile('foto')) {
            if ($ruangan->foto) {
                Storage::disk('public')->delete($ruangan->foto);
            }
            $validated['foto'] = $request->file('foto')->store('organisasi/' . $organisasi->id . '/ruangan', 'public');
        }

        $ruangan->update($validated);

        return redirect()->route('tenant.ruangan.index', $organisasi)
            ->with('success', "Data ruangan {$ruangan->nama_ruangan} berhasil diperbarui.");
    }

    public function destroy(Organisasi $organisasi, Ruangan $ruangan): RedirectResponse
    {
        if ($ruangan->hasActivePeminjaman()) {
            return back()->withErrors([
                'ruangan' => "Ruangan {$ruangan->nama_ruangan} tidak dapat dihapus karena masih memiliki peminjaman aktif (menunggu/disetujui).",
            ]);
        }

        $nama = $ruangan->nama_ruangan;
        $ruangan->delete();

        return redirect()->route('tenant.ruangan.index', $organisasi)
            ->with('success', "Ruangan {$nama} berhasil dihapus.");
    }

    private function validateRuangan(Request $request, Organisasi $organisasi, ?Ruangan $ruangan): array
    {
        return $request->validate([
            'kode_ruangan' => [
                'required',
                'string',
                'max:30',
                Rule::unique('ruangan', 'kode_ruangan')
                    ->where('organisasi_id', $organisasi->id)
                    ->where(fn ($q) => $ruangan ? $q : $q->whereNull('deleted_at'))
                    ->ignore($ruangan?->id),
            ],
            'nama_ruangan' => ['required', 'string', 'max:120'],
            'lokasi' => ['required', 'string', 'max:120'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'fasilitas' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(array_column(StatusRuangan::cases(), 'value'))],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
