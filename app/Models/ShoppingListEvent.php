<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function shoppingList(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
