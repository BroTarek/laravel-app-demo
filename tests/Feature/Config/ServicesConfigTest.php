<?php

namespace Tests\Feature\Config;

use Tests\TestCase;

class ServicesConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['PAYMOB_INTEGRATION_IDS'], $_SERVER['PAYMOB_INTEGRATION_IDS']);

        parent::tearDown();
    }

    public function test_paymob_integration_ids_become_a_list_even_with_blank_entries(): void
    {
        $_ENV['PAYMOB_INTEGRATION_IDS'] = $_SERVER['PAYMOB_INTEGRATION_IDS'] = '123,,456';

        $config = require config_path('services.php');

        $this->assertSame([123, 456], data_get($config, 'paymob.integration_ids'));
    }

    public function test_services_config_produces_no_output(): void
    {
        ob_start();
        require config_path('services.php');
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
