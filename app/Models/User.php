<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'organisasi_id',
        'nama',
        'nomor_identitas',
        'email',
        'password',
        'no_hp',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function organisasi(): BelongsTo
    {
        return $this->belongsTo(Organisasi::class, 'organisasi_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'user_id');
    }

    public function scopeForOrganisasi(Builder $query, int $organisasiId): Builder
    {
        return $query->where('organisasi_id', $organisasiId);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin && $this->organisasi_id === null;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPetugas(): bool
    {
        return $this->role === UserRole::Petugas;
    }

    public function isPeminjam(): bool
    {
        return $this->role === UserRole::Peminjam;
    }

    public function canVerify(): bool
    {
        return in_array($this->role, [UserRole::Admin, UserRole::Petugas], true);
    }
}
