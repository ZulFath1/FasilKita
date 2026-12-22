<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function ruangan(Request $request, Organisasi $organisasi): View
    {
        $tanggalStr = (string) $request->query('tanggal', now()->format('Y-m-d'));
        $tanggal = Carbon::parse($tanggalStr);
        $lokasi = trim((string) $request->query('lokasi', ''));

        $ruanganList = Ruangan::query()
            ->when($lokasi !== '', fn ($q) => $q->where('lokasi', $lokasi))
            ->orderBy('kode_ruangan')
            ->get();

        $lokasiOptions = Ruangan::select('lokasi')->distinct()->orderBy('lokasi')->pluck('lokasi');

        $awalHari = $tanggal->copy()->startOfDay();
        $akhirHari = $tanggal->copy()->endOfDay();

        $jadwalPerRuangan = Peminjaman::with('peminjam:id,nama')
            ->whereNotNull('ruangan_id')
            ->whereIn('status', [StatusPeminjaman::Menunggu->value, StatusPeminjaman::Disetujui->value])
            ->where('waktu_mulai', '<=', $akhirHari)
            ->where('waktu_selesai', '>=', $awalHari)
            ->orderBy('waktu_mulai')
            ->get()
            ->groupBy('ruangan_id');

        return view('tenant.jadwal.ruangan', [
            'tanggal' => $tanggal,
            'ruanganList' => $ruanganList,
            'lokasiOptions' => $lokasiOptions,
            'lokasiFilter' => $lokasi,
            'jadwalPerRuangan' => $jadwalPerRuangan,
        ]);
    }

    public function alat(Request $request, Organisasi $organisasi): View
    {
        $kategori = trim((string) $request->query('kategori', ''));
        $cari = trim((string) $request->query('q', ''));
        $mulai = $request->query('mulai') ? Carbon::parse((string) $request->query('mulai')) : now();
        $selesai = $request->query('selesai') ? Carbon::parse((string) $request->query('selesai')) : now()->addHours(2);

        if ($selesai->lessThanOrEqualTo($mulai)) {
            $selesai = $mulai->copy()->addHours(2);
        }

        $alatList = Alat::query()
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama_alat', 'like', "%{$cari}%")
                        ->orWhere('kode_alat', 'like', "%{$cari}%");
                });
            })
            ->orderBy('kode_alat')
            ->get()
            ->map(function (Alat $alat) use ($organisasi, $mulai, $selesai) {
                $alat->stok_info = $this->availability->sisaStokAlat($organisasi->id, $alat, $mulai, $selesai);
                return $alat;
            });

        $kategoriOptions = Alat::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('tenant.jadwal.alat', [
            'alatList' => $alatList,
            'kategoriOptions' => $kategoriOptions,
            'kategoriFilter' => $kategori,
            'cari' => $cari,
            'mulai' => $mulai,
            'selesai' => $selesai,
        ]);
    }
}
