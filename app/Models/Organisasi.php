<?php

namespace App\Models;

use App\Enums\ModePersetujuan;
use App\Enums\StatusLangganan;
use App\Enums\StatusOrganisasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Organisasi extends Model
{
    protected $table = 'organisasi';

    public const RESERVED_SLUGS = [
        'daftar',
        'super-admin',
        'admin',
        'login',
        'logout',
        'register',
        'api',
        'storage',
        'assets',
        'css',
        'js',
        'images',
        'up',
        'health',
        'midtrans',
    ];

    public const JENIS_OPTIONS = [
        'Kampus dan Sekolah',
        'Perusahaan dan Kantor',
        'Komunitas dan Lembaga Sosial',
        'Instansi Pemerintah',
        'Studio, Gedung, dan Persewaan',
    ];

    protected $fillable = [
        'nama',
        'slug',
        'jenis',
        'logo',
        'kode_gabung',
        'label_identitas',
        'wajib_dokumen',
        'mode_persetujuan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'wajib_dokumen' => 'boolean',
            'mode_persetujuan' => ModePersetujuan::class,
            'status' => StatusOrganisasi::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'organisasi_id');
    }

    public function ruangan(): HasMany
    {
        return $this->hasMany(Ruangan::class, 'organisasi_id');
    }

    public function alat(): HasMany
    {
        return $this->hasMany(Alat::class, 'organisasi_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'organisasi_id');
    }

    public function langganan(): HasMany
    {
        return $this->hasMany(Langganan::class, 'organisasi_id');
    }

    public function langgananAktif(): HasOne
    {
        return $this->hasOne(Langganan::class, 'organisasi_id')
            ->where('status', StatusLangganan::Aktif->value)
            ->where(function ($q) {
                $q->whereNull('berakhir_pada')
                    ->orWhere('berakhir_pada', '>=', now());
            })
            ->latest('berakhir_pada');
    }

    public function isAktif(): bool
    {
        return $this->status === StatusOrganisasi::Aktif;
    }

    public function isOtomatis(): bool
    {
        return $this->mode_persetujuan === ModePersetujuan::Otomatis;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->nama));
        $letters = '';
        foreach (array_slice($words ?: [], 0, 2) as $word) {
            $letters .= Str::upper(Str::substr($word, 0, 1));
        }

        return $letters ?: 'FK';
    }

    public static function generateKodeGabung(string $nama): string
    {
        $prefix = Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $nama) ?: 'ORG', 0, 4));
        $prefix = str_pad($prefix, 4, 'X');

        do {
            $kode = $prefix . '-' . Str::upper(Str::random(4));
        } while (self::where('kode_gabung', $kode)->exists());

        return $kode;
    }
}
