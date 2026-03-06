<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifyTrackingApiKeyTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    // No API key configured (open access)
    // ──────────────────────────────────────────────

    public function test_requests_pass_when_no_api_key_configured(): void
    {
        config(['tracking.api_key' => null]);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'open-access-visitor',
        ]);

        $response->assertOk();
    }

    public function test_requests_pass_without_header_when_no_api_key_configured(): void
    {
        config(['tracking.api_key' => null]);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'no-header-visitor',
        ]);

        $response->assertOk();
    }

    // ──────────────────────────────────────────────
    // API key configured — valid key
    // ──────────────────────────────────────────────

    public function test_request_passes_with_valid_api_key(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'valid-key-visitor',
        ], ['X-Api-Key' => 'test-secret-key']);

        $response->assertOk();
    }

    public function test_all_tracking_endpoints_accept_valid_key(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);
        $headers = ['X-Api-Key' => 'test-secret-key'];

        $this->postJson('/api/track/identify', [
            'cookie_id' => 'multi-endpoint-visitor',
        ], $headers)->assertOk();

        $this->postJson('/api/track/form', [
            'cookie_id' => 'multi-endpoint-visitor',
            'email' => 'test@example.com',
        ], $headers)->assertOk();

        $this->getJson('/api/track/visitor?cookie_id=multi-endpoint-visitor', $headers)
            ->assertOk();
    }

    // ──────────────────────────────────────────────
    // API key configured — missing or wrong key
    // ──────────────────────────────────────────────

    public function test_request_rejected_without_api_key_header(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'no-key-visitor',
        ]);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Invalid API key.']);
    }

    public function test_request_rejected_with_wrong_api_key(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'wrong-key-visitor',
        ], ['X-Api-Key' => 'wrong-key']);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Invalid API key.']);
    }

    public function test_request_rejected_with_empty_api_key_header(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'empty-key-visitor',
        ], ['X-Api-Key' => '']);

        $response->assertStatus(403);
    }

    public function test_form_endpoint_rejected_without_key(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);

        $response = $this->postJson('/api/track/form', [
            'cookie_id' => 'no-key-form',
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(403);
    }

    public function test_visitor_endpoint_rejected_without_key(): void
    {
        config(['tracking.api_key' => 'test-secret-key']);

        $response = $this->getJson('/api/track/visitor?cookie_id=no-key-lookup');

        $response->assertStatus(403);
    }
}
