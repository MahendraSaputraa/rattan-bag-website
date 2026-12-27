<?php

namespace App\Services;

use App\Models\Product;
use App\Models\WhatsappOrder;
use App\Support\UserAgentParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class WhatsappOrderRecorder
{
    public function record(
        Request $request,
        Product $product,
        int $quantity,
        int $estimatedTotal,
        string $locale,
        string $source,
        bool $checkBot = true
    ): ?WhatsappOrder {
        if ($checkBot && (UserAgentParser::isBot($request->userAgent()) || UserAgentParser::isPrefetchRequest($request))) {
            return null;
        }

        if ($quantity < 1 || $estimatedTotal < 0) {
            return null;
        }

        $identity = (string) $request->ip();

        if ($request->hasSession()) {
            $token = $request->session()->get('wa_order_session_token');
            if (! is_string($token) || $token === '') {
                $token = (string) Str::uuid();
                $request->session()->put('wa_order_session_token', $token);
            }
            $identity = $token;
        }

        $dedupKey = 'wa_order_dedup:'.hash('sha256', "{$identity}|{$product->id}|{$quantity}");

        if (! Cache::add($dedupKey, true, now()->addMinutes(10))) {
            return null;
        }

        return WhatsappOrder::query()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'estimated_total' => $estimatedTotal,
            'locale' => in_array($locale, ['id', 'en'], true) ? $locale : 'id',
            'source' => $source,
            'status' => WhatsappOrder::STATUS_PENDING,
            'confirmed_at' => null,
        ]);
    }
}
