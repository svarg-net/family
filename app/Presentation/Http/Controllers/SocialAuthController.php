<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Auth\Actions\SocialAuthAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

final class SocialAuthController
{
    public function __construct(
        private SocialAuthAction $socialAuthAction
    ) {}

    /**
     * Редирект на страницу авторизации провайдера
     */
    public function redirect(string $provider): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $this->validateProvider($provider);

        return Socialite::driver($provider)->stateless()->redirect();
    }

    /**
     * Callback от провайдера после авторизации
     */
    public function callback(string $provider): JsonResponse
    {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();

            $result = $this->socialAuthAction->execute($provider, $socialUser);

            return response()->json([
                'user' => [
                    'id' => $result['user']->id,
                    'name' => $result['user']->name,
                    'email' => $result['user']->email,
                ],
                'token' => $result['token'],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ошибка авторизации через ' . ucfirst($provider),
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 400);
        }
    }

    private function validateProvider(string $provider): void
    {
        $allowedProviders = ['vk', 'google', 'yandex'];

        if (!in_array($provider, $allowedProviders, true)) {
            abort(400, 'Провайдер не поддерживается');
        }
    }
}
