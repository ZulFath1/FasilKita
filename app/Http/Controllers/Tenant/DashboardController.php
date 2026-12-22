<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\StatusPeminjaman;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, Organisasi $organisasi): View
    {
        $user = $request->user();

        if ($user->isPeminjam()) {
            $base = Peminjaman::where('user_id', $user->id);

            $ringkasan = [
                'menunggu' => (clone $base)->where('status', StatusPeminjaman::Menunggu->value)->count(),
                'disetujui' => (clone $base)->where('status', StatusPeminjaman::Disetujui->value)->count(),
                'ditolak' => (clone $base)->where('status', StatusPeminjaman::Ditolak->value)->count(),
                'selesai' => (clone $base)->where('status', StatusPeminjaman::Selesai->value)->count(),
            ];

            $pengajuanTerbaru = Peminjaman::with(['ruangan', 'detailAlat.alat'])
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();

            return view('tenant.dasbor.index', [
                'ringkasan' => $ringkasan,
                'pengajuanTerbaru' => $pengajuanTerbaru,
                'antrianVerifikasi' => collect(),
                'asetStats' => null,
            ]);
        }

        $ringkasan = [
            'menunggu' => Peminjaman::where('status', StatusPeminjaman::Menunggu->value)->count(),
            'disetujui' => Peminjaman::where('status', StatusPeminjaman::Disetujui->value)->count(),
            'terlambat' => Peminjaman::where('status', StatusPeminjaman::Disetujui->value)
                ->where('waktu_selesai', '<', now())
                ->count(),
            'selesai' => Peminjaman::where('status', StatusPeminjaman::Selesai->value)->count(),
        ];

        $antrianVerifikasi = Peminjaman::with(['peminjam', 'ruangan', 'detailAlat.alat'])
            ->where('status', StatusPeminjaman::Menunggu->value)
            ->orderBy('created_at')
            ->limit(6)
            ->get();

        $asetStats = $user->isAdmin() ? [
            'ruangan' => Ruangan::count(),
            'alat' => Alat::count(),
            'anggota' => User::forOrganisasi($organisasi->id)->where('is_active', true)->count(),
        ] : null;

        return view('tenant.dasbor.index', [
            'ringkasan' => $ringkasan,
            'pengajuanTerbaru' => collect(),
            'antrianVerifikasi' => $antrianVerifikasi,
            'asetStats' => $asetStats,
        ]);
    }

    public function bacaNotifikasi(Request $request, Organisasi $organisasi): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
