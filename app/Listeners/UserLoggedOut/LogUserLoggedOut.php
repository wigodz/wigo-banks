<?php

namespace App\Listeners\UserLoggedOut;

use Illuminate\Support\Facades\Log;

class LogUserLoggedOut
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Logout realizado', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
