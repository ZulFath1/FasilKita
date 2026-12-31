<?php

namespace App\Http\Controllers\Public;

use App\Enums\ModePersetujuan;
use App\Enums\StatusOrganisasi;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Models\User;
use App\Services\LanggananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DaftarOrganisasiController extends Controller
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function create(Request $request): View
    {
        $paketList = Paket::orderBy('harga_bulanan')->get();
        $selectedPaket = $request->query('paket', 'Gratis');

        return view('public.daftar', [
            'paketList' => $paketList,
            'jenisOptions' => Organisasi::JENIS_OPTIONS,
            'selectedPaket' => $selectedPaket,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'slug' => Str::slug((string) $request->input('slug')),
        ]);

        $validated = $request->validate([
            'nama_organisasi' => ['required', 'string', 'min:3', 'max:120'],
            'jenis' => ['required', 'string', 'max:60'],
            'slug' => [
                'required',
                'string',
                'min:3',
                'max:80',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(Organisasi::RESERVED_SLUGS),
                Rule::unique('organisasi', 'slug'),
            ],
            'nama_admin' => ['required', 'string', 'min:3', 'max:120'],
            'email_admin' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'paket_id' => ['required', 'exists:paket,id'],
        ], [
            'slug.not_in' => 'Alamat halaman tersebut merupakan alamat khusus sistem. Pilih alamat lain.',
            'slug.unique' => 'Alamat halaman sudah dipakai organisasi lain. Silakan pilih alamat lain.',
            'slug.regex' => 'Alamat halaman hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
        ]);

        $paket = Paket::findOrFail($validated['paket_id']);

        [$organisasi, $admin, $tagihan] = DB::transaction(function () use ($validated, $paket): array {
            $labelIdentitas = match ($validated['jenis']) {
                'Kampus dan Sekolah' => 'NIM / NIS',
                'Perusahaan dan Kantor' => 'Nomor Karyawan',
                'Instansi Pemerintah' => 'NIP / Nomor Pegawai',
                default => 'Nomor Anggota',
            };

            $organisasi = Organisasi::create([
                'nama' => $validated['nama_organisasi'],
                'slug' => $validated['slug'],
                'jenis' => $validated['jenis'],
                'kode_gabung' => Organisasi::generateKodeGabung($validated['nama_organisasi']),
                'label_identitas' => $labelIdentitas,
                'wajib_dokumen' => in_array($validated['jenis'], ['Kampus dan Sekolah', 'Instansi Pemerintah'], true),
                'mode_persetujuan' => ModePersetujuan::Manual,
                'status' => StatusOrganisasi::Aktif,
            ]);

            $admin = User::create([
                'organisasi_id' => $organisasi->id,
                'nama' => $validated['nama_admin'],
                'nomor_identitas' => 'ADM-001',
                'email' => $validated['email_admin'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]);

            $tagihan = $this->langgananService->buatTagihan($organisasi, $paket);

            return [$organisasi, $admin, $tagihan];
        });

        Auth::login($admin);
        $request->session()->regenerate();

        $pesan = $tagihan
            ? "Organisasi {$organisasi->nama} berhasil dibuat! Tagihan {$tagihan->nomor_tagihan} untuk paket {$paket->nama} menunggu pembayaran (menu Paket Langganan). Sementara itu Anda sudah dapat memakai batas paket Gratis."
            : "Organisasi {$organisasi->nama} berhasil dibuat dengan paket Gratis. Bagikan kode gabung {$organisasi->kode_gabung} kepada anggota Anda.";

        return redirect()->route('tenant.dasbor', $organisasi)->with('success', $pesan);
    }
}
