<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Progress;
use App\Models\Submission;
use App\Models\User;
use App\Services\FlagHasher;
use App\Services\SubmissionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_correct_flag_awards_points_and_creates_progress(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge(['points' => 40, 'flag' => 'flag{correct_one}']);

        $response = $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{correct_one}',
        ]);

        $response->assertRedirect('/challenges/'.$challenge->slug);
        $response->assertSessionHas('submission_result.correct', true);
        $response->assertSessionHas('submission_result.points', 40);
        $response->assertSessionHas('submission_result.status', 'correct');

        $this->assertDatabaseHas('progress', [
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'points_awarded' => 40,
        ]);
        $this->assertNotNull(Progress::query()->first()->completed_at);

        $this->assertDatabaseHas('submissions', [
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'is_correct' => true,
            'points_awarded' => 40,
        ]);
        $this->assertSame(40, $member->totalPoints());
    }

    public function test_incorrect_flag_is_recorded_without_points(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge(['points' => 40, 'flag' => 'flag{correct_one}']);

        $response = $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{wrong_one}',
        ]);

        $response->assertRedirect('/challenges/'.$challenge->slug);
        $response->assertSessionHas('submission_result.status', 'incorrect');
        $response->assertSessionHas('submission_result.points', 0);

        $this->assertDatabaseHas('submissions', [
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'is_correct' => false,
            'points_awarded' => 0,
        ]);
        $this->assertDatabaseCount('progress', 0);
        $this->assertSame(0, $member->totalPoints());
    }

    public function test_duplicate_correct_submission_does_not_award_additional_points(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge(['points' => 40, 'flag' => 'flag{correct_one}']);

        $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{correct_one}',
        ])->assertSessionHas('submission_result.status', 'correct');

        $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{correct_one}',
        ])->assertSessionHas('submission_result.status', 'duplicate')
            ->assertSessionHas('submission_result.points', 0);

        $this->assertDatabaseCount('progress', 1);
        $this->assertSame(40, $member->totalPoints());

        $submissions = Submission::query()->where('user_id', $member->id)->get();
        $this->assertCount(2, $submissions);
        $this->assertSame(40, $submissions->sum('points_awarded'));
    }

    public function test_inactive_challenge_rejects_submission_without_recording_reward(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge(['is_active' => false, 'flag' => 'flag{correct_one}']);

        $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{correct_one}',
        ])->assertSessionHas('submission_result.status', 'inactive');

        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('progress', 0);

        $result = app(SubmissionService::class)->submit($member, $challenge, 'flag{correct_one}');
        $this->assertSame('inactive', $result['status']);
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_submitted_flag_is_stored_as_hash_and_hashes_are_hidden(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $admin = $this->makeUser(User::ROLE_ADMIN);
        $challenge = $this->makeChallenge(['flag' => 'flag{hidden_hash_test}']);

        $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{hidden_hash_test}',
        ]);

        $submission = Submission::query()->firstOrFail();
        $expectedHash = app(FlagHasher::class)->hash('flag{hidden_hash_test}');

        $this->assertSame($expectedHash, $submission->flag_hash);
        $this->assertNotSame('flag{hidden_hash_test}', $submission->flag_hash);
        $this->assertArrayNotHasKey('flag_hash', $submission->toArray());

        $this->actingAs($member)->get('/challenges/'.$challenge->slug)
            ->assertDontSee($challenge->flag_hash)
            ->assertDontSee($expectedHash);

        $this->actingAs($admin)->get('/admin/submissions')
            ->assertOk()
            ->assertDontSee($challenge->flag_hash)
            ->assertDontSee($expectedHash)
            ->assertDontSee('flag{hidden_hash_test}');
    }

    public function test_progress_unique_constraint_prevents_duplicate_records(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge();

        Progress::query()->create([
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'points_awarded' => 25,
            'completed_at' => now(),
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Progress::query()->create([
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'points_awarded' => 25,
            'completed_at' => now(),
        ]);
    }

    public function test_submission_is_rate_limited(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge(['flag' => 'flag{correct_one}']);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
                'flag' => 'flag{incorrect}',
            ])->assertRedirect();
        }

        $this->actingAs($member)->post("/challenges/{$challenge->id}/submit", [
            'flag' => 'flag{incorrect}',
        ])->assertStatus(429);
    }

    public function test_flag_submission_requires_flag_value(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge();

        $this->actingAs($member)->from('/challenges/'.$challenge->slug)
            ->post("/challenges/{$challenge->id}/submit", ['flag' => ''])
            ->assertRedirect('/challenges/'.$challenge->slug)
            ->assertSessionHasErrors('flag');

        $this->assertDatabaseCount('submissions', 0);
    }
}
