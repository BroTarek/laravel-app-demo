<?php

namespace Tests\Feature\Providers;

use Tests\TestCase;

class HorizonServiceProviderTest extends TestCase
{
    public function test_dashboard_returns_403_outside_the_local_environment(): void
    {
        $response = $this->get('/horizon');

        $response->assertForbidden();
    }

    public function test_dashboard_api_returns_403_outside_the_local_environment(): void
    {
        $response = $this->getJson('/horizon/api/stats');

        $response->assertForbidden();
    }

    public function test_dashboard_is_open_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get('/horizon');

        $response->assertOk();
    }
}
