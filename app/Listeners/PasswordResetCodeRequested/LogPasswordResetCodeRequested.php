<?php

namespace App\Listeners\PasswordResetCodeRequested;

use Illuminate\Support\Facades\Log;

class LogPasswordResetCodeRequested
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Código de recuperação de senha solicitado', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
