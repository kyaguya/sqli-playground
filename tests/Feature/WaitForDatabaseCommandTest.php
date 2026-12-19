<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Mockery;
use PDOException;
use RuntimeException;
use stdClass;
use Tests\TestCase;

class WaitForDatabaseCommandTest extends TestCase
{
    public function test_it_requires_the_mysql_connection(): void
    {
        config(['database.default' => 'sqlite']);

        $this->artisan('db:wait')
            ->expectsOutputToContain('DB_CONNECTION must be set to mysql')
            ->assertFailed();
    }

    public function test_it_retries_until_the_database_is_reachable_without_leaking_credentials(): void
    {
        config([
            'database.default' => 'mysql',
            'database.wait.timeout' => 5,
            'database.wait.interval' => 1,
        ]);

        $connection = Mockery::mock();
        $connection->shouldReceive('getPdo')
            ->once()
            ->andThrow(new PDOException("SQLSTATE[HY000] [1045] Access denied for user 'fake-user'@'db' with fake-password"));
        $connection->shouldReceive('getPdo')
            ->once()
            ->andReturn(new stdClass);

        DB::shouldReceive('connection')->twice()->with('mysql')->andReturn($connection);
        DB::shouldReceive('purge')->once()->with('mysql');

        $this->artisan('db:wait')
            ->expectsOutputToContain('Database connection attempt 1 failed; retrying in 1s (SQLSTATE[HY000] [1045]).')
            ->expectsOutputToContain('Database connection established after 2 attempt(s).')
            ->doesntExpectOutputToContain('fake-user')
            ->doesntExpectOutputToContain('fake-password')
            ->assertSuccessful();
    }

    public function test_it_fails_after_the_bounded_timeout_without_leaking_credentials(): void
    {
        config([
            'database.default' => 'mysql',
            'database.wait.timeout' => 1,
            'database.wait.interval' => 1,
        ]);

        $connection = Mockery::mock();
        $connection->shouldReceive('getPdo')
            ->twice()
            ->andThrow(new RuntimeException('fake-password'));

        DB::shouldReceive('connection')->twice()->with('mysql')->andReturn($connection);
        DB::shouldReceive('purge')->twice()->with('mysql');

        $this->artisan('db:wait')
            ->expectsOutputToContain('Database was not reachable within 1 seconds (RuntimeException).')
            ->doesntExpectOutputToContain('fake-password')
            ->assertFailed();
    }
}
