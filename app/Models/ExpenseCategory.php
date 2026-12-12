<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'icon', 'color', 'parent_id', 'user_id', 'family_id', 'monthly_budget', 'is_system', 'sort_order'])]
class ExpenseCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'user_id' => 'integer',
            'family_id' => 'integer',
            'monthly_budget' => 'decimal:2',
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class, 'parent_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'expense_category_id');
    }

    public function canEdit(User $user): bool
    {
        if ($this->is_system) {
            return false;
        }

        if ($this->family_id) {
            return $this->family->members()->where('user_id', $user->id)->exists();
        }

        return $this->user_id === $user->id;
    }

    public function isInUse(): bool
    {
        return $this->transactions()->count() > 0;
    }
}
