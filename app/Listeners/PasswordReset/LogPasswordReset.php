<?php

namespace App\Listeners\PasswordReset;

use Illuminate\Support\Facades\Log;

class LogPasswordReset
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Senha redefinida', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
