<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Account\Contracts\AccountRepositoryInterface;
use App\Domain\Family\Contracts\FamilyRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Domain\Task\Contracts\TaskRepositoryInterface;
use App\Domain\Transaction\Contracts\TransactionRepositoryInterface;
use App\Infrastructure\Database\Repositories\EloquentAccountRepository;
use App\Infrastructure\Database\Repositories\EloquentFamilyRepository;
use App\Infrastructure\Database\Repositories\EloquentShoppingItemRepository;
use App\Infrastructure\Database\Repositories\EloquentShoppingListRepository;
use App\Infrastructure\Database\Repositories\EloquentTaskRepository;
use App\Infrastructure\Database\Repositories\EloquentTransactionRepository;
use Illuminate\Support\ServiceProvider;

final class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Массив bindings — самый чистый способ регистрации интерфейсов в Laravel 11+
     */
    public array $bindings = [
        TaskRepositoryInterface::class => EloquentTaskRepository::class,
        FamilyRepositoryInterface::class => EloquentFamilyRepository::class,
        AccountRepositoryInterface::class => EloquentAccountRepository::class,
        TransactionRepositoryInterface::class => EloquentTransactionRepository::class,
        ShoppingListRepositoryInterface::class => EloquentShoppingListRepository::class,
        ShoppingItemRepositoryInterface::class => EloquentShoppingItemRepository::class,
        //TODO Когда будет готова реализацию для Elastic, добавить сюда:
        // TaskSearchInterface::class => ElasticTaskSearchRepository::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
