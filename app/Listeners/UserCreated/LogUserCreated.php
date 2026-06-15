<?php

namespace App\Listeners\UserCreated;

use Illuminate\Support\Facades\Log;

class LogUserCreated
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Usuário criado', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
