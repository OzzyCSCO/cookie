<?php

namespace Tests\Feature;

use App\Models\TrackedVisitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingControllerTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    // POST /api/track/identify
    // ──────────────────────────────────────────────

    public function test_identify_creates_visitor(): void
    {
        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'test-abc-123',
            'page_url' => 'https://example.com/landing',
            'referrer' => 'https://google.com',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['visitor_id', 'utm', 'emails'])
            ->assertJson(['visitor_id' => 'test-abc-123']);

        $this->assertDatabaseHas('tracked_visitors', [
            'cookie_id' => 'test-abc-123',
        ]);
    }

    public function test_identify_records_utm_params(): void
    {
        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'utm-visitor',
            'page_url' => 'https://example.com',
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'spring_sale',
        ]);

        $response->assertOk()
            ->assertJsonPath('utm.utm_source', 'google')
            ->assertJsonPath('utm.utm_medium', 'cpc')
            ->assertJsonPath('utm.utm_campaign', 'spring_sale');

        $this->assertDatabaseHas('tracked_utm_params', [
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'spring_sale',
        ]);
    }

    public function test_identify_returns_existing_visitor(): void
    {
        $this->postJson('/api/track/identify', [
            'cookie_id' => 'returning-visitor',
            'page_url' => 'https://example.com/first',
        ]);

        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'returning-visitor',
            'page_url' => 'https://example.com/second',
        ]);

        $response->assertOk()
            ->assertJson(['visitor_id' => 'returning-visitor']);

        $this->assertEquals(1, TrackedVisitor::where('cookie_id', 'returning-visitor')->count());
    }

    public function test_identify_requires_cookie_id(): void
    {
        $response = $this->postJson('/api/track/identify', [
            'page_url' => 'https://example.com',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('cookie_id');
    }

    public function test_identify_validates_field_lengths(): void
    {
        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => str_repeat('x', 65),
            'utm_source' => str_repeat('y', 256),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['cookie_id', 'utm_source']);
    }

    public function test_identify_records_gclid(): void
    {
        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'gclid-visitor',
            'gclid' => 'EAIaIQobChMI_abc',
        ]);

        $response->assertOk()
            ->assertJsonPath('gclid', 'EAIaIQobChMI_abc');

        $this->assertDatabaseHas('tracked_utm_params', [
            'gclid' => 'EAIaIQobChMI_abc',
        ]);
    }

    public function test_identify_records_custom_params(): void
    {
        $response = $this->postJson('/api/track/identify', [
            'cookie_id' => 'custom-visitor',
            'utm_source' => 'partner',
            'custom_params' => ['fbclid' => 'fb_456', 'ref' => 'homepage'],
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('tracked_utm_params', [
            'utm_source' => 'partner',
        ]);
    }

    // ──────────────────────────────────────────────
    // POST /api/track/form
    // ──────────────────────────────────────────────

    public function test_form_records_submission(): void
    {
        $this->postJson('/api/track/identify', [
            'cookie_id' => 'form-visitor',
        ]);

        $response = $this->postJson('/api/track/form', [
            'cookie_id' => 'form-visitor',
            'email' => 'user@example.com',
            'form_identifier' => 'contact-form',
            'page_url' => 'https://example.com/contact',
        ]);

        $response->assertOk()
            ->assertJsonPath('emails.0', 'user@example.com');

        $this->assertDatabaseHas('tracked_form_submissions', [
            'email' => 'user@example.com',
            'form_identifier' => 'contact-form',
        ]);
    }

    public function test_form_tracks_multiple_emails(): void
    {
        $this->postJson('/api/track/identify', [
            'cookie_id' => 'multi-email-visitor',
        ]);

        $this->postJson('/api/track/form', [
            'cookie_id' => 'multi-email-visitor',
            'email' => 'first@example.com',
        ]);

        $response = $this->postJson('/api/track/form', [
            'cookie_id' => 'multi-email-visitor',
            'email' => 'second@example.com',
        ]);

        $response->assertOk();

        $emails = $response->json('emails');
        $this->assertCount(2, $emails);
        $this->assertContains('first@example.com', $emails);
        $this->assertContains('second@example.com', $emails);
    }

    public function test_form_stores_extra_fields(): void
    {
        $this->postJson('/api/track/identify', [
            'cookie_id' => 'extra-fields-visitor',
        ]);

        $response = $this->postJson('/api/track/form', [
            'cookie_id' => 'extra-fields-visitor',
            'email' => 'user@example.com',
            'extra_fields' => ['company' => 'Acme', 'phone' => '555-1234'],
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('tracked_form_submissions', [
            'email' => 'user@example.com',
        ]);
    }

    public function test_form_requires_cookie_id(): void
    {
        $response = $this->postJson('/api/track/form', [
            'email' => 'user@example.com',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('cookie_id');
    }

    public function test_form_validates_email_format(): void
    {
        $response = $this->postJson('/api/track/form', [
            'cookie_id' => 'bad-email-visitor',
            'email' => 'not-an-email',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    // ──────────────────────────────────────────────
    // GET /api/track/visitor
    // ──────────────────────────────────────────────

    public function test_visitor_returns_payload(): void
    {
        $this->postJson('/api/track/identify', [
            'cookie_id' => 'payload-visitor',
            'utm_source' => 'newsletter',
        ]);

        $this->postJson('/api/track/form', [
            'cookie_id' => 'payload-visitor',
            'email' => 'reader@example.com',
        ]);

        $response = $this->getJson('/api/track/visitor?cookie_id=payload-visitor');

        $response->assertOk()
            ->assertJson([
                'visitor_id' => 'payload-visitor',
                'utm' => ['utm_source' => 'newsletter'],
                'emails' => ['reader@example.com'],
            ]);
    }

    public function test_visitor_requires_cookie_id(): void
    {
        $response = $this->getJson('/api/track/visitor');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('cookie_id');
    }
}
