<?php

namespace Tests\Unit\Models;

use App\Models\TrackedFormSubmission;
use App\Models\TrackedUtmParam;
use App\Models\TrackedVisitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackedVisitorTest extends TestCase
{
    use RefreshDatabase;

    // ──────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────

    /**
     * Verify a visitor can have multiple form submissions.
     */
    public function test_visitor_has_many_form_submissions(): void
    {
        $visitor = TrackedVisitor::create(['cookie_id' => 'rel-test-1']);

        $visitor->formSubmissions()->create(['email' => 'a@example.com']);
        $visitor->formSubmissions()->create(['email' => 'b@example.com']);

        $this->assertCount(2, $visitor->formSubmissions);
        $this->assertInstanceOf(TrackedFormSubmission::class, $visitor->formSubmissions->first());
    }

    /**
     * Verify a visitor can have multiple UTM param records.
     */
    public function test_visitor_has_many_utm_params(): void
    {
        $visitor = TrackedVisitor::create(['cookie_id' => 'rel-test-2']);

        $visitor->utmParams()->create(['utm_source' => 'google']);
        $visitor->utmParams()->create(['utm_source' => 'facebook']);

        $this->assertCount(2, $visitor->utmParams);
        $this->assertInstanceOf(TrackedUtmParam::class, $visitor->utmParams->first());
    }

    // ──────────────────────────────────────────────
    // Inverse relationships
    // ──────────────────────────────────────────────

    /**
     * Verify a form submission belongs to a visitor.
     */
    public function test_form_submission_belongs_to_visitor(): void
    {
        $visitor = TrackedVisitor::create(['cookie_id' => 'rel-test-3']);
        $submission = $visitor->formSubmissions()->create(['email' => 'test@example.com']);

        $this->assertInstanceOf(TrackedVisitor::class, $submission->visitor);
        $this->assertEquals($visitor->id, $submission->visitor->id);
    }

    /**
     * Verify a UTM param record belongs to a visitor.
     */
    public function test_utm_param_belongs_to_visitor(): void
    {
        $visitor = TrackedVisitor::create(['cookie_id' => 'rel-test-4']);
        $utm = $visitor->utmParams()->create(['utm_source' => 'google']);

        $this->assertInstanceOf(TrackedVisitor::class, $utm->visitor);
        $this->assertEquals($visitor->id, $utm->visitor->id);
    }

    // ──────────────────────────────────────────────
    // Casts
    // ──────────────────────────────────────────────

    /**
     * Verify utm_snapshot and extra_fields are cast to arrays.
     */
    public function test_form_submission_casts_json_fields(): void
    {
        $visitor = TrackedVisitor::create(['cookie_id' => 'cast-test-1']);

        $submission = $visitor->formSubmissions()->create([
            'email' => 'test@example.com',
            'utm_snapshot' => ['utm_source' => 'google'],
            'extra_fields' => ['company' => 'Acme'],
        ]);

        $fresh = TrackedFormSubmission::find($submission->id);

        $this->assertIsArray($fresh->utm_snapshot);
        $this->assertEquals('google', $fresh->utm_snapshot['utm_source']);
        $this->assertIsArray($fresh->extra_fields);
        $this->assertEquals('Acme', $fresh->extra_fields['company']);
    }

    /**
     * Verify is_original is cast to a boolean.
     */
    public function test_utm_param_casts_is_original_to_boolean(): void
    {
        $visitor = TrackedVisitor::create(['cookie_id' => 'cast-test-2']);

        $utm = $visitor->utmParams()->create([
            'utm_source' => 'google',
            'is_original' => 1,
        ]);

        $fresh = TrackedUtmParam::find($utm->id);

        $this->assertIsBool($fresh->is_original);
        $this->assertTrue($fresh->is_original);
    }
}
