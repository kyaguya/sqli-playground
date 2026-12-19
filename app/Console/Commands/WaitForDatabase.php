<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class WaitForDatabase extends Command
{
    protected $signature = 'db:wait
                            {--timeout= : Maximum wait in seconds (default: DB_WAIT_TIMEOUT or 60; max 300)}
                            {--interval= : Retry interval in seconds (default: DB_WAIT_INTERVAL or 2; max 30)}';

    protected $description = 'Wait until the configured MySQL database accepts connections';

    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->error('DB_CONNECTION must be set to mysql before starting the application.');

            return self::FAILURE;
        }

        $configuredTimeout = (int) config('database.wait.timeout', 60);
        $configuredInterval = (int) config('database.wait.interval', 2);

        $timeout = $this->boundedSeconds($this->option('timeout') ?? $configuredTimeout, 60, 300);
        $interval = $this->boundedSeconds($this->option('interval') ?? $configuredInterval, 2, 30);

        $deadline = microtime(true) + $timeout;
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                DB::connection('mysql')->getPdo();
                $this->info("Database connection established after {$attempt} attempt(s).");

                return self::SUCCESS;
            } catch (Throwable $exception) {
                DB::purge('mysql');

                $remaining = $deadline - microtime(true);
                $reason = $this->safeErrorSummary($exception);

                if ($remaining <= 0) {
                    $this->error("Database was not reachable within {$timeout} seconds ({$reason}).");

                    return self::FAILURE;
                }

                $this->warn("Database connection attempt {$attempt} failed; retrying in {$interval}s ({$reason}).");

                usleep((int) (min($interval, $remaining) * 1_000_000));
            }
        }
    }

    private function boundedSeconds(mixed $value, int $default, int $max): int
    {
        $seconds = is_numeric($value) ? (int) $value : $default;

        if ($seconds < 1) {
            $seconds = $default;
        }

        return min($seconds, $max);
    }

    private function safeErrorSummary(Throwable $exception): string
    {
        if (preg_match('/SQLSTATE\[[A-Z0-9]+\](?:\s*\[\d+\])?/', $exception->getMessage(), $matches) === 1) {
            return $matches[0];
        }

        return class_basename($exception);
    }
}
