<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\User;

class ChallengeService
{
    public function __construct(private readonly FlagHasher $hasher)
    {
    }

    public function create(array $data, User $creator): Challenge
    {
        $flag = $data['flag'];
        unset($data['flag']);

        $challenge = new Challenge($data);
        $challenge->created_by = $creator->getKey();
        $challenge->flag_hash = $this->hasher->hash($flag);
        $challenge->save();

        return $challenge;
    }

    public function update(Challenge $challenge, array $data): Challenge
    {
        $flag = $data['flag'] ?? null;
        unset($data['flag']);

        $challenge->fill($data);

        if (is_string($flag) && trim($flag) !== '') {
            $challenge->flag_hash = $this->hasher->hash($flag);
        }

        $challenge->save();

        return $challenge;
    }

    public function setActive(Challenge $challenge, bool $active): Challenge
    {
        $challenge->is_active = $active;
        $challenge->save();

        return $challenge;
    }
}
