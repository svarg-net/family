<?php

declare(strict_types=1);

namespace App\Application\Auth\Actions;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Переименовываем импорт, чтобы IDE не путал его с App\Models\User
use Laravel\Socialite\Contracts\User as SocialiteUserContract;

final class SocialAuthAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(string $provider, SocialiteUserContract $socialUser): array
    {
        // 1. Ищем существующую привязку (используем ::query() для подсказки IDE)
        $socialAccount = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $socialUser->getId())
            ->first();

        if ($socialAccount) {
            $user = $socialAccount->user;

            // Обновляем аватар, если он изменился
            if ($socialUser->getAvatar() && $socialAccount->avatar !== $socialUser->getAvatar()) {
                $socialAccount->update(['avatar' => $socialUser->getAvatar()]);
            }
        } else {
            // 2. Ищем пользователя по email (если провайдер его отдал)
            $user = $socialUser->getEmail()
                ? User::query()->where('email', $socialUser->getEmail())->first()
                : null;

            if (!$user) {
                // 3. Создаем нового пользователя (без email_verified_at, чтобы не триггерить guarded)
                $user = User::create([
                    'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User_' . Str::random(8),
                    'email' => $socialUser->getEmail(),
                    'password' => Hash::make(Str::random(32)), // Случайный пароль
                ]);

                // Явно подтверждаем email, обходя защиту массового назначения
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            // 4. Создаем привязку социального аккаунта
            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);
        }

        // 5. Создаем токен Sanctum
        $token = $user->createToken('social-auth-token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
