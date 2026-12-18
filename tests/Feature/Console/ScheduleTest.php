<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function maintenanceTasks(): array
    {
        return [
            'failed jobs kept a week' => ['queue:prune-failed --hours=168', '0 0 * * *'],
            'job batches' => ['queue:prune-batches --hours=48 --unfinished=168', '0 0 * * *'],
            'expired sanctum tokens' => ['sanctum:prune-expired --hours=24', '0 0 * * *'],
        ];
    }

    #[DataProvider('maintenanceTasks')]
    public function test_maintenance_task_runs_daily_on_one_server(string $command, string $expression): void
    {
        $event = $this->scheduledEvent($command);

        $this->assertSame($expression, $event->expression);
        $this->assertTrue($event->onOneServer);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_horizon_snapshot_runs_every_five_minutes_on_the_redis_queue(): void
    {
        config()->set('queue.default', 'redis');

        $event = $this->scheduledEvent('horizon:snapshot');

        $this->assertSame('*/5 * * * *', $event->expression);
        $this->assertTrue($event->filtersPass($this->app));
    }

    public function test_horizon_snapshot_is_skipped_without_the_redis_queue(): void
    {
        config()->set('queue.default', 'database');

        $event = $this->scheduledEvent('horizon:snapshot');

        $this->assertFalse($event->filtersPass($this->app));
    }

    private function scheduledEvent(string $command): Event
    {
        $events = array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $event): bool => str_ends_with((string) $event->command, ' '.$command),
        ));

        $this->assertCount(1, $events, "Expected exactly one scheduled [{$command}].");

        return $events[0];
    }
}
