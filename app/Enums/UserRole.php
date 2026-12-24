<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Petugas = 'petugas';
    case Peminjam = 'peminjam';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Tim Penyedia',
            self::Admin => 'Admin Organisasi',
            self::Petugas => 'Petugas',
            self::Peminjam => 'Peminjam',
        };
    }
}
