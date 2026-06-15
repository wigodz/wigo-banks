<?php

namespace App\Listeners\TwoFactorCodeRequested;

use Illuminate\Support\Facades\Log;

class LogTwoFactorCodeRequested
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Código de dois fatores solicitado', [
            'hash' => $event->user->hash,
            'email' => $event->user->email,
        ]);
    }
}
