<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Кто сейчас вошёл в систему. Без входа вернётся null.
     */
    public function show(): JsonResponse
    {
        return $this->userResponse(Auth::user());
    }

    public function store(LoginRequest $request): JsonResponse
    {
        $attemptsKey = 'login:'.$request->ip();

        $this->checkAttempts($attemptsKey);

        $isLoggedIn = Auth::attempt([
            ...$request->validated(),
            'is_active' => true,
        ], remember: true);

        if (! $isLoggedIn) {
            RateLimiter::hit($attemptsKey);

            throw ValidationException::withMessages([
                'login' => 'Неверный логин или пароль.',
            ]);
        }

        RateLimiter::clear($attemptsKey);
        $request->session()->regenerate();

        return $this->userResponse(Auth::user());
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->userResponse(null);
    }

    /**
     * Защита от подбора пароля: после пяти ошибок нужно подождать.
     */
    private function checkAttempts(string $key): void
    {
        if (! RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'login' => "Слишком много попыток. Подождите {$seconds} сек.",
        ]);
    }

    private function userResponse(?User $user): JsonResponse
    {
        return response()->json([
            'data' => $user?->is_active ? new UserResource($user) : null,
        ]);
    }
}
