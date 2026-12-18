<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\User;
use App\Services\FlagHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChallengeTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Brand New Challenge',
            'slug' => 'brand-new-challenge',
            'category' => 'Defense',
            'difficulty' => 'intermediate',
            'description' => 'Description of the new challenge.',
            'learning_objectives' => 'Objective one.',
            'instructions' => 'Follow the instructions carefully.',
            'educational_explanation' => 'How the vulnerability works.',
            'defensive_explanation' => 'How to defend against it.',
            'remediation_guidance' => 'How to fix it.',
            'points' => 35,
            'flag' => 'flag{brand_new_999}',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_challenge_listing_shows_only_active_challenges(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $active = $this->makeChallenge(['title' => 'Active Challenge Alpha', 'is_active' => true]);
        $inactive = $this->makeChallenge(['title' => 'Hidden Draft Beta', 'is_active' => false]);

        $this->actingAs($member)->get('/challenges')
            ->assertOk()
            ->assertSee($active->title)
            ->assertDontSee($inactive->title);
    }

    public function test_challenge_listing_can_be_filtered_by_difficulty(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $beginner = $this->makeChallenge(['title' => 'Beginner Challenge', 'difficulty' => 'beginner']);
        $advanced = $this->makeChallenge(['title' => 'Advanced Challenge', 'difficulty' => 'advanced']);

        $this->actingAs($member)->get('/challenges?difficulty=beginner')
            ->assertOk()
            ->assertSee($beginner->title)
            ->assertDontSee($advanced->title);
    }

    public function test_active_challenge_details_are_visible_to_participants(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge([
            'title' => 'Visible Challenge',
            'description' => 'Visible description text.',
            'instructions' => 'Visible instructions text.',
        ]);

        $this->actingAs($member)->get('/challenges/'.$challenge->slug)
            ->assertOk()
            ->assertSee('Visible Challenge')
            ->assertSee('Visible description text.')
            ->assertSee('Visible instructions text.')
            ->assertDontSee($challenge->flag_hash);
    }

    public function test_inactive_challenge_is_not_accessible_to_member(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $draft = $this->makeChallenge(['is_active' => false]);

        $this->actingAs($member)->get('/challenges/'.$draft->slug)->assertNotFound();
    }

    public function test_admin_can_create_challenge_and_flag_is_hashed(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $response = $this->actingAs($admin)->post('/admin/challenges', $this->validPayload());

        $response->assertRedirect(route('admin.challenges.index'));

        $challenge = Challenge::query()->where('slug', 'brand-new-challenge')->firstOrFail();
        $this->assertSame('Brand New Challenge', $challenge->title);
        $this->assertSame(35, $challenge->points);
        $this->assertTrue($challenge->is_active);
        $this->assertSame($admin->id, $challenge->created_by);

        $expectedHash = app(FlagHasher::class)->hash('flag{brand_new_999}');
        $this->assertSame($expectedHash, $challenge->flag_hash);
        $this->assertNotSame('flag{brand_new_999}', $challenge->flag_hash);
    }

    public function test_challenge_creation_validates_required_fields_and_unique_slug(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $this->makeChallenge(['slug' => 'existing-slug']);

        $this->actingAs($admin)->from('/admin/challenges/create')
            ->post('/admin/challenges', [
                'title' => '',
                'slug' => 'existing-slug',
                'category' => '',
                'difficulty' => 'impossible',
                'description' => '',
                'instructions' => '',
                'points' => 0,
                'flag' => '',
            ])
            ->assertRedirect('/admin/challenges/create')
            ->assertSessionHasErrors(['title', 'slug', 'category', 'difficulty', 'description', 'instructions', 'points', 'flag']);

        $this->actingAs($admin)->from('/admin/challenges/create')
            ->post('/admin/challenges', $this->validPayload(['slug' => 'existing-slug']))
            ->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_challenge_and_blank_flag_keeps_existing_hash(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $challenge = $this->makeChallenge(['flag' => 'flag{original_111}']);
        $originalHash = $challenge->flag_hash;

        $this->actingAs($admin)->put("/admin/challenges/{$challenge->id}", $this->validPayload([
            'title' => 'Updated Title',
            'slug' => $challenge->slug,
            'points' => 45,
            'flag' => '',
        ]))->assertRedirect(route('admin.challenges.index'));

        $challenge->refresh();
        $this->assertSame('Updated Title', $challenge->title);
        $this->assertSame(45, $challenge->points);
        $this->assertSame($originalHash, $challenge->flag_hash);

        $this->actingAs($admin)->put("/admin/challenges/{$challenge->id}", $this->validPayload([
            'title' => 'Updated Title',
            'slug' => $challenge->slug,
            'flag' => 'flag{replaced_222}',
        ]))->assertRedirect(route('admin.challenges.index'));

        $challenge->refresh();
        $this->assertSame(app(FlagHasher::class)->hash('flag{replaced_222}'), $challenge->flag_hash);
    }

    public function test_admin_can_publish_unpublish_and_delete_challenge(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge(['is_active' => false]);

        $this->actingAs($admin)->patch("/admin/challenges/{$challenge->id}/publish")->assertRedirect();
        $this->assertTrue($challenge->fresh()->is_active);
        $this->actingAs($member)->get('/challenges/'.$challenge->slug)->assertOk();

        $this->actingAs($admin)->patch("/admin/challenges/{$challenge->id}/unpublish")->assertRedirect();
        $this->assertFalse($challenge->fresh()->is_active);
        $this->actingAs($member)->get('/challenges/'.$challenge->slug)->assertNotFound();

        $this->actingAs($admin)->delete("/admin/challenges/{$challenge->id}")
            ->assertRedirect(route('admin.challenges.index'));
        $this->assertDatabaseMissing('challenges', ['id' => $challenge->id]);
    }

    public function test_flag_hash_is_hidden_from_model_serialization_and_admin_views(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $challenge = $this->makeChallenge(['flag' => 'flag{secret_value_777}']);

        $this->assertArrayNotHasKey('flag_hash', $challenge->toArray());
        $this->assertStringNotContainsString($challenge->flag_hash, json_encode($challenge));

        $this->actingAs($admin)->get("/admin/challenges/{$challenge->id}/edit")
            ->assertOk()
            ->assertDontSee($challenge->flag_hash)
            ->assertDontSee('flag{secret_value_777}');

        $this->actingAs($admin)->get('/admin/challenges')
            ->assertOk()
            ->assertDontSee($challenge->flag_hash);
    }

    public function test_admin_manages_hints_and_member_can_reveal_them(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge();

        $this->actingAs($member)->post("/admin/challenges/{$challenge->id}/hints", [
            'content' => 'A secret hint',
            'position' => 1,
        ])->assertForbidden();

        $this->actingAs($admin)->post("/admin/challenges/{$challenge->id}/hints", [
            'content' => 'A secret hint',
            'position' => 1,
        ])->assertRedirect();

        $hint = $challenge->hints()->firstOrFail();

        $this->actingAs($member)->get('/challenges/'.$challenge->slug)
            ->assertOk()
            ->assertDontSee('A secret hint');

        $this->actingAs($member)->post("/challenges/{$challenge->id}/hints/{$hint->id}/reveal")
            ->assertRedirect();

        $this->actingAs($member)->get('/challenges/'.$challenge->slug)
            ->assertOk()
            ->assertSee('A secret hint');

        $this->actingAs($admin)->delete("/admin/challenges/{$challenge->id}/hints/{$hint->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('hints', ['id' => $hint->id]);
    }

    public function test_member_can_post_and_delete_own_comment(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $other = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge();

        $this->actingAs($member)->post("/challenges/{$challenge->id}/comments", [
            'body' => 'Great learning exercise!',
        ])->assertRedirect();

        $discussion = $challenge->discussions()->firstOrFail();
        $this->assertSame('Great learning exercise!', $discussion->body);

        $this->actingAs($other)->delete("/comments/{$discussion->id}")->assertForbidden();
        $this->actingAs($member)->delete("/comments/{$discussion->id}")->assertRedirect();
        $this->assertDatabaseMissing('discussions', ['id' => $discussion->id]);
    }
}
