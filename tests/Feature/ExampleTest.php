<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_exchange_rate_dashboard(): void
    {
        $this->get('/')->assertRedirect('/exchange-rates');
    }
}