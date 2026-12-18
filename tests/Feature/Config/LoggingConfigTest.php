<?php

namespace Tests\Feature\Config;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class LoggingConfigTest extends TestCase
{
    private string $logDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logDirectory = storage_path('framework/testing/logs-'.uniqid());
        config()->set('logging.channels.json.path', $this->logDirectory.'/laravel.json');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->logDirectory);

        parent::tearDown();
    }

    public function test_json_channel_writes_one_json_object_per_line_with_request_id(): void
    {
        $this->travelTo('2026-12-18 09:30:00');
        Context::add('request_id', 'trace-12345678');

        Log::channel('json')->warning('Payment webhook for an unknown order.', ['provider' => 'paymob']);

        $files = File::files($this->logDirectory);
        $this->assertCount(1, $files);
        $this->assertSame('laravel-2026-12-18.json', $files[0]->getFilename());
        $lines = array_values(array_filter(explode("\n", $files[0]->getContents())));
        $this->assertCount(1, $lines);
        $entry = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Payment webhook for an unknown order.', data_get($entry, 'message'));
        $this->assertSame('WARNING', data_get($entry, 'level_name'));
        $this->assertSame('paymob', data_get($entry, 'context.provider'));
        $this->assertSame('trace-12345678', data_get($entry, 'extra.request_id'));
    }
}
