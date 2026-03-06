<?php

namespace App\Http\Controllers;

use App\Services\CookieTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(
        private CookieTrackingService $trackingService
    ) {}

    /**
     * Identify a visitor on page load. Records UTMs if present.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function identify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cookie_id' => 'required|string|max:64',
            'page_url' => 'nullable|string|max:2048',
            'referrer' => 'nullable|string|max:2048',
            'utm_source' => 'nullable|string|max:255',
            'utm_medium' => 'nullable|string|max:255',
            'utm_campaign' => 'nullable|string|max:255',
            'utm_term' => 'nullable|string|max:255',
            'utm_content' => 'nullable|string|max:255',
            'gclid' => 'nullable|string|max:255',
            'custom_params' => 'nullable|array',
        ]);

        $visitor = $this->trackingService->resolveVisitor($validated['cookie_id'], [
            'page_url' => $validated['page_url'] ?? null,
            'referrer' => $validated['referrer'] ?? null,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $this->trackingService->recordUtmParams($visitor, [
            'utm_source' => $validated['utm_source'] ?? null,
            'utm_medium' => $validated['utm_medium'] ?? null,
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'utm_term' => $validated['utm_term'] ?? null,
            'utm_content' => $validated['utm_content'] ?? null,
            'gclid' => $validated['gclid'] ?? null,
            'custom_params' => $validated['custom_params'] ?? null,
            'landing_page' => $validated['page_url'] ?? null,
            'referrer' => $validated['referrer'] ?? null,
        ]);

        return response()->json(
            $this->trackingService->buildCookiePayload($visitor)
        );
    }

    /**
     * Record a form submission.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function form(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cookie_id' => 'required|string|max:64',
            'email' => 'nullable|email|max:320',
            'form_identifier' => 'nullable|string|max:255',
            'page_url' => 'nullable|string|max:2048',
            'extra_fields' => 'nullable|array',
        ]);

        $visitor = $this->trackingService->resolveVisitor($validated['cookie_id'], [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $this->trackingService->recordFormSubmission($visitor, [
            'email' => $validated['email'] ?? null,
            'form_identifier' => $validated['form_identifier'] ?? null,
            'page_url' => $validated['page_url'] ?? null,
            'extra_fields' => $validated['extra_fields'] ?? null,
        ]);

        return response()->json(
            $this->trackingService->buildCookiePayload($visitor)
        );
    }

    /**
     * Return the current visitor's cookie payload.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function visitor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cookie_id' => 'required|string|max:64',
        ]);

        $visitor = $this->trackingService->resolveVisitor($validated['cookie_id'], [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json(
            $this->trackingService->buildCookiePayload($visitor)
        );
    }
}
