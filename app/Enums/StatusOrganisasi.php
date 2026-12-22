<?php

namespace App\Enums;

enum StatusOrganisasi: string
{
    case Aktif = 'aktif';
    case Ditangguhkan = 'ditangguhkan';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Ditangguhkan => 'Ditangguhkan',
        };
    }
}
