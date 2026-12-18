<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_admin_area(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        foreach (['/admin', '/admin/users', '/admin/challenges', '/admin/submissions', '/admin/audit-logs', '/admin/announcements'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_member_and_mentor_cannot_access_admin_area(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $mentor = $this->makeUser(User::ROLE_MENTOR);

        foreach (['/admin', '/admin/users', '/admin/challenges', '/admin/submissions', '/admin/audit-logs'] as $uri) {
            $this->actingAs($member)->get($uri)->assertForbidden();
            $this->actingAs($mentor)->get($uri)->assertForbidden();
        }
    }

    public function test_member_cannot_manage_challenges_or_change_roles(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $other = $this->makeUser(User::ROLE_MEMBER);

        $challenge = $this->makeChallenge();

        $this->actingAs($member)->get('/admin/challenges/create')->assertForbidden();
        $this->actingAs($member)->post('/admin/challenges', [
            'title' => 'Injected Challenge',
            'slug' => 'injected-challenge',
            'category' => 'Testing',
            'difficulty' => 'beginner',
            'description' => 'Nope',
            'instructions' => 'Nope',
            'points' => 10,
            'flag' => 'flag{nope}',
        ])->assertForbidden();
        $this->actingAs($member)->put("/admin/challenges/{$challenge->id}", [
            'title' => 'Hacked',
        ])->assertForbidden();
        $this->actingAs($member)->delete("/admin/challenges/{$challenge->id}")->assertForbidden();
        $this->actingAs($member)->patch("/admin/users/{$other->id}/role", ['role' => 'admin'])->assertForbidden();

        $this->assertDatabaseMissing('challenges', ['slug' => 'injected-challenge']);
        $this->assertSame(User::ROLE_MEMBER, $other->fresh()->role);
    }

    public function test_mentor_can_access_mentor_area_and_preview_inactive_challenge_but_member_cannot(): void
    {
        $mentor = $this->makeUser(User::ROLE_MENTOR);
        $member = $this->makeUser(User::ROLE_MEMBER);
        $draft = $this->makeChallenge(['is_active' => false, 'slug' => 'draft-challenge']);

        $this->actingAs($mentor)->get('/mentor')->assertOk();
        $this->actingAs($member)->get('/mentor')->assertForbidden();

        $this->actingAs($mentor)->get('/challenges/'.$draft->slug)->assertOk();
        $this->actingAs($member)->get('/challenges/'.$draft->slug)->assertNotFound();
    }

    public function test_admin_can_update_user_role_but_not_demote_self(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $member = $this->makeUser(User::ROLE_MEMBER);

        $this->actingAs($admin)->patch("/admin/users/{$member->id}/role", ['role' => User::ROLE_MENTOR])
            ->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_MENTOR, $member->fresh()->role);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/role", ['role' => User::ROLE_MEMBER])
            ->assertSessionHasErrors('role');
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_role_middleware_blocks_unauthorized_direct_access(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);

        $this->actingAs($member)->get('/mentor')->assertForbidden();
        $this->actingAs($member)->get('/admin')->assertForbidden();
    }
}
