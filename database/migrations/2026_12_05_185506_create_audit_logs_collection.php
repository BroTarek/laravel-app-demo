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
        Schema::connection('mongodb')->create('audit_logs', function (Blueprint $collection) {
            $collection->index('event');
            $collection->index('user_id');
            // Optional: auto-delete logs after 30 days (TTL index)
            $collection->expire('created_at', 60 * 60 * 24 * 30);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->drop('audit_logs');
    }
};
