<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $shopping_list_id
 * @property int $user_id
 * @property string $action
 * @property array<string, mixed>|null $metadata
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 *
 * @property-read ShoppingList $shoppingList
 * @property-read User $user
 */
class ShoppingListEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'shopping_list_id',
        'user_id',
        'event_type',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'shopping_list_id' => 'integer',
            'user_id' => 'integer',
            'metadata' => 'array',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
