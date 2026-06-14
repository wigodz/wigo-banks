<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\PasswordResetCodeRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {}

    public function request(): Response
    {
        return Inertia::render('auth/ForgotPassword');
    }

    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        $this->passwordResetService->requestReset($request->validated('email'));

        return to_route('password.verify');
    }

    public function verify(): Response|RedirectResponse
    {
        if (! $this->passwordResetService->hasPendingReset()) {
            return to_route('password.request');
        }

        return Inertia::render('auth/PasswordResetCode');
    }

    public function confirm(PasswordResetCodeRequest $request): RedirectResponse
    {
        if (! $this->passwordResetService->hasPendingReset()) {
            return to_route('password.request');
        }

        $this->passwordResetService->confirmCode($request->validated('code'));

        return to_route('password.create');
    }

    public function create(): Response|RedirectResponse
    {
        if (! $this->passwordResetService->isVerified()) {
            return to_route('password.request');
        }

        return Inertia::render('auth/ResetPassword');
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        if (! $this->passwordResetService->isVerified()) {
            return to_route('password.request');
        }

        $this->passwordResetService->resetPassword($request->validated('password'));

        return to_route('login');
    }
}
