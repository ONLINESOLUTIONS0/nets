<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_pages_return_200(): void
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/portal/login')->assertStatus(200);
    }

    public function test_web_cron_requires_valid_non_empty_token(): void
    {
        $this->getJson('/api/cron')->assertStatus(401);
        $this->getJson('/api/cron?token=wrong')->assertStatus(401);
    }
}
