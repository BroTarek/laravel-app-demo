<?php

namespace App\Listeners;

use App\Exceptions\HealthCheckFailedException;
use Closure;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use MongoDB\Laravel\Connection as MongoConnection;
use RuntimeException;
use Throwable;

/**
 * Makes GET /up verify the services the API depends on, not just that it booted.
 *
 * Any failure turns /up into a 500 showing only up/down. The framework reports the exception
 * (failed check names) to the logs and Sentry; per-check error details are logged here.
 */
class CheckServiceHealth
{
    public function handle(DiagnosingHealth $event): void
    {
        $checks = [
            'database' => $this->checkDatabase(...),
            'queue' => $this->checkQueue(...),
        ];

        // MongoDB is optional only in tests without MONGODB_URI (see the audit_logs migration).
        if (filled(config('database.connections.mongodb.dsn'))) {
            $checks['mongodb'] = $this->checkMongo(...);
        }

        $failed = [];

        foreach ($checks as $name => $check) {
            if (! $this->passes($name, $check)) {
                $failed[] = $name;
            }
        }

        if ($failed !== []) {
            throw new HealthCheckFailedException($failed);
        }
    }

    /**
     * @param  Closure(): void  $check
     */
    private function passes(string $name, Closure $check): bool
    {
        try {
            $check();

            return true;
        } catch (Throwable $e) {
            Log::error("Health check failed: {$name}.", ['check' => $name, 'error' => $e->getMessage()]);

            return false;
        }
    }

    private function checkDatabase(): void
    {
        DB::connection()->select('select 1');
    }

    private function checkMongo(): void
    {
        $connection = DB::connection('mongodb');

        if (! $connection instanceof MongoConnection) {
            throw new RuntimeException('The mongodb connection is not a MongoDB connection.');
        }

        $connection->getDatabase()->command(['ping' => 1]);
    }

    private function checkQueue(): void
    {
        Queue::connection()->size();
    }
}
