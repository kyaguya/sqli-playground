<?php

namespace Tests;

use App\Models\Challenge;
use App\Models\User;
use App\Services\ChallengeService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function makeUser(string $role = User::ROLE_MEMBER, array $attributes = []): User
    {
        $factory = User::factory();

        if ($role === User::ROLE_ADMIN) {
            $factory = $factory->admin();
        } elseif ($role === User::ROLE_MENTOR) {
            $factory = $factory->mentor();
        }

        return $factory->create($attributes);
    }

    protected function makeChallenge(array $overrides = []): Challenge
    {
        $admin = User::query()->where('role', User::ROLE_ADMIN)->first()
            ?? $this->makeUser(User::ROLE_ADMIN);

        $data = array_merge([
            'title' => 'Test Challenge',
            'slug' => 'test-challenge-'.uniqid(),
            'category' => 'Testing',
            'difficulty' => 'beginner',
            'description' => 'A test challenge description.',
            'learning_objectives' => 'Learn testing.',
            'instructions' => 'Submit the test flag.',
            'educational_explanation' => 'Explanation.',
            'defensive_explanation' => 'Defense.',
            'remediation_guidance' => 'Remediation.',
            'points' => 25,
            'flag' => 'flag{test_flag_value}',
            'is_active' => true,
        ], $overrides);

        return app(ChallengeService::class)->create($data, $admin);
    }
}
