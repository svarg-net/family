<?php

declare(strict_types=1);

namespace App\Application\Budget\Actions;

use App\Application\Budget\DTOs\BudgetCategoryStatusData;
use App\Domain\ExpenseCategory\Contracts\ExpenseCategoryRepositoryInterface;
use App\Models\ExpenseCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final readonly class GetBudgetStatusAction
{
    public function __construct(
        private ExpenseCategoryRepositoryInterface $expenseCategoryRepository
    ) {}

    /**
     * @return Collection<int, BudgetCategoryStatusData>
     */
    public function execute(User $user, int $month, int $year): Collection
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        $categories = $this->expenseCategoryRepository->getForUser($user->id, null, true);

        return $categories->map(function (ExpenseCategory $category) use ($user, $startDate, $endDate): BudgetCategoryStatusData {
            $spent = Transaction::where('user_id', $user->id)
                ->where('expense_category_id', $category->id)
                ->where('type', 'expense')
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->sum('amount');

            $budget = (float) ($category->monthly_budget ?? 0);
            $spentFloat = (float) $spent;
            $remaining = (float) max(0.0, $budget - $spentFloat);
            $percentage = $budget > 0 ? round(($spentFloat / $budget) * 100, 2) : 0.0;

            return new BudgetCategoryStatusData(
                categoryId: $category->id,
                name: $category->name,
                icon: $category->icon,
                color: $category->color,
                budget: $budget,
                spent: $spentFloat,
                remaining: $remaining,
                percentage: $percentage,
                isOverBudget: $spentFloat > $budget,
            );
        })->values();
    }
}
