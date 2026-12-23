<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_public_portal_and_health_endpoint_is_ok(): void
    {
        $this->get('/')->assertRedirect(route('public.portal'));

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'product' => 'Social Project OS']);
    }
}
