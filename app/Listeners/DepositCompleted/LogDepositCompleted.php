<?php

namespace App\Listeners\DepositCompleted;

use Illuminate\Support\Facades\Log;

class LogDepositCompleted
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Depósito realizado', [
            'hash' => $event->user->hash,
            'amount' => $event->amount,
        ]);
    }
}
