<?php

namespace App\Services;

use App\Events\PasswordReset;
use App\Events\PasswordResetCodeRequested;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    private const CODE_TTL_MINUTES = 10;

    public function __construct(
        private readonly UserService $userService,
    ) {}

    public function requestReset(string $email): void
    {
        $user = $this->userService->findOneWhere(['email' => $email]);

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Não encontramos uma conta com esse e-mail.',
            ]);
        }

        $this->sendResetCode($user);

        session(['password_reset.user_id' => $user->id]);
    }

    public function sendResetCode(User $user): void
    {
        $code = Str::upper(Str::random(6));

        Cache::put(
            $this->resetCacheKey($user),
            Hash::make($code),
            now()->addMinutes(self::CODE_TTL_MINUTES),
        );

        event(new PasswordResetCodeRequested($user, $code));
    }

    public function hasPendingReset(): bool
    {
        return session()->has('password_reset.user_id');
    }

    public function isVerified(): bool
    {
        return session('password_reset.verified') === true;
    }

    public function confirmCode(string $code): void
    {
        $user = $this->pendingUser();

        $hashed = Cache::get($this->resetCacheKey($user));

        if (! $hashed || ! Hash::check($code, $hashed)) {
            throw ValidationException::withMessages([
                'code' => 'O código informado é inválido ou expirou.',
            ]);
        }

        Cache::forget($this->resetCacheKey($user));

        session(['password_reset.verified' => true]);
    }

    public function resetPassword(string $password): User
    {
        if (! $this->isVerified()) {
            throw ValidationException::withMessages([
                'password' => 'Confirme o código enviado para o seu e-mail antes de redefinir a senha.',
            ]);
        }

        $user = $this->pendingUser();

        $this->userService->update($user->id, [
            'password' => Hash::make($password),
        ]);

        $this->clear();

        event(new PasswordReset($user));

        return $user;
    }

    public function clear(): void
    {
        session()->forget(['password_reset.user_id', 'password_reset.verified']);
    }

    private function pendingUser(): User
    {
        return User::findOrFail(session('password_reset.user_id'));
    }

    private function resetCacheKey(User $user): string
    {
        return "password-reset-code:{$user->id}";
    }
}
