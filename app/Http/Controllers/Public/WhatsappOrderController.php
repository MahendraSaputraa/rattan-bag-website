<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WhatsappOrder;
use App\Services\WhatsappOrderRecorder;
use App\Support\PublicHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WhatsappOrderController extends Controller
{
    public function store(
        Request $request,
        string $locale,
        Product $product,
        WhatsappOrderRecorder $recorder
    ): RedirectResponse {
        abort_unless($product->is_active, 404);

        $message = __('ui.catalog.wa_product_message', [
            'product' => $product->translated('name', $locale),
        ], $locale);

        $whatsappUrl = PublicHelper::whatsappUrl($message);

        if (! $product->isOutOfStock()) {
            $recorder->record(
                $request,
                $product,
                1,
                $product->price,
                $locale,
                WhatsappOrder::SOURCE_DETAIL
            );
        }

        return redirect()->away($whatsappUrl, 302);
    }

    public function redirectLegacy(string $locale, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        return redirect()->route('products.show', [
            'locale' => $locale,
            'product' => $product->slug,
        ]);
    }
}
