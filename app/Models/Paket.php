<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    protected $table = 'paket';

    protected $fillable = [
        'nama',
        'harga_bulanan',
        'maks_ruangan',
        'maks_alat',
        'maks_pengguna',
        'fitur',
    ];

    protected function casts(): array
    {
        return [
            'harga_bulanan' => 'integer',
            'maks_ruangan' => 'integer',
            'maks_alat' => 'integer',
            'maks_pengguna' => 'integer',
            'fitur' => 'array',
        ];
    }

    public function langganan(): HasMany
    {
        return $this->hasMany(Langganan::class, 'paket_id');
    }

    public function bolehEksporCsv(): bool
    {
        return (bool) ($this->fitur['ekspor_csv'] ?? false);
    }

    public function bolehEksporPdf(): bool
    {
        return (bool) ($this->fitur['ekspor_pdf'] ?? false);
    }

    public function formatHarga(): string
    {
        if ($this->harga_bulanan === 0) {
            return 'Rp0';
        }

        return 'Rp' . number_format($this->harga_bulanan, 0, ',', '.');
    }
}
