<?php

namespace App\Enums;

enum StatusLangganan: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Berakhir = 'berakhir';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Konfirmasi',
            self::Aktif => 'Aktif',
            self::Berakhir => 'Berakhir',
            self::Dibatalkan => 'Dibatalkan',
        };
    }
}
