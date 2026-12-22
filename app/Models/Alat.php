<?php

namespace App\Models;

use App\Enums\KondisiBarang;
use App\Enums\StatusPeminjaman;
use App\Models\Concerns\BelongsToOrganisasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Alat extends Model
{
    use BelongsToOrganisasi, SoftDeletes;

    protected $table = 'alat';

    protected $fillable = [
        'organisasi_id',
        'kode_alat',
        'nama_alat',
        'kategori',
        'jumlah_total',
        'kondisi',
        'lokasi_simpan',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_total' => 'integer',
            'kondisi' => KondisiBarang::class,
        ];
    }

    public function detailPeminjaman(): HasMany
    {
        return $this->hasMany(DetailPeminjamanAlat::class, 'alat_id');
    }

    public function hasActivePeminjaman(): bool
    {
        return $this->detailPeminjaman()
            ->whereHas('peminjaman', function ($q) {
                $q->whereIn('status', [StatusPeminjaman::Menunggu->value, StatusPeminjaman::Disetujui->value]);
            })
            ->exists();
    }
}
