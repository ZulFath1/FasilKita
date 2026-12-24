<?php

namespace App\Services;

use App\Enums\StatusPeminjaman;
use App\Enums\StatusRuangan;
use App\Enums\UserRole;
use App\Models\Alat;
use App\Models\DetailPeminjamanAlat;
use App\Models\Organisasi;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\StatusPeminjamanNotification;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function buatPengajuan(
        Organisasi $organisasi,
        User $peminjam,
        array $data,
        ?UploadedFile $dokumen = null,
    ): Peminjaman {
        $mulai = Carbon::parse($data['waktu_mulai']);
        $selesai = Carbon::parse($data['waktu_selesai']);
        $ruanganId = ! empty($data['ruangan_id']) ? (int) $data['ruangan_id'] : null;
        $alatItems = $this->normalizeAlatItems($data['alat'] ?? []);

        $storedPath = null;
        if ($dokumen) {
            $storedPath = $dokumen->store('organisasi/' . $organisasi->id . '/dokumen', 'local');
        }

        try {
            $peminjaman = DB::transaction(function () use ($organisasi, $peminjam, $data, $mulai, $selesai, $ruanganId, $alatItems, $storedPath): Peminjaman {
                $this->lockAndValidate($organisasi->id, $ruanganId, $alatItems, $mulai, $selesai, null);

                $otomatis = $organisasi->isOtomatis();
                $status = $otomatis ? StatusPeminjaman::Disetujui : StatusPeminjaman::Menunggu;

                $kode = $this->generateKodePeminjaman($organisasi->id);

                $peminjaman = Peminjaman::create([
                    'organisasi_id' => $organisasi->id,
                    'kode_peminjaman' => $kode,
                    'user_id' => $peminjam->id,
                    'ruangan_id' => $ruanganId,
                    'waktu_mulai' => $mulai,
                    'waktu_selesai' => $selesai,
                    'keperluan' => $data['keperluan'],
                    'dokumen' => $storedPath,
                    'status' => $status,
                    'diverifikasi_oleh' => null,
                    'diverifikasi_pada' => $otomatis ? now() : null,
                ]);

                foreach ($alatItems as $alatId => $jumlah) {
                    DetailPeminjamanAlat::create([
                        'peminjaman_id' => $peminjaman->id,
                        'alat_id' => $alatId,
                        'jumlah' => $jumlah,
                    ]);
                }

                return $peminjaman->load(['ruangan', 'detailAlat.alat', 'peminjam']);
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }

        if ($peminjaman->status === StatusPeminjaman::Disetujui) {
            $peminjam->notify(new StatusPeminjamanNotification(
                $peminjaman,
                'Pengajuan Disetujui Otomatis',
                "Pengajuan {$peminjaman->kode_peminjaman} langsung disetujui karena tidak ada bentrok jadwal."
            ));
        } else {
            $petugasList = User::where('organisasi_id', $organisasi->id)
                ->where('is_active', true)
                ->whereIn('role', [UserRole::Admin->value, UserRole::Petugas->value])
                ->get();

            Notification::send($petugasList, new StatusPeminjamanNotification(
                $peminjaman,
                'Pengajuan Baru Masuk',
                "{$peminjam->nama} mengajukan {$peminjaman->kode_peminjaman} ({$peminjaman->ringkasanObjek()})."
            ));
        }

        return $peminjaman;
    }

    public function ubahPengajuan(
        Peminjaman $peminjaman,
        array $data,
        ?UploadedFile $dokumen = null,
    ): Peminjaman {
        $mulai = Carbon::parse($data['waktu_mulai']);
        $selesai = Carbon::parse($data['waktu_selesai']);
        $ruanganId = ! empty($data['ruangan_id']) ? (int) $data['ruangan_id'] : null;
        $alatItems = $this->normalizeAlatItems($data['alat'] ?? []);

        $newPath = null;
        $oldPath = $peminjaman->dokumen;
        if ($dokumen) {
            $newPath = $dokumen->store('organisasi/' . $peminjaman->organisasi_id . '/dokumen', 'local');
        }

        try {
            $updated = DB::transaction(function () use ($peminjaman, $data, $mulai, $selesai, $ruanganId, $alatItems, $newPath): Peminjaman {
                $this->lockAndValidate($peminjaman->organisasi_id, $ruanganId, $alatItems, $mulai, $selesai, $peminjaman->id);

                $peminjaman->update([
                    'ruangan_id' => $ruanganId,
                    'waktu_mulai' => $mulai,
                    'waktu_selesai' => $selesai,
                    'keperluan' => $data['keperluan'],
                    'dokumen' => $newPath ?? $peminjaman->dokumen,
                ]);

                $peminjaman->detailAlat()->delete();
                foreach ($alatItems as $alatId => $jumlah) {
                    DetailPeminjamanAlat::create([
                        'peminjaman_id' => $peminjaman->id,
                        'alat_id' => $alatId,
                        'jumlah' => $jumlah,
                    ]);
                }

                return $peminjaman->fresh(['ruangan', 'detailAlat.alat']);
            });
        } catch (\Throwable $e) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $e;
        }

        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $updated;
    }

    public function setujui(Peminjaman $peminjaman, User $petugas, ?string $catatan = null): Peminjaman
    {
        if ($peminjaman->status !== StatusPeminjaman::Menunggu) {
            throw ValidationException::withMessages(['status' => 'Hanya pengajuan berstatus menunggu yang dapat disetujui.']);
        }

        $updated = DB::transaction(function () use ($peminjaman, $petugas, $catatan): Peminjaman {
            $alatItems = $peminjaman->detailAlat()->pluck('jumlah', 'alat_id')->toArray();

            $this->lockAndValidate(
                $peminjaman->organisasi_id,
                $peminjaman->ruangan_id,
                $alatItems,
                $peminjaman->waktu_mulai,
                $peminjaman->waktu_selesai,
                $peminjaman->id,
            );

            $peminjaman->update([
                'status' => StatusPeminjaman::Disetujui,
                'catatan_petugas' => $catatan,
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            return $peminjaman->fresh(['peminjam', 'ruangan', 'detailAlat.alat']);
        });

        $updated->peminjam->notify(new StatusPeminjamanNotification(
            $updated,
            'Pengajuan Disetujui',
            "Pengajuan {$updated->kode_peminjaman} telah disetujui oleh {$petugas->nama}."
        ));

        return $updated;
    }

    public function tolak(Peminjaman $peminjaman, User $petugas, string $alasan): Peminjaman
    {
        if ($peminjaman->status !== StatusPeminjaman::Menunggu) {
            throw ValidationException::withMessages(['status' => 'Hanya pengajuan berstatus menunggu yang dapat ditolak.']);
        }

        $peminjaman->update([
            'status' => StatusPeminjaman::Ditolak,
            'catatan_petugas' => $alasan,
            'diverifikasi_oleh' => $petugas->id,
            'diverifikasi_pada' => now(),
        ]);

        $peminjaman->peminjam->notify(new StatusPeminjamanNotification(
            $peminjaman,
            'Pengajuan Ditolak',
            "Pengajuan {$peminjaman->kode_peminjaman} ditolak. Alasan: {$alasan}"
        ));

        return $peminjaman;
    }

    public function batalkan(Peminjaman $peminjaman): Peminjaman
    {
        if (! $peminjaman->bisaDibatalkanPeminjam()) {
            throw ValidationException::withMessages(['status' => 'Pengajuan tidak dapat dibatalkan karena sudah melewati waktu mulai atau sudah selesai.']);
        }

        $peminjaman->update(['status' => StatusPeminjaman::Dibatalkan]);

        return $peminjaman;
    }

    public function laporkanPengembalian(Peminjaman $peminjaman, User $peminjam, ?string $catatan = null): Peminjaman
    {
        if (! $peminjaman->bisaLaporkanKembali()) {
            throw ValidationException::withMessages(['status' => 'Pengembalian hanya dapat dilaporkan untuk peminjaman aktif yang belum dilaporkan.']);
        }

        $peminjaman->update([
            'dilaporkan_kembali_pada' => now(),
            'catatan_peminjam_kembali' => $catatan,
        ]);

        $petugasList = User::where('organisasi_id', $peminjaman->organisasi_id)
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Admin->value, UserRole::Petugas->value])
            ->get();

        Notification::send($petugasList, new StatusPeminjamanNotification(
            $peminjaman->fresh(),
            'Konfirmasi Pengembalian Masuk',
            "{$peminjam->nama} melaporkan {$peminjaman->kode_peminjaman} sudah dikembalikan dan menunggu verifikasi petugas."
        ));

        return $peminjaman->fresh();
    }

    public function catatPengembalian(Peminjaman $peminjaman, User $petugas, array $data): Pengembalian
    {
        if ($peminjaman->status !== StatusPeminjaman::Disetujui) {
            throw ValidationException::withMessages(['status' => 'Pengembalian hanya dapat dicatat untuk peminjaman yang berstatus disetujui.']);
        }

        $pengembalian = DB::transaction(function () use ($peminjaman, $petugas, $data): Pengembalian {
            $record = Pengembalian::updateOrCreate(
                ['peminjaman_id' => $peminjaman->id],
                [
                    'waktu_kembali' => Carbon::parse($data['waktu_kembali']),
                    'kondisi_kembali' => $data['kondisi_kembali'],
                    'catatan' => $data['catatan'] ?? null,
                    'dicatat_oleh' => $petugas->id,
                ]
            );

            $peminjaman->update(['status' => StatusPeminjaman::Selesai]);

            return $record;
        });

        $peminjaman->peminjam->notify(new StatusPeminjamanNotification(
            $peminjaman->fresh(),
            'Pengembalian Tercatat',
            "Peminjaman {$peminjaman->kode_peminjaman} telah ditandai selesai dengan kondisi {$pengembalian->kondisi_kembali->label()}."
        ));

        return $pengembalian;
    }

    private function lockAndValidate(
        int $organisasiId,
        ?int $ruanganId,
        array $alatItems,
        Carbon $mulai,
        Carbon $selesai,
        ?int $ignoreId,
    ): void {
        if ($ruanganId === null && empty($alatItems)) {
            throw ValidationException::withMessages([
                'ruangan_id' => 'Pilih minimal satu ruangan atau satu alat untuk diajukan.',
            ]);
        }

        if ($ruanganId !== null) {
            $ruangan = Ruangan::withoutGlobalScopes()
                ->where('organisasi_id', $organisasiId)
                ->whereNull('deleted_at')
                ->whereKey($ruanganId)
                ->lockForUpdate()
                ->first();

            if (! $ruangan) {
                throw ValidationException::withMessages(['ruangan_id' => 'Ruangan tidak ditemukan pada organisasi ini.']);
            }

            if ($ruangan->status !== StatusRuangan::Tersedia) {
                throw ValidationException::withMessages(['ruangan_id' => "Ruangan {$ruangan->nama_ruangan} sedang dalam status perbaikan."]);
            }

            if ($this->availability->isRuanganBentrok($organisasiId, $ruangan->id, $mulai, $selesai, $ignoreId)) {
                throw ValidationException::withMessages([
                    'ruangan_id' => "Jadwal ruangan {$ruangan->nama_ruangan} bentrok dengan pengajuan lain pada rentang waktu tersebut.",
                ]);
            }
        }

        if (! empty($alatItems)) {
            $alatIds = array_keys($alatItems);
            sort($alatIds);

            $alatModels = Alat::withoutGlobalScopes()
                ->where('organisasi_id', $organisasiId)
                ->whereNull('deleted_at')
                ->whereIn('id', $alatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($alatItems as $alatId => $jumlahDiminta) {
                $alat = $alatModels->get($alatId);
                if (! $alat) {
                    throw ValidationException::withMessages(['alat' => 'Alat yang dipilih tidak ditemukan pada organisasi ini.']);
                }

                $stok = $this->availability->sisaStokAlat($organisasiId, $alat, $mulai, $selesai, $ignoreId);
                if ($jumlahDiminta > $stok['sisa']) {
                    throw ValidationException::withMessages([
                        'alat' => "Jumlah {$alat->nama_alat} melebihi sisa stok (diminta {$jumlahDiminta}, tersisa {$stok['sisa']} unit).",
                    ]);
                }
            }
        }
    }

    private function normalizeAlatItems(array $rawItems): array
    {
        $result = [];
        foreach ($rawItems as $item) {
            $id = isset($item['alat_id']) ? (int) $item['alat_id'] : 0;
            $qty = isset($item['jumlah']) ? (int) $item['jumlah'] : 0;
            if ($id > 0 && $qty > 0) {
                $result[$id] = ($result[$id] ?? 0) + $qty;
            }
        }

        return $result;
    }

    private function generateKodePeminjaman(int $organisasiId): string
    {
        $count = Peminjaman::withoutGlobalScopes()
            ->where('organisasi_id', $organisasiId)
            ->count();

        $seq = $count + 1;
        do {
            $kode = 'PJM-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (
            Peminjaman::withoutGlobalScopes()
                ->where('organisasi_id', $organisasiId)
                ->where('kode_peminjaman', $kode)
                ->exists()
        );

        return $kode;
    }
}
