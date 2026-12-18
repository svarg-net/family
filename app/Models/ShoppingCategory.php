<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property int $user_id
 * @property int|null $family_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 *
 * @property-read User $user
 * @property-read Family|null $family
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShoppingItem> $shoppingItems
 */
#[Fillable(['name', 'icon', 'color', 'user_id', 'family_id', 'sort_order'])]
class ShoppingCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'family_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * @return HasMany<ShoppingItem, $this>
     */
    public function shoppingItems(): HasMany
    {
        return $this->hasMany(ShoppingItem::class, 'shopping_category_id');
    }

    public function canEdit(User $user): bool
    {
        if ($this->user_id === $user->id) {
            return true;
        }

        return $this->family?->members()->where('id', $user->id)->exists() ?? false;
    }

    public function isInUse(): bool
    {
        return $this->shoppingItems()->count() > 0;
    }
}
