<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function shoppingItems(): HasMany
    {
        return $this->hasMany(ShoppingItem::class, 'shopping_category_id');
    }

    public function canEdit(User $user): bool
    {
        if ($this->family_id) {
            return $this->family->members()->where('user_id', $user->id)->exists();
        }

        return $this->user_id === $user->id;
    }

    public function isInUse(): bool
    {
        return $this->shoppingItems()->count() > 0;
    }
}
