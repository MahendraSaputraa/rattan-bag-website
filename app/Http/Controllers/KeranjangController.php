<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Models\WhatsappOrder;
use App\Services\ResellerPriceCalculator;
use App\Support\PublicHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    /**
     * @return array{min: int, diskon: float}
     */
    private function aturan(): array
    {
        return [
            'min' => max(1, (int) Setting::getValue('reseller_min_qty', 10)),
            'diskon' => max(0.0, min(99.0, (float) Setting::getValue('reseller_discount_percent', 20))),
        ];
    }

    public function index(): View
    {
        return view('keranjang');
    }

    public function data(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->unique()
            ->take(50)
            ->values();

        $aturan = $this->aturan();
        $locale = app()->getLocale();

        $produk = $ids->isEmpty()
            ? collect()
            : Product::query()
                ->active()
                ->with('primaryImage')
                ->whereIn('id', $ids)
                ->get()
                ->map(function (Product $p) use ($locale): array {
                    $nama = $p->translated('name', $locale);
                    $codeSuffix = filled($p->code) ? " ({$p->code})" : '';
                    $foto = $p->primaryImage
                        ? $p->primaryImage->url()
                        : asset('images/brand/product-sample-1.png');

                    return [
                        'id' => $p->id,
                        'nama' => $nama,
                        'harga' => (int) $p->price,
                        'stok' => (int) $p->stock,
                        'foto' => $foto,
                        'url' => route('products.show', ['locale' => $locale, 'product' => $p->slug]),
                        'tanya' => PublicHelper::whatsappUrl(
                            __('ui.keranjang_tanya_awal')." {$nama}{$codeSuffix}"
                        ),
                    ];
                })
                ->values();

        return response()->json([
            'min' => $aturan['min'],
            'diskon' => $aturan['diskon'],
            'produk' => $produk,
        ]);
    }

    public function pesan(Request $request, ResellerPriceCalculator $calculator): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'integer', 'between:1,999'],
        ]);

        $items = $validated['items'];
        $locale = app()->getLocale();

        /** @var array<int, int> $normalizedItems */
        $normalizedItems = [];
        foreach ($items as $rawId => $rawQty) {
            if (is_int($rawId) && $rawId > 0) {
                $normalizedItems[$rawId] = (int) $rawQty;
            } elseif (is_string($rawId) && preg_match('/^[1-9]\d*$/', $rawId) === 1) {
                $normalizedItems[(int) $rawId] = (int) $rawQty;
            }
        }

        // Harga dan stok diperiksa ulang di server saat memesan
        $produk = $normalizedItems === []
            ? collect()
            : Product::query()
                ->active()
                ->where('stock', '>', 0)
                ->whereIn('id', array_keys($normalizedItems))
                ->get();

        if ($produk->isEmpty()) {
            $cartUrl = route('keranjang', ['locale' => $locale]);

            return $request->expectsJson()
                ? response()->json(['url' => $cartUrl, 'empty' => true], 422)
                : redirect()->to($cartUrl);
        }

        $payload = [];
        foreach ($produk as $p) {
            $payload[] = [
                'product_id' => $p->id,
                'product_name' => $p->translated('name', $locale),
                'product_code' => $p->code,
                'unit_price' => (int) $p->price,
                'quantity' => $normalizedItems[$p->id],
            ];
        }

        $estimate = $calculator->calculateMultiple($payload);
        $baris = [];

        foreach ($estimate['items'] as $item) {
            $codeSuffix = filled($item['product_code']) ? " ({$item['product_code']})" : '';
            $baris[] = "- {$item['product_name']}{$codeSuffix} x {$item['quantity']}";

            WhatsappOrder::query()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'estimated_total' => $item['estimated_total'],
                'locale' => $locale,
                'source' => WhatsappOrder::SOURCE_CART,
                'status' => WhatsappOrder::STATUS_PENDING,
                'confirmed_at' => null,
            ]);
        }

        $pesan = __('ui.keranjang_pesan_awal')."\n"
            .implode("\n", $baris)."\n"
            .__('ui.keranjang_total').': Rp '.number_format($estimate['total_estimate'], 0, ',', '.');

        $whatsappUrl = PublicHelper::whatsappUrl($pesan);

        if ($request->expectsJson()) {
            return response()->json(['url' => $whatsappUrl]);
        }

        return redirect()->away($whatsappUrl);
    }

    public function redirectPesan(): RedirectResponse
    {
        return redirect()->route('keranjang', ['locale' => app()->getLocale()]);
    }
}
