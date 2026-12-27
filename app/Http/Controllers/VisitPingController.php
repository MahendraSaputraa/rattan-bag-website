<?php

namespace App\Http\Controllers;

use App\Models\PageView;
use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VisitPingController extends Controller
{
    public function store(Request $request): Response
    {
        if (! config('tracking.enabled', true) || $request->user()?->is_admin) {
            return response()->noContent();
        }

        $token = $request->session()->get('visit_token');

        if (! is_string($token) || $token === '') {
            return response()->noContent();
        }

        $visit = Visit::query()->where('visit_token', $token)->first();

        if (! $visit || $visit->is_bot) {
            return response()->noContent();
        }

        $now = now();
        $timeoutMinutes = max(1, (int) Setting::getValue('visit_timeout_minutes', 30));

        if ($visit->last_active_at->diffInMinutes($now) > $timeoutMinutes) {
            return response()->noContent();
        }

        $visit->update([
            'last_active_at' => $now,
            'duration_seconds' => max(0, (int) $visit->started_at->diffInSeconds($now)),
            'is_verified' => true,
        ]);

        if (config('tracking.track_page_views', true)) {
            $pageViewId = $request->session()->get('current_page_view_id');
            if ($pageViewId) {
                $pageView = PageView::query()
                    ->where('id', $pageViewId)
                    ->where('visit_id', $visit->id)
                    ->first();

                if ($pageView) {
                    $pageView->update([
                        'duration_seconds' => max(0, (int) $pageView->viewed_at->diffInSeconds($now)),
                    ]);
                }
            }
        }

        return response()->noContent();
    }
}
