<?php

namespace App\Services;

use App\Enums\StatusLangganan;
use App\Models\Alat;
use App\Models\Langganan;
use App\Models\Organisasi;
use App\Models\Paket;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LanggananService
{
    public function paketGratis(): Paket
    {
        return Paket::where('nama', 'Gratis')->firstOrFail();
    }

    public function langgananAktif(Organisasi $organisasi): ?Langganan
    {
        return Langganan::with('paket')
            ->where('organisasi_id', $organisasi->id)
            ->where('status', StatusLangganan::Aktif->value)
            ->where(function ($q) {
                $q->whereNull('berakhir_pada')
                    ->orWhere('berakhir_pada', '>=', now());
            })
            ->latest('berakhir_pada')
            ->first();
    }

    public function paketAktif(Organisasi $organisasi): Paket
    {
        return $this->langgananAktif($organisasi)?->paket ?? $this->paketGratis();
    }

    public function ringkasanKuota(Organisasi $organisasi): array
    {
        $langganan = $this->langgananAktif($organisasi);
        $paket = $langganan?->paket ?? $this->paketGratis();

        $ruanganTerpakai = Ruangan::withoutGlobalScopes()
            ->where('organisasi_id', $organisasi->id)
            ->whereNull('deleted_at')
            ->count();

        $alatTerpakai = Alat::withoutGlobalScopes()
            ->where('organisasi_id', $organisasi->id)
            ->whereNull('deleted_at')
            ->count();

        $penggunaTerpakai = User::where('organisasi_id', $organisasi->id)
            ->where('is_active', true)
            ->count();

        return [
            'paket' => $paket,
            'langganan' => $langganan,
            'ruangan' => [
                'terpakai' => $ruanganTerpakai,
                'maks' => $paket->maks_ruangan,
                'penuh' => $paket->maks_ruangan !== null && $ruanganTerpakai >= $paket->maks_ruangan,
            ],
            'alat' => [
                'terpakai' => $alatTerpakai,
                'maks' => $paket->maks_alat,
                'penuh' => $paket->maks_alat !== null && $alatTerpakai >= $paket->maks_alat,
            ],
            'pengguna' => [
                'terpakai' => $penggunaTerpakai,
                'maks' => $paket->maks_pengguna,
                'penuh' => $paket->maks_pengguna !== null && $penggunaTerpakai >= $paket->maks_pengguna,
            ],
        ];
    }

    public function cekBatas(Organisasi $organisasi, string $jenis): void
    {
        $kuota = $this->ringkasanKuota($organisasi);
        $info = $kuota[$jenis] ?? null;

        if ($info && $info['penuh']) {
            $label = match ($jenis) {
                'ruangan' => 'ruangan',
                'alat' => 'jenis alat',
                'pengguna' => 'pengguna aktif',
                default => $jenis,
            };

            throw ValidationException::withMessages([
                'paket' => "Batas paket {$kuota['paket']->nama} tercapai ({$info['terpakai']} dari {$info['maks']} {$label}). Tingkatkan paket langganan untuk menambah data baru.",
            ]);
        }
    }

    public function buatTagihan(Organisasi $organisasi, Paket $paket): ?Langganan
    {
        if ($paket->harga_bulanan === 0) {
            return null;
        }

        return DB::transaction(function () use ($organisasi, $paket): Langganan {
            // Batalkan tagihan menunggu sebelumnya milik organisasi ini agar rapi
            Langganan::where('organisasi_id', $organisasi->id)
                ->where('status', StatusLangganan::Menunggu->value)
                ->update(['status' => StatusLangganan::Dibatalkan->value]);

            $nextSeq = (int) Langganan::max('id') + 1;
            do {
                $nomor = 'INV-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
                $nextSeq++;
            } while (Langganan::where('nomor_tagihan', $nomor)->exists());

            return Langganan::create([
                'organisasi_id' => $organisasi->id,
                'paket_id' => $paket->id,
                'nomor_tagihan' => $nomor,
                'jumlah_tagihan' => $paket->harga_bulanan,
                'mulai_pada' => null,
                'berakhir_pada' => null,
                'status' => StatusLangganan::Menunggu,
            ]);
        });
    }

    public function konfirmasiTagihan(Langganan $langganan, array $pembayaran = ['metode_pembayaran' => 'manual']): Langganan
    {
        return DB::transaction(function () use ($langganan, $pembayaran): Langganan {
            Langganan::where('organisasi_id', $langganan->organisasi_id)
                ->where('status', StatusLangganan::Aktif->value)
                ->where('id', '!=', $langganan->id)
                ->update(['status' => StatusLangganan::Berakhir->value]);

            $langganan->update([
                'mulai_pada' => now(),
                'berakhir_pada' => now()->addDays(30),
                'status' => StatusLangganan::Aktif,
                ...$pembayaran,
            ]);

            return $langganan->fresh(['paket', 'organisasi']);
        });
    }

    public function cekMasaAktifSemua(): int
    {
        return Langganan::where('status', StatusLangganan::Aktif->value)
            ->whereNotNull('berakhir_pada')
            ->where('berakhir_pada', '<', now())
            ->update(['status' => StatusLangganan::Berakhir->value]);
    }
}
