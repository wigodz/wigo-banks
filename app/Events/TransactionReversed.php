<?php

namespace App\Events;

use App\Models\FinancialStatement;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TransactionReversed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly FinancialStatement $statement,
    ) {}
}
