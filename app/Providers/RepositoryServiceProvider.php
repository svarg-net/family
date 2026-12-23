<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Account\Contracts\AccountRepositoryInterface;
use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Domain\Family\Contracts\FamilyRepositoryInterface;
use App\Domain\IncomeCategory\Contracts\IncomeCategoryRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingItemRepositoryInterface;
use App\Domain\Shopping\Contracts\ShoppingListRepositoryInterface;
use App\Domain\ShoppingCategory\Contracts\ShoppingCategoryRepositoryInterface;
use App\Domain\Task\Contracts\TaskRepositoryInterface;
use App\Domain\Task\Contracts\TaskSearchInterface;
use App\Domain\TaskCategory\Contracts\TaskCategoryRepositoryInterface;
use App\Domain\Transaction\Contracts\TransactionRepositoryInterface;
use App\Infrastructure\Database\Repositories\EloquentAccountRepository;
use App\Infrastructure\Database\Repositories\EloquentExpenseCategoryRepository;
use App\Infrastructure\Database\Repositories\EloquentFamilyRepository;
use App\Infrastructure\Database\Repositories\EloquentIncomeCategoryRepository;
use App\Infrastructure\Database\Repositories\EloquentShoppingCategoryRepository;
use App\Infrastructure\Database\Repositories\EloquentShoppingItemRepository;
use App\Infrastructure\Database\Repositories\EloquentShoppingListRepository;
use App\Infrastructure\Database\Repositories\EloquentTaskCategoryRepository;
use App\Infrastructure\Database\Repositories\EloquentTaskRepository;
use App\Infrastructure\Database\Repositories\EloquentTransactionRepository;
use App\Infrastructure\Elasticsearch\Repositories\ElasticTaskSearchRepository;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Elastic\Elasticsearch\ClientInterface;
use Illuminate\Support\ServiceProvider;

final class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TaskRepositoryInterface::class => EloquentTaskRepository::class,
        FamilyRepositoryInterface::class => EloquentFamilyRepository::class,
        AccountRepositoryInterface::class => EloquentAccountRepository::class,
        TransactionRepositoryInterface::class => EloquentTransactionRepository::class,
        ShoppingListRepositoryInterface::class => EloquentShoppingListRepository::class,
        ShoppingItemRepositoryInterface::class => EloquentShoppingItemRepository::class,
        ExpenseCategoryRepositoryInterface::class => EloquentExpenseCategoryRepository::class,
        IncomeCategoryRepositoryInterface::class => EloquentIncomeCategoryRepository::class,
        ShoppingCategoryRepositoryInterface::class => EloquentShoppingCategoryRepository::class,
        TaskCategoryRepositoryInterface::class => EloquentTaskCategoryRepository::class,
    ];

    public function register(): void
    {
        // 1. Регистрируем Elasticsearch Client как Singleton
        $this->app->singleton(Client::class, function (): Client {
            $host = config('services.elasticsearch.host', 'http://localhost:9200');

            return ClientBuilder::create()
                ->setHosts([is_string($host) ? $host : 'http://localhost:9200'])
                ->build();
        });

        // 2. Привязываем интерфейс клиента к синглтону
        $this->app->bind(ClientInterface::class, Client::class);

        // 3. Привязываем интерфейс поиска к нашей реализации
        $this->app->bind(
            TaskSearchInterface::class,
            ElasticTaskSearchRepository::class
        );
    }


    public function boot(): void
    {
        //
    }
}
