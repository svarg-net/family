<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Budget\Actions\GetBudgetStatusAction;
use App\Presentation\Http\Controllers\Concerns\HasAuthenticatedUser;
use App\Presentation\Http\Resources\BudgetStatusResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final readonly class BudgetController
{
    use HasAuthenticatedUser;

    public function __construct(
        private GetBudgetStatusAction $getStatusAction
    ) {
    }

    /**
     * Получить статус бюджетов по категориям за выбранный месяц
     *
     * @queryParam month int Месяц (1–12). По умолчанию — текущий. Example: 12
     * @queryParam year int Год (2000–2100). По умолчанию — текущий. Example: 2026
     */
    public function status(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        $currentDate = Carbon::now();

        $month = (int) $request->query('month', (string) $currentDate->month);
        $year = (int) $request->query('year', (string) $currentDate->year);

        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return response()->json(['message' => 'Некорректный месяц или год'], 400);
        }

        $status = $this->getStatusAction->execute($user, $month, $year);

        return response()->json([
            'month' => $month,
            'year' => $year,
            'data' => BudgetStatusResource::collection($status),
        ], 200);
    }
}
