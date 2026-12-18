<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Challenge;
use App\Models\Progress;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubmissionService
{
    public function __construct(private readonly FlagHasher $hasher)
    {
    }

    /**
     * @return array{status: string, correct: bool, points: int, message: string}
     */
    public function submit(User $user, Challenge $challenge, string $flag, ?string $ipAddress = null): array
    {
        if (! $challenge->is_active) {
            return [
                'status' => 'inactive',
                'correct' => false,
                'points' => 0,
                'message' => 'This challenge is not currently available.',
            ];
        }

        $submittedHash = $this->hasher->hash($flag);

        return DB::transaction(function () use ($user, $challenge, $submittedHash, $ipAddress) {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $lockedChallenge = Challenge::query()->whereKey($challenge->getKey())->lockForUpdate()->firstOrFail();

            if (! $lockedChallenge->is_active) {
                return [
                    'status' => 'inactive',
                    'correct' => false,
                    'points' => 0,
                    'message' => 'This challenge is not currently available.',
                ];
            }

            $isCorrect = hash_equals($lockedChallenge->flag_hash, $submittedHash);

            $existing = Progress::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('challenge_id', $lockedChallenge->getKey())
                ->lockForUpdate()
                ->first();

            $pointsAwarded = 0;

            if ($isCorrect && $existing === null) {
                Progress::query()->create([
                    'user_id' => $lockedUser->getKey(),
                    'challenge_id' => $lockedChallenge->getKey(),
                    'points_awarded' => $lockedChallenge->points,
                    'completed_at' => now(),
                ]);

                $pointsAwarded = $lockedChallenge->points;
            }

            Submission::query()->create([
                'user_id' => $lockedUser->getKey(),
                'challenge_id' => $lockedChallenge->getKey(),
                'flag_hash' => $submittedHash,
                'is_correct' => $isCorrect,
                'points_awarded' => $pointsAwarded,
                'ip_address' => $ipAddress,
            ]);

            AuditLog::record(
                $isCorrect ? 'submission.correct' : 'submission.incorrect',
                $lockedUser,
                $lockedChallenge,
                ['points_awarded' => $pointsAwarded],
                $ipAddress
            );

            if (! $isCorrect) {
                return [
                    'status' => 'incorrect',
                    'correct' => false,
                    'points' => 0,
                    'message' => 'That flag is not correct. Review the educational material and try again.',
                ];
            }

            if ($existing !== null) {
                return [
                    'status' => 'duplicate',
                    'correct' => true,
                    'points' => 0,
                    'message' => 'You have already solved this challenge. No additional points were awarded.',
                ];
            }

            return [
                'status' => 'correct',
                'correct' => true,
                'points' => $pointsAwarded,
                'message' => "Correct flag! {$pointsAwarded} points awarded.",
            ];
        });
    }
}
