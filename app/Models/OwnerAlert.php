<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $owner_id
 * @property string $fingerprint
 * @property string $tone
 * @property string $title
 * @property string $message
 * @property string|null $url
 * @property Carbon|null $read_at
 * @property Carbon|null $emailed_at
 * @property Carbon|null $resolved_at
 */
#[Fillable([
    'owner_id',
    'fingerprint',
    'tone',
    'title',
    'message',
    'url',
    'read_at',
    'emailed_at',
    'resolved_at',
])]
class OwnerAlert extends Model
{
    use BelongsToOwner;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'emailed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<OwnerAlert>  $query
     * @return Builder<OwnerAlert>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    /**
     * @param  Builder<OwnerAlert>  $query
     * @return Builder<OwnerAlert>
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->active()->whereNull('read_at');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
