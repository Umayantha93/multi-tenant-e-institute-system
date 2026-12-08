<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $context = app(TenantContext::class);

            if ($context->bypass) {
                return;
            }

            if ($context->tenantId === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('tenant_id'),
                $context->tenantId,
            );
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id')) {
                return;
            }

            $tenantId = app(TenantContext::class)->tenantId;

            if ($tenantId === null) {
                return;
            }

            $model->setAttribute('tenant_id', $tenantId);
        });
    }
}
