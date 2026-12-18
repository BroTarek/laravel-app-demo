<?php

namespace Tests\Feature\Listeners;

use App\Exceptions\HealthCheckFailedException;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

class CheckServiceHealthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // With debug on, the framework rethrows instead of returning the 500 response.
        config()->set('app.debug', false);
    }

    public function test_up_returns_200_when_dependencies_are_reachable(): void
    {
        $response = $this->getJson('/up');

        $response->assertOk()->assertExactJson(['status' => 'up']);
    }

    public function test_up_returns_500_when_database_is_unreachable(): void
    {
        Exceptions::fake();
        $this->makeDefaultDatabaseUnreachable();

        $response = $this->getJson('/up');

        $response->assertInternalServerError()->assertExactJson(['status' => 'down']);
        Exceptions::assertReported(fn (HealthCheckFailedException $e): bool => $e->failedChecks === ['database']);
    }

    public function test_up_returns_500_when_queue_backend_is_unreachable(): void
    {
        Exceptions::fake();
        config()->set('queue.default', 'database');
        config()->set('queue.connections.database.table', 'missing_jobs_table');

        $response = $this->getJson('/up');

        $response->assertInternalServerError();
        Exceptions::assertReported(fn (HealthCheckFailedException $e): bool => $e->failedChecks === ['queue']);
    }

    public function test_up_checks_mongodb_when_a_uri_is_configured(): void
    {
        Exceptions::fake();
        config()->set('database.connections.mongodb.dsn', 'mongodb://127.0.0.1:1');
        config()->set('database.connections.mongodb.options.serverSelectionTimeoutMS', 200);

        $response = $this->getJson('/up');

        $response->assertInternalServerError();
        Exceptions::assertReported(fn (HealthCheckFailedException $e): bool => $e->failedChecks === ['mongodb']);
    }

    public function test_html_failure_page_shows_down_status_without_details(): void
    {
        Exceptions::fake();
        $this->makeDefaultDatabaseUnreachable();

        $response = $this->get('/up');

        $response->assertInternalServerError()
            ->assertSee('Application experiencing problems')
            ->assertDontSee('Unhealthy')
            ->assertDontSee('/nonexistent/hello-api');
    }

    /**
     * Point the default connection at a database that cannot be opened, whatever driver the suite runs on.
     */
    private function makeDefaultDatabaseUnreachable(): void
    {
        config()->set('database.connections.unreachable', [
            'driver' => 'sqlite',
            'database' => '/nonexistent/hello-api/database.sqlite',
            'prefix' => '',
        ]);
        config()->set('database.default', 'unreachable');
    }
}
