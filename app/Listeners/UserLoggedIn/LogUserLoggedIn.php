<?php

namespace App\Listeners\UserLoggedIn;

use Illuminate\Support\Facades\Log;

class LogUserLoggedIn
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Login realizado', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
