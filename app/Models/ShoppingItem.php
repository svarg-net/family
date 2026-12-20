<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $shopping_list_id
 * @property string $name
 * @property string|null $description
 * @property float $quantity
 * @property string|null $unit
 * @property string|null $estimated_price   // ← Изменил с float|null на string|null
 * @property string|null $actual_price      // ← Изменил с float|null на string|null
 * @property bool $is_bought
 * @property string|null $priority
 * @property int|null $shopping_category_id
 * @property int|null $added_by
 * @property int|null $bought_by
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read ShoppingList $shoppingList
 * @property-read ShoppingCategory|null $shoppingCategory
 * @property-read User|null $addedBy
 * @property-read User|null $boughtBy
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
#[Fillable([
    'name', 'description', 'quantity', 'unit', 'estimated_price',
    'actual_price', 'is_bought', 'priority', 'shopping_list_id',
    'shopping_category_id', 'added_by', 'bought_by'
])]
class ShoppingItem extends Model
{
    /** @var array<int, string> */
    protected $touches = ['shoppingList'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'estimated_price' => 'decimal:2',
            'actual_price' => 'decimal:2',
            'is_bought' => 'boolean',
            'priority' => 'integer',
            'shopping_list_id' => 'integer',
            'shopping_category_id' => 'integer',
            'added_by' => 'integer',
            'bought_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ShoppingList, $this>
     */
    public function shoppingList(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class);
    }

    /**
     * @return BelongsTo<ShoppingCategory, $this>
     */
    public function shoppingCategory(): BelongsTo
    {
        return $this->belongsTo(ShoppingCategory::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function boughtBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bought_by');
    }
}
