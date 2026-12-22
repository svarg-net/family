<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Auth\Actions\SocialAuthAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

final readonly class SocialAuthController
{
    private const array ALLOWED_PROVIDERS = ['vk', 'google', 'yandex'];

    public function __construct(
        private SocialAuthAction $socialAuthAction
    ) {}

    /**
     * Редирект на страницу авторизации провайдера
     */
    public function redirect(string $provider): RedirectResponse
    {
        return $this->getDriver($provider)->stateless()->redirect();
    }

    /**
     * Callback от провайдера после авторизации
     */
    public function callback(string $provider): JsonResponse
    {
        try {
            $socialUser = $this->getDriver($provider)->stateless()->user();

            $result = $this->socialAuthAction->execute($provider, $socialUser);

            return response()->json([
                'user' => [
                    'id' => $result['user']->id,
                    'name' => $result['user']->name,
                    'email' => $result['user']->email,
                ],
                'token' => $result['token'],
            ], 200);
        } catch (Throwable $e) {
            Log::warning('OAuth authentication failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка авторизации через ' . ucfirst($provider),
            ], 400);
        }
    }

    private function getDriver(string $provider): AbstractProvider
    {
        if (!in_array($provider, self::ALLOWED_PROVIDERS, true)) {
            abort(400, 'Провайдер не поддерживается');
        }

        /** @var AbstractProvider $driver */
        $driver = Socialite::driver($provider);

        return $driver;
    }
}
