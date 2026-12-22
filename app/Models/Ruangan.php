<?php

namespace App\Models;

use App\Enums\StatusPeminjaman;
use App\Enums\StatusRuangan;
use App\Models\Concerns\BelongsToOrganisasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ruangan extends Model
{
    use BelongsToOrganisasi, SoftDeletes;

    protected $table = 'ruangan';

    protected $fillable = [
        'organisasi_id',
        'kode_ruangan',
        'nama_ruangan',
        'lokasi',
        'kapasitas',
        'fasilitas',
        'status',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'status' => StatusRuangan::class,
        ];
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'ruangan_id');
    }

    public function hasActivePeminjaman(): bool
    {
        return $this->peminjaman()
            ->whereIn('status', [StatusPeminjaman::Menunggu->value, StatusPeminjaman::Disetujui->value])
            ->exists();
    }
}
