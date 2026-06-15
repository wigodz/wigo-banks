<?php

namespace App\Listeners\WithdrawalCodeRequested;

use Illuminate\Support\Facades\Log;

class LogWithdrawalCodeRequested
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Código de saque solicitado', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
