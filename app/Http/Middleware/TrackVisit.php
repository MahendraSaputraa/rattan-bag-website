<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Visit;
use App\Support\UserAgentParser;
use Closure;
use Illuminate\Http\Request;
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

        if (! $request->isMethod('GET') || $request->expectsJson() || $response->getStatusCode() !== 200) {
            return $response;
        }

        if (UserAgentParser::isBot($request->userAgent())) {
            return $response;
        }

        $now = now();
        $timeoutMinutes = max(1, (int) Setting::getValue('visit_timeout_minutes', 30));
        $token = $request->session()->get('visit_token');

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
                'landing_page' => '/' . ltrim($request->path(), '/'),
                'locale' => app()->getLocale(),
                'device_type' => UserAgentParser::deviceType($request->userAgent()),
                'is_bot' => false,
            ]);
            $request->session()->put('visit_token', $newToken);
        } else {
            $visit->update([
                'page_count' => $visit->page_count + 1,
                'last_active_at' => $now,
                'duration_seconds' => max(0, (int) $visit->started_at->diffInSeconds($now)),
            ]);
        }

        if (config('tracking.track_page_views', true)) {
            $routeProduct = $request->route('product');
            $productId = $routeProduct instanceof Product ? $routeProduct->id : null;

            $pageView = PageView::query()->create([
                'visit_id' => $visit->id,
                'product_id' => $productId,
                'page_url' => '/' . ltrim($request->path(), '/'),
                'viewed_at' => $now,
                'duration_seconds' => 0,
            ]);

            $request->session()->put('current_page_view_id', $pageView->id);
        }

        return $response;
    }
}
