<?php

namespace App\Models\Concerns;

use App\Services\AccessScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToOwner
{
    protected static function bootBelongsToOwner(): void
    {
        static::addGlobalScope('owner', function (Builder $builder): void {
            AccessScope::constrain($builder, static::class);
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('owner_id') !== null) {
                return;
            }

            $model->setAttribute('owner_id', AccessScope::ownerIdForNewRecord($model));
        });
    }
}
