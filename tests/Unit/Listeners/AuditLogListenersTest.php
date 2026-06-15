<?php

namespace Tests\Unit\Listeners;

use App\Enums\MovementType;
use App\Enums\OperationType;
use App\Events\DepositCompleted;
use App\Events\TransactionReversed;
use App\Events\TransferReceived;
use App\Events\UserLoggedIn;
use App\Events\WithdrawalCompleted;
use App\Listeners\DepositCompleted\LogDepositCompleted;
use App\Listeners\TransactionReversed\LogTransactionReversed;
use App\Listeners\TransferReceived\LogTransferReceived;
use App\Listeners\UserLoggedIn\LogUserLoggedIn;
use App\Listeners\WithdrawalCompleted\LogWithdrawalCompleted;
use App\Models\FinancialStatement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuditLogListenersTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_login_to_the_audit_channel(): void
    {
        $user = User::factory()->create();

        Log::shouldReceive('channel')->once()->with('audit')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Login realizado', [
            'hash' => $user->hash,
            'email' => $user->email,
        ]);

        (new LogUserLoggedIn)->handle(new UserLoggedIn($user));
    }

    public function test_logs_deposit_to_the_audit_channel(): void
    {
        $user = User::factory()->create();

        Log::shouldReceive('channel')->once()->with('audit')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Depósito realizado', [
            'hash' => $user->hash,
            'amount' => 500,
        ]);

        (new LogDepositCompleted)->handle(new DepositCompleted($user, 500));
    }

    public function test_logs_transfer_to_the_audit_channel(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        Log::shouldReceive('channel')->once()->with('audit')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Transferência realizada', [
            'sender_hash' => $sender->hash,
            'recipient_hash' => $recipient->hash,
            'amount' => 250,
        ]);

        (new LogTransferReceived)->handle(new TransferReceived($recipient, $sender, 250));
    }

    public function test_logs_withdrawal_to_the_audit_channel(): void
    {
        $user = User::factory()->create();

        Log::shouldReceive('channel')->once()->with('audit')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Saque realizado', [
            'hash' => $user->hash,
            'amount' => 700,
        ]);

        (new LogWithdrawalCompleted)->handle(new WithdrawalCompleted($user, 700));
    }

    public function test_logs_reversal_to_the_audit_channel(): void
    {
        $user = User::factory()->create();

        $statement = FinancialStatement::factory()->create([
            'requester_id' => $user->id,
            'receiver_id' => $user->id,
            'operation_type' => OperationType::Deposit,
            'type' => MovementType::Positive,
            'amount' => 900,
        ]);

        Log::shouldReceive('channel')->once()->with('audit')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Transação revertida', [
            'hash' => $user->hash,
            'statement_hash' => $statement->hash,
            'amount' => 900,
        ]);

        (new LogTransactionReversed)->handle(new TransactionReversed($user, $statement));
    }
}
