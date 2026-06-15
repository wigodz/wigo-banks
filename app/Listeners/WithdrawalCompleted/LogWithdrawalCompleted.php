<?php

namespace App\Listeners\WithdrawalCompleted;

use Illuminate\Support\Facades\Log;

class LogWithdrawalCompleted
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Saque realizado', [
            'hash' => $event->user->hash,
            'amount' => $event->amount,
        ]);
    }
}
