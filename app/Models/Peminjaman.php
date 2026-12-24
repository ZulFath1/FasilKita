<?php

namespace App\Models;

use App\Enums\StatusPeminjaman;
use App\Models\Concerns\BelongsToOrganisasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Peminjaman extends Model
{
    use BelongsToOrganisasi, SoftDeletes;

    protected $table = 'peminjaman';

    protected $fillable = [
        'organisasi_id',
        'kode_peminjaman',
        'user_id',
        'ruangan_id',
        'waktu_mulai',
        'waktu_selesai',
        'keperluan',
        'dokumen',
        'status',
        'catatan_petugas',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'dilaporkan_kembali_pada',
        'catatan_peminjam_kembali',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'diverifikasi_pada' => 'datetime',
            'dilaporkan_kembali_pada' => 'datetime',
            'status' => StatusPeminjaman::class,
        ];
    }

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id')->withTrashed();
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function detailAlat(): HasMany
    {
        return $this->hasMany(DetailPeminjamanAlat::class, 'peminjaman_id');
    }

    public function pengembalian(): HasOne
    {
        return $this->hasOne(Pengembalian::class, 'peminjaman_id');
    }

    public function ringkasanObjek(): string
    {
        $parts = [];
        if ($this->ruangan) {
            $parts[] = $this->ruangan->nama_ruangan;
        }
        if ($this->detailAlat->isNotEmpty()) {
            $alatText = $this->detailAlat
                ->map(fn ($d) => ($d->alat?->nama_alat ?? 'Alat') . ' (' . $d->jumlah . ')')
                ->implode(', ');
            $parts[] = $alatText;
        }

        return implode(' + ', $parts) ?: '-';
    }

    public function isTerlambat(): bool
    {
        return $this->status === StatusPeminjaman::Disetujui && $this->waktu_selesai->isPast();
    }

    public function bisaDiubahPeminjam(): bool
    {
        return $this->status === StatusPeminjaman::Menunggu;
    }

    public function bisaDibatalkanPeminjam(): bool
    {
        return in_array($this->status, [StatusPeminjaman::Menunggu, StatusPeminjaman::Disetujui], true)
            && now()->lt($this->waktu_mulai);
    }

    public function bisaLaporkanKembali(): bool
    {
        return $this->status === StatusPeminjaman::Disetujui
            && $this->dilaporkan_kembali_pada === null;
    }

    public function sudahDilaporkanKembali(): bool
    {
        return $this->status === StatusPeminjaman::Disetujui
            && $this->dilaporkan_kembali_pada !== null;
    }
}
