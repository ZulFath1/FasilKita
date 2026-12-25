<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\KondisiBarang;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Organisasi;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlatController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $alatList = Alat::query()
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('kode_alat', 'like', "%{$cari}%")
                        ->orWhere('nama_alat', 'like', "%{$cari}%")
                        ->orWhere('lokasi_simpan', 'like', "%{$cari}%");
                });
            })
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('kode_alat')
            ->paginate(10)
            ->withQueryString();

        $kategoriOptions = Alat::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('tenant.alat.index', [
            'alatList' => $alatList,
            'kategoriOptions' => $kategoriOptions,
            'cari' => $cari,
            'kategoriFilter' => $kategori,
        ]);
    }

    public function create(Organisasi $organisasi): View
    {
        return view('tenant.alat.form', [
            'alat' => null,
            'kondisiOptions' => KondisiBarang::cases(),
        ]);
    }

    public function store(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $this->langgananService->cekBatas($organisasi, 'alat');

        $validated = $this->validateAlat($request, $organisasi, null);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('organisasi/' . $organisasi->id . '/alat', 'public');
        }

        $validated['organisasi_id'] = $organisasi->id;
        // Kode milik data yang sudah dihapus boleh dipakai lagi: baris lama dipulihkan dan diisi data baru.
        $terhapus = Alat::onlyTrashed()
            ->where('organisasi_id', $organisasi->id)
            ->where('kode_alat', $validated['kode_alat'])
            ->first();

        if ($terhapus) {
            $terhapus->restore();
            $terhapus->update($validated);
        } else {
            Alat::create($validated);
        }

        return redirect()->route('tenant.alat.index', $organisasi)
            ->with('success', 'Data alat baru berhasil ditambahkan.');
    }

    public function edit(Organisasi $organisasi, Alat $alat): View
    {
        return view('tenant.alat.form', [
            'alat' => $alat,
            'kondisiOptions' => KondisiBarang::cases(),
        ]);
    }

    public function update(Request $request, Organisasi $organisasi, Alat $alat): RedirectResponse
    {
        $validated = $this->validateAlat($request, $organisasi, $alat);

        if ($request->hasFile('foto')) {
            if ($alat->foto) {
                Storage::disk('public')->delete($alat->foto);
            }
            $validated['foto'] = $request->file('foto')->store('organisasi/' . $organisasi->id . '/alat', 'public');
        }

        $alat->update($validated);

        return redirect()->route('tenant.alat.index', $organisasi)
            ->with('success', "Data alat {$alat->nama_alat} berhasil diperbarui.");
    }

    public function destroy(Organisasi $organisasi, Alat $alat): RedirectResponse
    {
        if ($alat->hasActivePeminjaman()) {
            return back()->withErrors([
                'alat' => "Alat {$alat->nama_alat} tidak dapat dihapus karena masih memiliki peminjaman aktif.",
            ]);
        }

        $nama = $alat->nama_alat;
        $alat->delete();

        return redirect()->route('tenant.alat.index', $organisasi)
            ->with('success', "Alat {$nama} berhasil dihapus.");
    }

    private function validateAlat(Request $request, Organisasi $organisasi, ?Alat $alat): array
    {
        return $request->validate([
            'kode_alat' => [
                'required',
                'string',
                'max:30',
                Rule::unique('alat', 'kode_alat')
                    ->where('organisasi_id', $organisasi->id)
                    ->where(fn ($q) => $alat ? $q : $q->whereNull('deleted_at'))
                    ->ignore($alat?->id),
            ],
            'nama_alat' => ['required', 'string', 'max:120'],
            'kategori' => ['required', 'string', 'max:80'],
            'jumlah_total' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', Rule::in(array_column(KondisiBarang::cases(), 'value'))],
            'lokasi_simpan' => ['required', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
