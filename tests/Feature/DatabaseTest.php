<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Discussion;
use App\Models\Hint;
use App\Models\Progress;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_expected_tables_and_columns_exist(): void
    {
        $tables = [
            'users' => ['name', 'email', 'password', 'role', 'bio'],
            'challenges' => ['title', 'slug', 'category', 'difficulty', 'points', 'flag_hash', 'is_active', 'created_by'],
            'hints' => ['challenge_id', 'content', 'position'],
            'submissions' => ['user_id', 'challenge_id', 'flag_hash', 'is_correct', 'points_awarded'],
            'progress' => ['user_id', 'challenge_id', 'points_awarded', 'completed_at'],
            'discussions' => ['challenge_id', 'user_id', 'body'],
            'announcements' => ['user_id', 'title', 'body', 'is_published'],
            'audit_logs' => ['user_id', 'action', 'subject_type', 'subject_id', 'metadata', 'ip_address'],
        ];

        foreach ($tables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
            foreach ($columns as $column) {
                $this->assertTrue(Schema::hasColumn($table, $column), "Missing column {$table}.{$column}");
            }
        }
    }

    public function test_user_email_and_challenge_slug_are_unique(): void
    {
        $user = $this->makeUser(User::ROLE_MEMBER, ['email' => 'unique@example.com']);

        try {
            User::query()->create([
                'name' => 'Duplicate',
                'email' => 'unique@example.com',
                'password' => 'Password123!',
                'role' => User::ROLE_MEMBER,
            ]);
            $this->fail('Duplicate email should be rejected.');
        } catch (UniqueConstraintViolationException) {
            $this->assertTrue(true);
        }

        $challenge = $this->makeChallenge(['slug' => 'unique-slug']);
        $duplicateChallenge = new Challenge([
            'title' => 'Duplicate Slug',
            'slug' => 'unique-slug',
            'category' => 'Test',
            'difficulty' => 'beginner',
            'description' => 'Test',
            'instructions' => 'Test',
            'points' => 10,
            'is_active' => true,
        ]);
        $duplicateChallenge->flag_hash = $challenge->flag_hash;

        $this->expectException(UniqueConstraintViolationException::class);
        $duplicateChallenge->save();
    }

    public function test_deleting_challenge_cascades_related_records(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge();

        $hint = $challenge->hints()->create(['content' => 'Hint', 'position' => 1]);
        $progress = Progress::query()->create([
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'points_awarded' => 25,
            'completed_at' => now(),
        ]);
        $submission = Submission::query()->create([
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'flag_hash' => $challenge->flag_hash,
            'is_correct' => true,
            'points_awarded' => 25,
        ]);
        $discussion = Discussion::query()->create([
            'challenge_id' => $challenge->id,
            'user_id' => $member->id,
            'body' => 'Comment',
        ]);

        $challenge->delete();

        $this->assertDatabaseMissing('hints', ['id' => $hint->id]);
        $this->assertDatabaseMissing('progress', ['id' => $progress->id]);
        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
        $this->assertDatabaseMissing('discussions', ['id' => $discussion->id]);
    }

    public function test_deleting_user_cascades_related_records(): void
    {
        $member = $this->makeUser(User::ROLE_MEMBER);
        $challenge = $this->makeChallenge();

        $progress = Progress::query()->create([
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'points_awarded' => 25,
            'completed_at' => now(),
        ]);
        $submission = Submission::query()->create([
            'user_id' => $member->id,
            'challenge_id' => $challenge->id,
            'flag_hash' => $challenge->flag_hash,
            'is_correct' => true,
            'points_awarded' => 25,
        ]);

        $member->delete();

        $this->assertDatabaseMissing('progress', ['id' => $progress->id]);
        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
    }

    public function test_seeders_create_five_complete_challenges_and_demo_accounts(): void
    {
        $this->seed();

        $this->assertDatabaseCount('challenges', 5);
        $challenges = Challenge::query()->with('hints')->get();

        foreach ($challenges as $challenge) {
            $this->assertNotEmpty($challenge->description);
            $this->assertNotEmpty($challenge->learning_objectives);
            $this->assertNotEmpty($challenge->instructions);
            $this->assertNotEmpty($challenge->educational_explanation);
            $this->assertNotEmpty($challenge->defensive_explanation);
            $this->assertNotEmpty($challenge->remediation_guidance);
            $this->assertGreaterThan(0, $challenge->points);
            $this->assertNotEmpty($challenge->flag_hash);
            $this->assertGreaterThanOrEqual(1, $challenge->hints->count());
            $this->assertTrue($challenge->is_active);
        }

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'mentor@example.com', 'role' => User::ROLE_MENTOR]);
        $this->assertDatabaseHas('users', ['email' => 'member@example.com', 'role' => User::ROLE_MEMBER]);
    }
}
