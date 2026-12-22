<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\StatusRuangan;
use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Organisasi;
use App\Models\Ruangan;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function check(Request $request, Organisasi $organisasi): JsonResponse
    {
        $mulaiRaw = $request->query('waktu_mulai');
        $selesaiRaw = $request->query('waktu_selesai');

        if (! $mulaiRaw || ! $selesaiRaw) {
            return response()->json([
                'valid_waktu' => false,
                'pesan' => 'Pilih waktu mulai dan waktu selesai terlebih dahulu.',
            ]);
        }

        try {
            $mulai = Carbon::parse((string) $mulaiRaw);
            $selesai = Carbon::parse((string) $selesaiRaw);
        } catch (\Throwable) {
            return response()->json([
                'valid_waktu' => false,
                'pesan' => 'Format tanggal dan jam tidak valid.',
            ]);
        }

        if ($selesai->lessThanOrEqualTo($mulai)) {
            return response()->json([
                'valid_waktu' => false,
                'pesan' => 'Waktu selesai harus lebih akhir daripada waktu mulai.',
            ]);
        }

        $ignoreId = $request->query('ignore_id') ? (int) $request->query('ignore_id') : null;
        $ruanganData = null;

        if ($request->filled('ruangan_id')) {
            $ruangan = Ruangan::whereKey((int) $request->query('ruangan_id'))->first();
            if ($ruangan) {
                $bentrok = $ruangan->status !== StatusRuangan::Tersedia
                    || $this->availability->isRuanganBentrok($organisasi->id, $ruangan->id, $mulai, $selesai, $ignoreId);

                $slots = $this->availability->slotTerpakaiRuangan($organisasi->id, $ruangan->id, $mulai, $selesai, $ignoreId)
                    ->map(fn ($p) => [
                        'kode' => $p->kode_peminjaman,
                        'waktu' => $p->waktu_mulai->format('d/m H:i') . ' – ' . $p->waktu_selesai->format('d/m H:i'),
                        'status' => $p->status->label(),
                    ])
                    ->values();

                $ruanganData = [
                    'nama' => $ruangan->nama_ruangan,
                    'status_ruangan' => $ruangan->status->value,
                    'tersedia' => ! $bentrok,
                    'pesan' => $ruangan->status !== StatusRuangan::Tersedia
                        ? 'Ruangan sedang perbaikan'
                        : ($bentrok ? 'Jadwal bentrok pada rentang waktu ini' : 'Tersedia pada rentang waktu ini'),
                    'slots' => $slots,
                ];
            }
        }

        $alatData = [];
        $alatIds = array_filter(array_map('intval', (array) $request->query('alat_ids', [])));
        if (! empty($alatIds)) {
            $alatModels = Alat::whereIn('id', array_unique($alatIds))->get();
            foreach ($alatModels as $alat) {
                $stok = $this->availability->sisaStokAlat($organisasi->id, $alat, $mulai, $selesai, $ignoreId);
                $alatData[] = [
                    'id' => $alat->id,
                    'nama' => $alat->nama_alat,
                    'total' => $stok['total'],
                    'terpakai' => $stok['terpakai'],
                    'terlambat' => $stok['terlambat'],
                    'sisa' => $stok['sisa'],
                ];
            }
        }

        return response()->json([
            'valid_waktu' => true,
            'ruangan' => $ruanganData,
            'alat' => $alatData,
        ]);
    }
}
