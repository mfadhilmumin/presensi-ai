<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RateLimitMiddleware
{
    public function handle(Request $request, Closure $next, string $limiter = 'api'): ResponseAlias
    {
        $key = $this->resolveRequestKey($request);

        $maxAttempts = (int) config("rate-limiter.{$limiter}.max_attempts", 120);
        $decayMinutes = (int) config("rate-limiter.{$limiter}.decay_minutes", 1);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($key);

            return response()->json([
                'error' => [
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => 'Too many requests. Please try again later.',
                    'details' => [
                        'retry_after' => $retryAfter,
                        'limit' => $maxAttempts,
                    ],
                ],
            ], 429)->header('Retry-After', $retryAfter)
                ->header('X-RateLimit-Limit', $maxAttempts)
                ->header('X-RateLimit-Remaining', 0)
                ->header('X-RateLimit-Reset', now()->addSeconds($retryAfter)->timestamp);
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        $response = $next($request);

        // Skip adding rate limit headers for file downloads (BinaryFileResponse, StreamedResponse)
        // as they don't support header() method
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }

        $remaining = max(0, $maxAttempts - RateLimiter::attempts($key));

        return $response->header('X-RateLimit-Limit', $maxAttempts)
            ->header('X-RateLimit-Remaining', $remaining)
            ->header('X-RateLimit-Reset', now()->addMinutes($decayMinutes)->timestamp);
    }

    protected function resolveRequestKey(Request $request): string
    {
        if ($user = $request->user()) {
            return 'user:' . $user->id;
        }

        return 'ip:' . $request->ip();
    }
}