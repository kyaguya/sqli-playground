<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_can_register_and_password_is_hashed(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Participant',
            'email' => 'participant@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'participant@example.com')->firstOrFail();
        $this->assertSame('New Participant', $user->name);
        $this->assertSame(User::ROLE_MEMBER, $user->role);
        $this->assertNotSame('Password123!', $user->password);
        $this->assertTrue(Hash::check('Password123!', $user->password));
    }

    public function test_registration_requires_unique_email_and_confirmed_password(): void
    {
        $this->makeUser(User::ROLE_MEMBER, ['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Duplicate',
            'email' => 'taken@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Different123!',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = $this->makeUser(User::ROLE_MEMBER, [
            'email' => 'login@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->makeUser(User::ROLE_MEMBER, [
            'email' => 'login@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        foreach (['/dashboard', '/challenges', '/leaderboard', '/profile', '/admin'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_password_reset_link_can_be_requested_and_password_can_be_reset(): void
    {
        Notification::fake();

        $user = $this->makeUser(User::ROLE_MEMBER, ['email' => 'reset@example.com']);

        $this->post('/forgot-password', ['email' => 'reset@example.com'])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword456!', $user->password));
    }

    public function test_login_is_rate_limited(): void
    {
        $this->makeUser(User::ROLE_MEMBER, [
            'email' => 'throttle@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'throttle@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
