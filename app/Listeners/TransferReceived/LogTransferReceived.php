<?php

namespace App\Listeners\TransferReceived;

use Illuminate\Support\Facades\Log;

class LogTransferReceived
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Transferência realizada', [
            'sender_hash' => $event->sender->hash,
            'recipient_hash' => $event->recipient->hash,
            'amount' => $event->amount,
        ]);
    }
}
