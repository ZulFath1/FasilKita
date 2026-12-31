<?php

namespace App\Models;

use App\Enums\StatusLangganan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Langganan extends Model
{
    protected $table = 'langganan';

    protected $fillable = [
        'organisasi_id',
        'paket_id',
        'nomor_tagihan',
        'jumlah_tagihan',
        'mulai_pada',
        'berakhir_pada',
        'status',
        'midtrans_order_id',
        'snap_token',
        'metode_pembayaran',
        'status_pembayaran',
        'dibayar_pada',
    ];

    protected $hidden = ['snap_token'];

    protected function casts(): array
    {
        return [
            'jumlah_tagihan' => 'integer',
            'mulai_pada' => 'datetime',
            'berakhir_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
            'status' => StatusLangganan::class,
        ];
    }

    public function organisasi(): BelongsTo
    {
        return $this->belongsTo(Organisasi::class, 'organisasi_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    public function formatJumlah(): string
    {
        return 'Rp' . number_format($this->jumlah_tagihan, 0, ',', '.');
    }
}
