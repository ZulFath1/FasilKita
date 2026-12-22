<?php

namespace App\Services;

use App\Enums\StatusPeminjaman;
use App\Models\Alat;
use App\Models\DetailPeminjamanAlat;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function isRuanganBentrok(
        int $organisasiId,
        int $ruanganId,
        Carbon $mulai,
        Carbon $selesai,
        ?int $ignorePeminjamanId = null,
    ): bool {
        return Peminjaman::withoutGlobalScopes()
            ->where('organisasi_id', $organisasiId)
            ->whereNull('deleted_at')
            ->where('ruangan_id', $ruanganId)
            ->whereIn('status', [StatusPeminjaman::Menunggu->value, StatusPeminjaman::Disetujui->value])
            ->where('waktu_mulai', '<', $selesai)
            ->where('waktu_selesai', '>', $mulai)
            ->when($ignorePeminjamanId, fn ($q) => $q->where('id', '!=', $ignorePeminjamanId))
            ->exists();
    }

    public function slotTerpakaiRuangan(
        int $organisasiId,
        int $ruanganId,
        Carbon $mulai,
        Carbon $selesai,
        ?int $ignorePeminjamanId = null,
    ): Collection {
        $awalHari = $mulai->copy()->startOfDay();
        $akhirHari = $selesai->copy()->endOfDay();

        return Peminjaman::withoutGlobalScopes()
            ->with('peminjam:id,nama')
            ->where('organisasi_id', $organisasiId)
            ->whereNull('deleted_at')
            ->where('ruangan_id', $ruanganId)
            ->whereIn('status', [StatusPeminjaman::Menunggu->value, StatusPeminjaman::Disetujui->value])
            ->where('waktu_mulai', '<=', $akhirHari)
            ->where('waktu_selesai', '>=', $awalHari)
            ->when($ignorePeminjamanId, fn ($q) => $q->where('id', '!=', $ignorePeminjamanId))
            ->orderBy('waktu_mulai')
            ->get();
    }

    /**
     * Menghitung sisa stok alat pada rentang waktu [$mulai, $selesai].
     * Alat yang terlambat dikembalikan (status disetujui dan waktu_selesai <= $mulai)
     * tetap dihitung sebagai terpakai sampai petugas mencatat pengembalian.
     */
    public function sisaStokAlat(
        int $organisasiId,
        Alat $alat,
        Carbon $mulai,
        Carbon $selesai,
        ?int $ignorePeminjamanId = null,
    ): array {
        $beririsan = (int) DetailPeminjamanAlat::query()
            ->join('peminjaman', 'peminjaman.id', '=', 'detail_peminjaman_alat.peminjaman_id')
            ->where('peminjaman.organisasi_id', $organisasiId)
            ->whereNull('peminjaman.deleted_at')
            ->where('detail_peminjaman_alat.alat_id', $alat->id)
            ->whereIn('peminjaman.status', [StatusPeminjaman::Menunggu->value, StatusPeminjaman::Disetujui->value])
            ->where('peminjaman.waktu_mulai', '<', $selesai)
            ->where('peminjaman.waktu_selesai', '>', $mulai)
            ->when($ignorePeminjamanId, fn ($q) => $q->where('peminjaman.id', '!=', $ignorePeminjamanId))
            ->sum('detail_peminjaman_alat.jumlah');

        $terlambat = (int) DetailPeminjamanAlat::query()
            ->join('peminjaman', 'peminjaman.id', '=', 'detail_peminjaman_alat.peminjaman_id')
            ->where('peminjaman.organisasi_id', $organisasiId)
            ->whereNull('peminjaman.deleted_at')
            ->where('detail_peminjaman_alat.alat_id', $alat->id)
            ->where('peminjaman.status', StatusPeminjaman::Disetujui->value)
            ->where('peminjaman.waktu_selesai', '<=', $mulai)
            ->when($ignorePeminjamanId, fn ($q) => $q->where('peminjaman.id', '!=', $ignorePeminjamanId))
            ->sum('detail_peminjaman_alat.jumlah');

        $totalTerpakai = $beririsan + $terlambat;
        $sisa = max(0, $alat->jumlah_total - $totalTerpakai);

        return [
            'total' => $alat->jumlah_total,
            'terpakai' => $totalTerpakai,
            'terlambat' => $terlambat,
            'sisa' => $sisa,
        ];
    }
}
