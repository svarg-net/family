<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Account\Enums\AccountType;
use App\Domain\Transaction\ValueObjects\Money;
use App\Domain\Transaction\ValueObjects\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property AccountType $type
 * @property string $currency
 * @property Money $balance
 * @property string $visibility
 * @property int $user_id
 * @property int|null $family_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 *
 * @property-read User|null $user
 * @property-read Family|null $family
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Transaction> $transactions
 */
#[Fillable([
    'name', 'description', 'type', 'currency', 'balance',
    'visibility', 'user_id', 'family_id',
])]
/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property AccountType $type
 * @property string $currency
 * @property Money $balance
 * @property string $visibility
 * @property int $user_id
 * @property int|null $family_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 * 
 * @property-read User|null $user
 * @property-read Family|null $family
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Transaction> $transactions
 */
class Account extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'balance' => MoneyCast::class . ':currency',
            'user_id' => 'integer',
            'family_id' => 'integer',
            'type' => AccountType::class,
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
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function allowsNegativeBalance(): bool
    {
        return $this->type === AccountType::CREDIT;
    }
}
