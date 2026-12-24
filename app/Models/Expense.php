<?php

namespace App\Models;

use App\Enums\ExpenseBearer;
use App\Enums\ExpenseCategory;
use App\Models\Concerns\BelongsToOwner;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property int|null $vehicle_id
 * @property string $amount
 * @property ExpenseCategory $category
 * @property ExpenseBearer $borne_by
 * @property Carbon $spent_on
 * @property string|null $label
 */
#[Fillable(['owner_id', 'vehicle_id', 'amount', 'category', 'borne_by', 'spent_on', 'label'])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use BelongsToOwner, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Expense $expense): void {
            $category = $expense->getAttribute('category');

            if (! $category instanceof ExpenseCategory) {
                $category = ExpenseCategory::Other;
                $expense->category = $category;
            }

            $expense->borne_by = ExpenseBearer::Owner;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'category' => ExpenseCategory::class,
            'borne_by' => ExpenseBearer::class,
            'spent_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
