<?php

namespace App\Listeners\PasswordResetCodeRequested;

use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendPasswordResetCodeNotification implements ShouldQueue
{
    public string $queue = 'login';

    public function handle($event): void
    {
        $event->user->notify(new PasswordResetCodeNotification($event->code));
    }
}
