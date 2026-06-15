<?php

namespace App\Listeners\TransactionReversed;

use Illuminate\Support\Facades\Log;

class LogTransactionReversed
{
    public function handle($event): void
    {
        Log::channel('audit')->info('Transação revertida', [
            'hash' => $event->user->hash,
            'statement_hash' => $event->statement->hash,
            'amount' => $event->statement->amount,
        ]);
    }
}
