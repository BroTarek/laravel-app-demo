<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateAuditLogsCollectionTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION = '2026_12_05_185506_create_audit_logs_collection';

    public function test_migrations_run_without_mongodb_in_testing(): void
    {
        $ran = $this->app['migrator']->getRepository()->getRan();

        $this->assertContains(self::MIGRATION, $ran);
        $this->assertTrue($this->app['db']->getSchemaBuilder()->hasTable('users'));
    }

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function connectionCases(): array
    {
        return [
            'testing without uri skips mongodb' => ['testing', '', null],
            'testing with uri uses mongodb' => ['testing', 'mongodb://127.0.0.1:27017', 'mongodb'],
            'production without uri still uses mongodb' => ['production', '', 'mongodb'],
        ];
    }

    #[DataProvider('connectionCases')]
    public function test_selects_connection_based_on_environment_and_uri(string $environment, string $dsn, ?string $expected): void
    {
        $this->app['env'] = $environment;
        config()->set('database.connections.mongodb.dsn', $dsn);
        /** @var Migration $migration */
        $migration = require database_path('migrations/'.self::MIGRATION.'.php');

        $connection = $migration->getConnection();

        $this->assertSame($expected, $connection);
    }
}
