<?php

namespace App\Policies;

use App\Models\Peminjaman;
use App\Models\User;

class PeminjamanPolicy
{
    public function view(User $user, Peminjaman $peminjaman): bool
    {
        if ((int) $user->organisasi_id !== (int) $peminjaman->organisasi_id) {
            return false;
        }

        return $user->canVerify() || (int) $user->id === (int) $peminjaman->user_id;
    }

    public function update(User $user, Peminjaman $peminjaman): bool
    {
        if ((int) $user->organisasi_id !== (int) $peminjaman->organisasi_id) {
            return false;
        }

        return (int) $user->id === (int) $peminjaman->user_id && $peminjaman->bisaDiubahPeminjam();
    }

    public function cancel(User $user, Peminjaman $peminjaman): bool
    {
        if ((int) $user->organisasi_id !== (int) $peminjaman->organisasi_id) {
            return false;
        }

        return (int) $user->id === (int) $peminjaman->user_id && $peminjaman->bisaDibatalkanPeminjam();
    }

    public function reportReturn(User $user, Peminjaman $peminjaman): bool
    {
        if ((int) $user->organisasi_id !== (int) $peminjaman->organisasi_id) {
            return false;
        }

        return (int) $user->id === (int) $peminjaman->user_id && $peminjaman->bisaLaporkanKembali();
    }

    public function delete(User $user, Peminjaman $peminjaman): bool
    {
        if ((int) $user->organisasi_id !== (int) $peminjaman->organisasi_id) {
            return false;
        }

        return $user->isAdmin();
    }
}
