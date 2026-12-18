<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controllers;

use App\Application\Auth\Actions\SocialAuthAction;
use Illuminate\Http\JsonResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;

final class SocialAuthController
{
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
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ошибка авторизации через ' . ucfirst($provider),
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 400);
        }
    }

    /**
     * @return AbstractProvider
     */
    private function getDriver(string $provider): AbstractProvider
    {
        $allowedProviders = ['vk', 'google', 'yandex'];

        if (!in_array($provider, $allowedProviders, true)) {
            abort(400, 'Провайдер не поддерживается');
        }

        /** @var AbstractProvider $driver */
        $driver = Socialite::driver($provider);

        return $driver;
    }
}
