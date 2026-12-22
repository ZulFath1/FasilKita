<?php

namespace App\Services;

use App\Models\Organisasi;

class TenantContext
{
    private ?Organisasi $organisasi = null;

    public function set(?Organisasi $organisasi): void
    {
        $this->organisasi = $organisasi;
    }

    public function get(): ?Organisasi
    {
        return $this->organisasi;
    }

    public function id(): ?int
    {
        return $this->organisasi?->id;
    }

    public function hasTenant(): bool
    {
        return $this->organisasi !== null;
    }

    public function clear(): void
    {
        $this->organisasi = null;
    }
}
