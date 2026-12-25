<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\User;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnggotaController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function index(Request $request, Organisasi $organisasi): View
    {
        $cari = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $anggotaList = User::forOrganisasi($organisasi->id)
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%")
                        ->orWhere('nomor_identitas', 'like', "%{$cari}%");
                });
            })
            ->when(in_array($role, ['admin', 'petugas', 'peminjam'], true), fn ($q) => $q->where('role', $role))
            ->orderByDesc('is_active')
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('tenant.anggota.index', [
            'anggotaList' => $anggotaList,
            'cari' => $cari,
            'roleFilter' => $role,
        ]);
    }

    public function create(Organisasi $organisasi): View
    {
        return view('tenant.anggota.form', [
            'anggota' => null,
            'roleOptions' => [UserRole::Peminjam, UserRole::Petugas, UserRole::Admin],
        ]);
    }

    public function store(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $this->langgananService->cekBatas($organisasi, 'pengguna');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'nomor_identitas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'nomor_identitas')->where('organisasi_id', $organisasi->id),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->where('organisasi_id', $organisasi->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(['admin', 'petugas', 'peminjam'])],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'organisasi_id' => $organisasi->id,
            'nama' => $validated['nama'],
            'nomor_identitas' => $validated['nomor_identitas'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return redirect()->route('tenant.anggota.index', $organisasi)
            ->with('success', 'Akun anggota baru berhasil ditambahkan.');
    }

    public function edit(Organisasi $organisasi, User $anggota): View
    {
        if ((int) $anggota->organisasi_id !== (int) $organisasi->id) {
            abort(404);
        }

        return view('tenant.anggota.form', [
            'anggota' => $anggota,
            'roleOptions' => [UserRole::Peminjam, UserRole::Petugas, UserRole::Admin],
        ]);
    }

    public function update(Request $request, Organisasi $organisasi, User $anggota): RedirectResponse
    {
        if ((int) $anggota->organisasi_id !== (int) $organisasi->id) {
            abort(404);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'nomor_identitas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'nomor_identitas')
                    ->where('organisasi_id', $organisasi->id)
                    ->ignore($anggota->id),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->where('organisasi_id', $organisasi->id)
                    ->ignore($anggota->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(['admin', 'petugas', 'peminjam'])],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ((int) $anggota->id === (int) $request->user()->id && $validated['role'] !== 'admin') {
            return back()->withInput()->withErrors(['role' => 'Anda tidak dapat mengubah peran akun Anda sendiri.']);
        }

        $payload = [
            'nama' => $validated['nama'],
            'nomor_identitas' => $validated['nomor_identitas'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $anggota->update($payload);

        return redirect()->route('tenant.anggota.index', $organisasi)
            ->with('success', "Data anggota {$anggota->nama} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, Organisasi $organisasi, User $anggota): RedirectResponse
    {
        if ((int) $anggota->organisasi_id !== (int) $organisasi->id) {
            abort(404);
        }

        if ((int) $anggota->id === (int) $request->user()->id) {
            return back()->withErrors(['anggota' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if (! $anggota->is_active) {
            $this->langgananService->cekBatas($organisasi, 'pengguna');
        }

        $anggota->update(['is_active' => ! $anggota->is_active]);

        $pesan = $anggota->is_active
            ? "Akun {$anggota->nama} kembali diaktifkan."
            : "Akun {$anggota->nama} dinonaktifkan. Riwayat peminjamannya tetap tersimpan.";

        return back()->with('success', $pesan);
    }
}
