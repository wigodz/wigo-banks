<?php

namespace App\Providers;

use App\Events\DepositCompleted;
use App\Events\PasswordReset;
use App\Events\PasswordResetCodeRequested;
use App\Events\TransactionReversed;
use App\Events\TransferReceived;
use App\Events\TwoFactorCodeRequested;
use App\Events\UserCreated;
use App\Events\UserLoggedIn;
use App\Events\UserLoggedOut;
use App\Events\WithdrawalCodeRequested;
use App\Events\WithdrawalCompleted;
use App\Listeners\DepositCompleted\LogDepositCompleted;
use App\Listeners\DepositCompleted\SendDepositCompletedNotification;
use App\Listeners\PasswordReset\LogPasswordReset;
use App\Listeners\PasswordResetCodeRequested\LogPasswordResetCodeRequested;
use App\Listeners\PasswordResetCodeRequested\SendPasswordResetCodeNotification;
use App\Listeners\TransactionReversed\LogTransactionReversed;
use App\Listeners\TransferReceived\LogTransferReceived;
use App\Listeners\TransferReceived\SendTransferReceivedNotification;
use App\Listeners\TwoFactorCodeRequested\LogTwoFactorCodeRequested;
use App\Listeners\TwoFactorCodeRequested\SendTwoFactorCodeNotification;
use App\Listeners\UserCreated\LogUserCreated;
use App\Listeners\UserCreated\SendWelcomeNotification;
use App\Listeners\UserLoggedIn\LogUserLoggedIn;
use App\Listeners\UserLoggedOut\LogUserLoggedOut;
use App\Listeners\WithdrawalCodeRequested\LogWithdrawalCodeRequested;
use App\Listeners\WithdrawalCodeRequested\SendWithdrawalCodeNotification;
use App\Listeners\WithdrawalCompleted\LogWithdrawalCompleted;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        UserCreated::class => [
            LogUserCreated::class,
            SendWelcomeNotification::class,
        ],

        UserLoggedIn::class => [
            LogUserLoggedIn::class,
        ],

        UserLoggedOut::class => [
            LogUserLoggedOut::class,
        ],

        TwoFactorCodeRequested::class => [
            LogTwoFactorCodeRequested::class,
            SendTwoFactorCodeNotification::class,
        ],

        PasswordResetCodeRequested::class => [
            LogPasswordResetCodeRequested::class,
            SendPasswordResetCodeNotification::class,
        ],

        PasswordReset::class => [
            LogPasswordReset::class,
        ],

        DepositCompleted::class => [
            LogDepositCompleted::class,
            SendDepositCompletedNotification::class,
        ],

        TransferReceived::class => [
            LogTransferReceived::class,
            SendTransferReceivedNotification::class,
        ],

        WithdrawalCodeRequested::class => [
            LogWithdrawalCodeRequested::class,
            SendWithdrawalCodeNotification::class,
        ],

        WithdrawalCompleted::class => [
            LogWithdrawalCompleted::class,
        ],

        TransactionReversed::class => [
            LogTransactionReversed::class,
        ],
    ];
}
