<?php

namespace Tests\Unit\Services;

use App\Models\TrackedVisitor;
use App\Services\CookieTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookieTrackingServiceTest extends TestCase
{
    use RefreshDatabase;

    private CookieTrackingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CookieTrackingService();
    }

    // ──────────────────────────────────────────────
    // generateCookieId
    // ──────────────────────────────────────────────

    public function test_generate_cookie_id_returns_uuid(): void
    {
        $id = $this->service->generateCookieId();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $id
        );
    }

    public function test_generate_cookie_id_is_unique(): void
    {
        $id1 = $this->service->generateCookieId();
        $id2 = $this->service->generateCookieId();

        $this->assertNotEquals($id1, $id2);
    }

    // ──────────────────────────────────────────────
    // resolveVisitor
    // ──────────────────────────────────────────────

    public function test_resolve_visitor_creates_new_visitor(): void
    {
        $visitor = $this->service->resolveVisitor('test-cookie-id', [
            'page_url' => 'https://example.com/landing',
            'referrer' => 'https://google.com',
            'ip' => '192.168.1.1',
            'user_agent' => 'Mozilla/5.0',
        ]);

        $this->assertDatabaseHas('tracked_visitors', [
            'cookie_id' => 'test-cookie-id',
            'first_page_url' => 'https://example.com/landing',
            'first_referrer' => 'https://google.com',
        ]);

        $this->assertNotNull($visitor->ip_hash);
        $this->assertEquals('Mozilla/5.0', $visitor->user_agent);
    }

    public function test_resolve_visitor_returns_existing_visitor(): void
    {
        $original = $this->service->resolveVisitor('test-cookie-id', [
            'page_url' => 'https://example.com/first',
        ]);

        $resolved = $this->service->resolveVisitor('test-cookie-id', [
            'page_url' => 'https://example.com/second',
        ]);

        $this->assertEquals($original->id, $resolved->id);
        $this->assertEquals('https://example.com/first', $resolved->first_page_url);
    }

    public function test_resolve_visitor_hashes_ip_consistently(): void
    {
        $visitor1 = $this->service->resolveVisitor('cookie-1', ['ip' => '10.0.0.1']);
        $visitor2 = $this->service->resolveVisitor('cookie-2', ['ip' => '10.0.0.1']);

        $this->assertEquals($visitor1->ip_hash, $visitor2->ip_hash);
    }

    public function test_resolve_visitor_handles_missing_meta(): void
    {
        $visitor = $this->service->resolveVisitor('minimal-cookie');

        $this->assertDatabaseHas('tracked_visitors', [
            'cookie_id' => 'minimal-cookie',
        ]);

        $this->assertNull($visitor->first_page_url);
        $this->assertNull($visitor->ip_hash);
    }

    // ──────────────────────────────────────────────
    // recordUtmParams
    // ──────────────────────────────────────────────

    public function test_record_utm_params_stores_data(): void
    {
        $visitor = $this->service->resolveVisitor('utm-test');

        $utm = $this->service->recordUtmParams($visitor, [
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'spring_sale',
            'landing_page' => 'https://example.com/sale',
        ]);

        $this->assertNotNull($utm);
        $this->assertEquals('google', $utm->utm_source);
        $this->assertEquals('cpc', $utm->utm_medium);
        $this->assertEquals('spring_sale', $utm->utm_campaign);
        $this->assertEquals('https://example.com/sale', $utm->landing_page);
    }

    public function test_record_utm_params_marks_first_as_original(): void
    {
        $visitor = $this->service->resolveVisitor('utm-original-test');

        $first = $this->service->recordUtmParams($visitor, [
            'utm_source' => 'google',
        ]);

        $second = $this->service->recordUtmParams($visitor, [
            'utm_source' => 'facebook',
        ]);

        $this->assertTrue($first->is_original);
        $this->assertFalse($second->is_original);
    }

    public function test_record_utm_params_returns_null_when_no_utm_data(): void
    {
        $visitor = $this->service->resolveVisitor('no-utm-test');

        $result = $this->service->recordUtmParams($visitor, [
            'landing_page' => 'https://example.com',
        ]);

        $this->assertNull($result);
        $this->assertEquals(0, $visitor->utmParams()->count());
    }

    public function test_record_utm_params_stores_gclid(): void
    {
        $visitor = $this->service->resolveVisitor('gclid-test');

        $utm = $this->service->recordUtmParams($visitor, [
            'gclid' => 'EAIaIQobChMI_abc123',
        ]);

        $this->assertNotNull($utm);
        $this->assertEquals('EAIaIQobChMI_abc123', $utm->gclid);
    }

    public function test_record_utm_params_stores_custom_params(): void
    {
        $visitor = $this->service->resolveVisitor('custom-params-test');

        $utm = $this->service->recordUtmParams($visitor, [
            'utm_source' => 'google',
            'custom_params' => ['fbclid' => 'fb_123', 'ref' => 'partner'],
        ]);

        $this->assertNotNull($utm);
        $this->assertEquals('fb_123', $utm->custom_params['fbclid']);
        $this->assertEquals('partner', $utm->custom_params['ref']);
    }

    public function test_record_utm_params_records_with_only_gclid(): void
    {
        $visitor = $this->service->resolveVisitor('gclid-only-test');

        $utm = $this->service->recordUtmParams($visitor, [
            'gclid' => 'EAIaIQobChMI_xyz',
        ]);

        $this->assertNotNull($utm);
        $this->assertTrue($utm->is_original);
    }

    // ──────────────────────────────────────────────
    // recordFormSubmission
    // ──────────────────────────────────────────────

    public function test_record_form_submission_stores_data(): void
    {
        $visitor = $this->service->resolveVisitor('form-test');

        $submission = $this->service->recordFormSubmission($visitor, [
            'email' => 'user@example.com',
            'form_identifier' => 'contact-form',
            'page_url' => 'https://example.com/contact',
        ]);

        $this->assertDatabaseHas('tracked_form_submissions', [
            'tracked_visitor_id' => $visitor->id,
            'email' => 'user@example.com',
            'form_identifier' => 'contact-form',
        ]);
    }

    public function test_record_form_submission_snapshots_current_utms(): void
    {
        $visitor = $this->service->resolveVisitor('snapshot-test');

        $this->service->recordUtmParams($visitor, [
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
        ]);

        $submission = $this->service->recordFormSubmission($visitor, [
            'email' => 'user@example.com',
        ]);

        $this->assertEquals('google', $submission->utm_snapshot['utm_source']);
        $this->assertEquals('cpc', $submission->utm_snapshot['utm_medium']);
    }

    public function test_record_form_submission_empty_snapshot_when_no_utms(): void
    {
        $visitor = $this->service->resolveVisitor('no-snapshot-test');

        $submission = $this->service->recordFormSubmission($visitor, [
            'email' => 'user@example.com',
        ]);

        $this->assertEmpty($submission->utm_snapshot);
    }

    public function test_record_form_submission_stores_extra_fields(): void
    {
        $visitor = $this->service->resolveVisitor('extra-fields-test');

        $submission = $this->service->recordFormSubmission($visitor, [
            'email' => 'user@example.com',
            'extra_fields' => ['company' => 'Acme', 'phone' => '555-1234'],
        ]);

        $this->assertEquals('Acme', $submission->extra_fields['company']);
        $this->assertEquals('555-1234', $submission->extra_fields['phone']);
    }

    // ──────────────────────────────────────────────
    // buildCookiePayload
    // ──────────────────────────────────────────────

    public function test_build_cookie_payload_returns_structure(): void
    {
        $visitor = $this->service->resolveVisitor('payload-test');

        $payload = $this->service->buildCookiePayload($visitor);

        $this->assertArrayHasKey('visitor_id', $payload);
        $this->assertArrayHasKey('utm', $payload);
        $this->assertArrayHasKey('emails', $payload);
        $this->assertEquals('payload-test', $payload['visitor_id']);
    }

    public function test_build_cookie_payload_includes_latest_utms(): void
    {
        $visitor = $this->service->resolveVisitor('payload-utm-test');

        $this->service->recordUtmParams($visitor, ['utm_source' => 'google']);
        $this->service->recordUtmParams($visitor, ['utm_source' => 'facebook']);

        $payload = $this->service->buildCookiePayload($visitor);

        $this->assertEquals('facebook', $payload['utm']['utm_source']);
    }

    public function test_build_cookie_payload_includes_unique_emails(): void
    {
        $visitor = $this->service->resolveVisitor('payload-email-test');

        $this->service->recordFormSubmission($visitor, ['email' => 'a@example.com']);
        $this->service->recordFormSubmission($visitor, ['email' => 'b@example.com']);
        $this->service->recordFormSubmission($visitor, ['email' => 'a@example.com']);

        $payload = $this->service->buildCookiePayload($visitor);

        $this->assertCount(2, $payload['emails']);
        $this->assertContains('a@example.com', $payload['emails']);
        $this->assertContains('b@example.com', $payload['emails']);
    }

    public function test_build_cookie_payload_includes_gclid_and_custom_params(): void
    {
        $visitor = $this->service->resolveVisitor('payload-gclid-test');

        $this->service->recordUtmParams($visitor, [
            'utm_source' => 'google',
            'gclid' => 'EAIaIQobChMI_test',
            'custom_params' => ['fbclid' => 'fb_test'],
        ]);

        $payload = $this->service->buildCookiePayload($visitor);

        $this->assertEquals('EAIaIQobChMI_test', $payload['gclid']);
        $this->assertEquals('fb_test', $payload['custom_params']['fbclid']);
    }
}
