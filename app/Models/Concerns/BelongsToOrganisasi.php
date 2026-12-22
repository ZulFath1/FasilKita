<?php

namespace App\Models\Concerns;

use App\Models\Organisasi;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganisasi
{
    public static function bootBelongsToOrganisasi(): void
    {
        static::addGlobalScope('organisasi', function (Builder $builder): void {
            $tenantId = app(TenantContext::class)->id();
            if ($tenantId !== null) {
                $builder->where($builder->getModel()->getTable() . '.organisasi_id', $tenantId);
            }
        });

        static::creating(function (Model $model): void {
            if (empty($model->organisasi_id)) {
                $tenantId = app(TenantContext::class)->id();
                if ($tenantId !== null) {
                    $model->organisasi_id = $tenantId;
                }
            }
        });
    }

    public function organisasi(): BelongsTo
    {
        return $this->belongsTo(Organisasi::class, 'organisasi_id');
    }
}
