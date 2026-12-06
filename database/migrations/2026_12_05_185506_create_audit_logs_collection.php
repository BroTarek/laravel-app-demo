<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mongodb';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if ($this->shouldSkip()) {
            return;
        }

        Schema::connection('mongodb')->create('audit_logs', function (Blueprint $collection): void {
            $collection->index('event');
            $collection->index('user_id');
            // Optional: auto-delete logs after 30 days (TTL index)
            $collection->expire('created_at', 60 * 60 * 24 * 30);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->shouldSkip()) {
            return;
        }

        Schema::connection('mongodb')->dropIfExists('audit_logs');
    }

    /**
     * Fall back to the default connection when skipping, since the migrator
     * resolves this connection before up()/down() run and an empty DSN throws.
     */
    public function getConnection(): ?string
    {
        return $this->shouldSkip() ? null : $this->connection;
    }

    /**
     * Skip in the testing environment unless a MongoDB URI is explicitly provided.
     */
    private function shouldSkip(): bool
    {
        return app()->environment('testing') && blank(config('database.connections.mongodb.dsn'));
    }
};
