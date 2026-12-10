<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_expected_runtime_metadata(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.timezone', 'Asia/Dhaka')
            ->assertJsonPath('data.currency', 'BDT');
    }

    public function test_spa_fallback_serves_vue_root_template(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<div id="app"></div>', false);
    }
}
