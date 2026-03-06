<?php

namespace App\Services;

use App\Models\TrackedFormSubmission;
use App\Models\TrackedUtmParam;
use App\Models\TrackedVisitor;
use Illuminate\Support\Str;

class CookieTrackingService
{
    /**
     * Generate a new unique cookie identifier.
     */
    public function generateCookieId(): string
    {
        return Str::uuid()->toString();
    }

    /**
     * Resolve or create a visitor by cookie ID.
     */
    public function resolveVisitor(string $cookieId, array $meta = []): TrackedVisitor
    {
        return TrackedVisitor::firstOrCreate(
            ['cookie_id' => $cookieId],
            [
                'first_page_url' => $meta['page_url'] ?? null,
                'first_referrer' => $meta['referrer'] ?? null,
                'ip_hash' => isset($meta['ip'])
                    ? hash('sha256', $meta['ip'] . config('app.key'))
                    : null,
                'user_agent' => isset($meta['user_agent'])
                    ? Str::limit($meta['user_agent'], 512)
                    : null,
            ]
        );
    }

    /**
     * Record UTM parameters for a visitor.
     * The first set recorded is automatically marked as the original.
     */
    public function recordUtmParams(TrackedVisitor $visitor, array $utmData): ?TrackedUtmParam
    {
        $utmFields = array_filter([
            'utm_source' => $utmData['utm_source'] ?? null,
            'utm_medium' => $utmData['utm_medium'] ?? null,
            'utm_campaign' => $utmData['utm_campaign'] ?? null,
            'utm_term' => $utmData['utm_term'] ?? null,
            'utm_content' => $utmData['utm_content'] ?? null,
        ]);

        $gclid = $utmData['gclid'] ?? null;
        $customParams = !empty($utmData['custom_params']) ? $utmData['custom_params'] : null;

        // Nothing to record
        if (empty($utmFields) && !$gclid && !$customParams) {
            return null;
        }

        $isFirst = !$visitor->utmParams()->exists();

        return $visitor->utmParams()->create(array_merge($utmFields, [
            'gclid' => $gclid,
            'landing_page' => $utmData['landing_page'] ?? null,
            'referrer' => $utmData['referrer'] ?? null,
            'custom_params' => $customParams,
            'is_original' => $isFirst,
        ]));
    }

    /**
     * Record a form submission with a frozen snapshot of the current UTMs.
     */
    public function recordFormSubmission(TrackedVisitor $visitor, array $data): TrackedFormSubmission
    {
        $latestUtm = $visitor->utmParams()->latest('id')->first();

        $utmSnapshot = $latestUtm
            ? array_filter([
                'utm_source' => $latestUtm->utm_source,
                'utm_medium' => $latestUtm->utm_medium,
                'utm_campaign' => $latestUtm->utm_campaign,
                'utm_term' => $latestUtm->utm_term,
                'utm_content' => $latestUtm->utm_content,
            ])
            : [];

        return $visitor->formSubmissions()->create([
            'email' => $data['email'] ?? null,
            'form_identifier' => $data['form_identifier'] ?? null,
            'page_url' => $data['page_url'] ?? null,
            'utm_snapshot' => $utmSnapshot,
            'extra_fields' => $data['extra_fields'] ?? null,
        ]);
    }

    /**
     * Build the cookie payload to return to the client.
     */
    public function buildCookiePayload(TrackedVisitor $visitor): array
    {
        $latestUtm = $visitor->utmParams()->latest('id')->first();

        return [
            'visitor_id' => $visitor->cookie_id,
            'utm' => $latestUtm
                ? array_filter([
                    'utm_source' => $latestUtm->utm_source,
                    'utm_medium' => $latestUtm->utm_medium,
                    'utm_campaign' => $latestUtm->utm_campaign,
                    'utm_term' => $latestUtm->utm_term,
                    'utm_content' => $latestUtm->utm_content,
                ])
                : [],
            'gclid' => $latestUtm?->gclid,
            'custom_params' => $latestUtm?->custom_params ?? [],
            'emails' => $visitor->formSubmissions()
                ->whereNotNull('email')
                ->pluck('email')
                ->unique()
                ->values()
                ->toArray(),
        ];
    }
}
