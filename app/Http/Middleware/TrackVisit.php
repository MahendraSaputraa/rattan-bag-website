<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Visit;
use App\Support\UserAgentParser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('tracking.enabled', true)) {
            return $response;
        }

        if ($request->user()?->is_admin) {
            return $response;
        }

        if (! $request->isMethod('GET') || $request->is('up') || $request->ajax() || $request->hasHeader('X-Livewire') || $request->expectsJson() || $response->getStatusCode() !== 200) {
            return $response;
        }

        if ($this->isPrefetchOrNonHtml($request, $response)) {
            return $response;
        }

        if (UserAgentParser::isBot($request->userAgent())) {
            return $response;
        }

        $now = now();
        $timeoutMinutes = max(1, (int) Setting::getValue('visit_timeout_minutes', 30));
        $fingerprintKey = 'visit_fp:'.hash('sha256', (string) config('app.key').'|'.$request->ip().'|'.$request->userAgent());
        $token = $request->session()->get('visit_token');

        if (! is_string($token) || $token === '') {
            $cachedToken = Cache::get($fingerprintKey);
            if (is_string($cachedToken) && $cachedToken !== '') {
                $token = $cachedToken;
            }
        }

        $visit = is_string($token)
            ? Visit::query()->where('visit_token', $token)->first()
            : null;

        $isExpired = ! $visit || $visit->last_active_at->diffInMinutes($now) > $timeoutMinutes;

        if ($isExpired) {
            $newToken = (string) Str::uuid();
            $visit = Visit::query()->create([
                'visit_token' => $newToken,
                'started_at' => $now,
                'last_active_at' => $now,
                'duration_seconds' => 0,
                'page_count' => 1,
                'landing_page' => '/'.ltrim($request->path(), '/'),
                'locale' => app()->getLocale(),
                'device_type' => UserAgentParser::deviceType($request->userAgent()),
                'is_bot' => false,
                'is_verified' => false,
            ]);
            $request->session()->put('visit_token', $newToken);
        } else {
            $visit->update([
                'page_count' => $visit->page_count + 1,
                'last_active_at' => $now,
                'duration_seconds' => max(0, (int) $visit->started_at->diffInSeconds($now)),
                'is_verified' => true,
            ]);
            $request->session()->put('visit_token', $visit->visit_token);
        }

        Cache::put($fingerprintKey, $visit->visit_token, $now->copy()->addMinutes($timeoutMinutes));

        if (config('tracking.track_page_views', true)) {
            $routeProduct = $request->route('product');
            $productId = $routeProduct instanceof Product ? $routeProduct->id : null;

            $pageView = PageView::query()->create([
                'visit_id' => $visit->id,
                'product_id' => $productId,
                'page_url' => '/'.ltrim($request->path(), '/'),
                'viewed_at' => $now,
                'duration_seconds' => 0,
            ]);

            $request->session()->put('current_page_view_id', $pageView->id);
        }

        return $response;
    }

    private function isPrefetchOrNonHtml(Request $request, Response $response): bool
    {
        foreach (['Sec-Purpose', 'Purpose', 'X-Purpose', 'X-Moz'] as $header) {
            $value = strtolower((string) $request->header($header, ''));
            if ($value !== '' && (str_contains($value, 'prefetch') || str_contains($value, 'prerender') || str_contains($value, 'preview'))) {
                return true;
            }
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && ! str_contains($contentType, 'text/html')) {
            return true;
        }

        $accept = strtolower((string) $request->header('Accept', ''));
        if ($accept !== '' && ! str_contains($accept, 'text/html')) {
            return true;
        }

        return false;
    }
}
