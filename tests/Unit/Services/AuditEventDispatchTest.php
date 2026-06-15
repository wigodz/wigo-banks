<?php

namespace Tests\Unit\Services;

use App\Enums\MovementType;
use App\Enums\OperationType;
use App\Events\PasswordReset;
use App\Events\TransactionReversed;
use App\Events\UserLoggedIn;
use App\Events\UserLoggedOut;
use App\Events\WithdrawalCodeRequested;
use App\Events\WithdrawalCompleted;
use App\Models\FinancialStatement;
use App\Models\User;
use App\Services\AuthService;
use App\Services\PasswordResetService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditEventDispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_two_factor_code_dispatches_user_logged_in(): void
    {
        Event::fake([UserLoggedIn::class]);

        $user = User::factory()->create();
        $code = 'ABC123';

        session(['auth.two_factor.user_id' => $user->id, 'auth.two_factor.remember' => false]);
        Cache::put("two-factor-code:{$user->id}", Hash::make($code), now()->addMinutes(5));

        app(AuthService::class)->confirmTwoFactorCode($code);

        Event::assertDispatched(UserLoggedIn::class, fn ($event) => $event->user->is($user));
    }

    public function test_logout_dispatches_user_logged_out(): void
    {
        Event::fake([UserLoggedOut::class]);

        $user = User::factory()->create();

        app(AuthService::class)->logout($user);

        Event::assertDispatched(UserLoggedOut::class, fn ($event) => $event->user->is($user));
    }

    public function test_reset_password_dispatches_password_reset(): void
    {
        Event::fake([PasswordReset::class]);

        $user = User::factory()->create();

        session(['password_reset.user_id' => $user->id, 'password_reset.verified' => true]);

        app(PasswordResetService::class)->resetPassword('new-password-123');

        Event::assertDispatched(PasswordReset::class, fn ($event) => $event->user->is($user));
    }

    public function test_confirm_withdrawal_dispatches_withdrawal_completed(): void
    {
        Event::fake([WithdrawalCodeRequested::class, WithdrawalCompleted::class]);

        $user = User::factory()->create();

        FinancialStatement::factory()->create([
            'requester_id' => $user->id,
            'receiver_id' => $user->id,
            'operation_type' => OperationType::Deposit,
            'type' => MovementType::Positive,
            'amount' => 1000,
        ]);

        $service = app(WalletService::class);
        $service->requestWithdrawal($user, 400);

        $code = '';
        Event::assertDispatched(WithdrawalCodeRequested::class, function ($event) use (&$code) {
            $code = $event->code;

            return true;
        });

        $service->confirmWithdrawal($user, $code);

        Event::assertDispatched(WithdrawalCompleted::class, fn ($event) => $event->user->is($user) && $event->amount === 400);
    }

    public function test_reverse_dispatches_transaction_reversed(): void
    {
        Event::fake([TransactionReversed::class]);

        $user = User::factory()->create();

        $deposit = FinancialStatement::factory()->create([
            'requester_id' => $user->id,
            'receiver_id' => $user->id,
            'operation_type' => OperationType::Deposit,
            'type' => MovementType::Positive,
            'amount' => 1000,
        ]);

        app(WalletService::class)->reverse($user, $deposit->hash);

        Event::assertDispatched(TransactionReversed::class, fn ($event) => $event->user->is($user) && $event->statement->is($deposit));
    }
}
