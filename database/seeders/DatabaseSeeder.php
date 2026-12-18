<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Challenge;
use App\Models\Progress;
use App\Models\Submission;
use App\Models\User;
use App\Services\FlagHasher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_ADMIN,
                'bio' => 'Local development administrator account.',
                'email_verified_at' => now(),
            ]
        );

        $mentor = User::query()->updateOrCreate(
            ['email' => 'mentor@example.com'],
            [
                'name' => 'Demo Mentor',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_MENTOR,
                'bio' => 'Local development mentor account.',
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'member@example.com'],
            [
                'name' => 'Demo Member',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_MEMBER,
                'bio' => 'Local development participant account.',
                'email_verified_at' => now(),
            ]
        );

        $this->call(ChallengeSeeder::class);

        $challenges = Challenge::query()->orderBy('points')->get();
        if ($challenges->count() >= 1) {
            $member = User::query()->where('email', 'member@example.com')->first();
            $first = $challenges->first();

            if ($member && $first) {
                $progress = Progress::query()->firstOrCreate(
                    ['user_id' => $member->getKey(), 'challenge_id' => $first->getKey()],
                    [
                        'points_awarded' => $first->points,
                        'completed_at' => now()->subDay(),
                    ]
                );

                if ($progress->wasRecentlyCreated) {
                    Submission::query()->create([
                        'user_id' => $member->getKey(),
                        'challenge_id' => $first->getKey(),
                        'flag_hash' => app(FlagHasher::class)->hash('flag{sql_fundamentals_101}'),
                        'is_correct' => true,
                        'points_awarded' => $first->points,
                        'ip_address' => '127.0.0.1',
                    ]);
                }
            }
        }

        if (Announcement::query()->count() === 0) {
            Announcement::query()->create([
                'user_id' => $admin->getKey(),
                'title' => 'Welcome to the Community SQLi Playground',
                'body' => 'Work through the five educational challenges to learn how SQL injection works and how parameterized queries defend against it. All labs use isolated dummy data.',
                'is_published' => true,
            ]);
        }
    }
}
