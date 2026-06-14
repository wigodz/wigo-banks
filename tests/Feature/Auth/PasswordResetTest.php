<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_sends_reset_code_and_redirects_to_verify(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('password.verify'));

        Notification::assertSentTo($user, PasswordResetCodeNotification::class);
        $this->assertTrue(Cache::has("password-reset-code:{$user->id}"));
    }

    public function test_request_with_unknown_email_returns_error_and_sends_nothing(): void
    {
        Notification::fake();

        $response = $this->post(route('password.email'), [
            'email' => 'unknown@example.com',
        ]);

        $response->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public function test_verify_screen_redirects_without_pending_reset(): void
    {
        $response = $this->get(route('password.verify'));

        $response->assertRedirect(route('password.request'));
    }

    public function test_user_can_confirm_with_valid_code_and_reach_create_screen(): void
    {
        $user = User::factory()->create();
        $code = 'ABC123';

        $this->withSession(['password_reset.user_id' => $user->id]);
        Cache::put("password-reset-code:{$user->id}", Hash::make($code), now()->addMinutes(10));

        $response = $this->post(route('password.confirm'), ['code' => $code]);

        $response->assertRedirect(route('password.create'));
        $this->assertTrue(session('password_reset.verified'));
        $this->assertFalse(Cache::has("password-reset-code:{$user->id}"));
    }

    public function test_user_cannot_confirm_with_invalid_code(): void
    {
        $user = User::factory()->create();

        $this->withSession(['password_reset.user_id' => $user->id]);
        Cache::put("password-reset-code:{$user->id}", Hash::make('ABC123'), now()->addMinutes(10));

        $response = $this->post(route('password.confirm'), ['code' => 'WRONG1']);

        $response->assertSessionHasErrors('code');
    }

    public function test_create_screen_redirects_when_not_verified(): void
    {
        $user = User::factory()->create();

        $this->withSession(['password_reset.user_id' => $user->id]);

        $response = $this->get(route('password.create'));

        $response->assertRedirect(route('password.request'));
    }

    public function test_user_can_update_password_after_verification(): void
    {
        $user = User::factory()->create();

        $this->withSession([
            'password_reset.user_id' => $user->id,
            'password_reset.verified' => true,
        ]);

        $response = $this->post(route('password.update'), [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertFalse(session()->has('password_reset.user_id'));
        $this->assertFalse(session()->has('password_reset.verified'));
    }

    public function test_user_cannot_update_password_without_verification(): void
    {
        $user = User::factory()->create();

        $this->withSession(['password_reset.user_id' => $user->id]);

        $response = $this->post(route('password.update'), [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect(route('password.request'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
