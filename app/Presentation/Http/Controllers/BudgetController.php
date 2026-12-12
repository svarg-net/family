<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Budget\Actions\GetBudgetStatusAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final readonly class BudgetController
{
    public function __construct(
        private GetBudgetStatusAction $getStatusAction
    ) {}

    /**
     * GET /api/budgets/status?month=12&year=2026
     */
    public function status(Request $request): JsonResponse
    {
        $currentDate = Carbon::now();

        $month = (int) $request->query('month', $currentDate->month);
        $year = (int) $request->query('year', $currentDate->year);

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return response()->json(['message' => 'Некорректный месяц или год'], 400);
        }

        $status = $this->getStatusAction->execute($request->user(), $month, $year);

        return response()->json([
            'month' => $month,
            'year' => $year,
            'data' => $status,
        ], 200);
    }
}
