<?php

namespace App\Enums;

enum ModePersetujuan: string
{
    case Manual = 'manual';
    case Otomatis = 'otomatis';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual (disetujui petugas)',
            self::Otomatis => 'Otomatis jika tidak bentrok',
        };
    }
}
