<?php

namespace Tests\Unit\Services;

use App\Events\PasswordResetCodeRequested;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PasswordResetServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_reset_throws_validation_exception_for_unknown_email(): void
    {
        $this->expectException(ValidationException::class);

        app(PasswordResetService::class)->requestReset('unknown@example.com');
    }

    public function test_request_reset_dispatches_code_event_and_stores_pending_session(): void
    {
        Event::fake();

        $user = User::factory()->create();

        app(PasswordResetService::class)->requestReset($user->email);

        Event::assertDispatched(PasswordResetCodeRequested::class, fn ($event) => $event->user->is($user));

        $this->assertSame($user->id, session('password_reset.user_id'));
        $this->assertTrue(Cache::has("password-reset-code:{$user->id}"));
    }

    public function test_confirm_code_marks_session_verified_and_clears_cache(): void
    {
        $user = User::factory()->create();
        $code = 'ABC123';

        session(['password_reset.user_id' => $user->id]);
        Cache::put("password-reset-code:{$user->id}", Hash::make($code), now()->addMinutes(10));

        app(PasswordResetService::class)->confirmCode($code);

        $this->assertTrue(session('password_reset.verified'));
        $this->assertFalse(Cache::has("password-reset-code:{$user->id}"));
    }

    public function test_confirm_code_throws_validation_exception_for_invalid_code(): void
    {
        $user = User::factory()->create();

        session(['password_reset.user_id' => $user->id]);
        Cache::put("password-reset-code:{$user->id}", Hash::make('ABC123'), now()->addMinutes(10));

        $this->expectException(ValidationException::class);

        app(PasswordResetService::class)->confirmCode('WRONG1');
    }

    public function test_confirm_code_throws_validation_exception_when_expired(): void
    {
        $user = User::factory()->create();

        session(['password_reset.user_id' => $user->id]);

        $this->expectException(ValidationException::class);

        app(PasswordResetService::class)->confirmCode('ABC123');
    }

    public function test_reset_password_updates_user_and_clears_session(): void
    {
        $user = User::factory()->create();

        session([
            'password_reset.user_id' => $user->id,
            'password_reset.verified' => true,
        ]);

        app(PasswordResetService::class)->resetPassword('new-password-123');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertFalse(session()->has('password_reset.user_id'));
        $this->assertFalse(session()->has('password_reset.verified'));
    }

    public function test_reset_password_throws_validation_exception_when_not_verified(): void
    {
        $user = User::factory()->create();

        session(['password_reset.user_id' => $user->id]);

        $this->expectException(ValidationException::class);

        app(PasswordResetService::class)->resetPassword('new-password-123');
    }
}
