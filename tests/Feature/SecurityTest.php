<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_csrf_protection_is_configured_and_forms_include_tokens(): void
    {
        $webMiddleware = app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web'];
        $this->assertContains(ValidateCsrfToken::class, $webMiddleware);

        $this->get('/login')
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="csrf-token"', false);
    }

    public function test_output_is_escaped_to_prevent_xss(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge([
            'title' => '<script>alert("title-xss")</script> Challenge',
            'is_active' => true,
        ]);

        $this->actingAs($member)->get('/challenges')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;title-xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("title-xss")</script>', false);

        $payload = '<img src=x onerror=alert("comment-xss")>';

        $this->actingAs($member)->post("/challenges/{$challenge->id}/comments", [
            'body' => $payload,
        ])->assertRedirect();

        $this->actingAs($member)->get('/challenges/'.$challenge->slug)
            ->assertOk()
            ->assertSee('&lt;img src=x onerror=alert(&quot;comment-xss&quot;)&gt;', false)
            ->assertDontSee($payload, false);
    }

    public function test_sql_injection_payloads_do_not_bypass_queries_or_authentication(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER, [
            'email' => 'sqlsafe@example.com',
            'password' => Hash::make('Password123!'),
        ]);
        $this->makeChallenge(['title' => 'Protected Challenge']);

        $this->from('/login')->post('/login', [
            'email' => "' OR '1'='1' --",
            'password' => "' OR '1'='1' --",
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($member)->get('/challenges/' . rawurlencode("' OR '1'='1"))->assertNotFound();

        $this->actingAs($member)->get('/challenges?category=' . rawurlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertDontSee('Protected Challenge');
    }

    public function test_security_headers_are_applied_to_responses(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    public function test_session_id_is_regenerated_after_login(): void
    {
        $user = $this->makeUser(User::ROLE_MEMBER, [
            'email' => 'session@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', [
            'email' => 'session@example.com',
            'password' => 'Password123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_password_reset_tokens_are_hashed_in_database(): void
    {
        $user = $this->makeUser(User::ROLE_MEMBER, ['email' => 'token@example.com']);
        $token = Password::createToken($user);

        $row = \Illuminate\Support\Facades\DB::table('password_reset_tokens')
            ->where('email', 'token@example.com')
            ->first();

        $this->assertNotNull($row);
        $this->assertNotSame($token, $row->token);
        $this->assertTrue(Hash::check($token, $row->token));
    }
}
