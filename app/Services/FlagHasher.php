<?php

namespace App\Services;

use RuntimeException;

class FlagHasher
{
    public function hash(string $flag): string
    {
        $key = (string) config('app.key');

        if ($key === '') {
            throw new RuntimeException('Application key is required to hash flags.');
        }

        return hash_hmac('sha256', trim($flag), $key);
    }

    public function verify(string $flag, string $expectedHash): bool
    {
        return hash_equals($expectedHash, $this->hash($flag));
    }
}
