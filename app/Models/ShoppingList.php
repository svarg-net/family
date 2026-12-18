<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_private
 * @property int $user_id
 * @property int|null $family_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 *
 * @property-read User $user
 * @property-read Family|null $family
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ShoppingItem> $items
 */
#[Fillable(['name', 'description', 'visibility', 'status', 'user_id', 'family_id'])]
class ShoppingList extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'family_id' => 'integer',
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
    public function items(): HasMany
    {
        return $this->hasMany(ShoppingItem::class, 'shopping_list_id');
    }

    public function canEdit(User $user): bool
    {
        if ($this->visibility === 'private') {
            return $this->user_id === $user->id;
        }

        if ($this->visibility === 'family' && $this->family_id) {
            if ($this->family === null) {
                return false;
            }
            return $this->family->members()->where('user_id', $user->id)->exists();
        }

        return false;
    }
}
