<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

trait HasAuthenticatedUser
{
    private function getAuthenticatedUser(Request $request): User
    {
        $user = $request->user();

        if (!$user instanceof User) {
            abort(401, 'Не авторизован');
        }

        return $user;
    }
}
