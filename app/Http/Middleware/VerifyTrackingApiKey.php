<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTrackingApiKey
{
    /**
     * Verify the request carries a valid tracking API key.
     *
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('tracking.api_key');

        if (! $expected) {
            return $next($request);
        }

        if (! hash_equals($expected, (string) $request->header('X-Api-Key'))) {
            return response()->json(['message' => 'Invalid API key.'], 403);
        }

        return $next($request);
    }
}
