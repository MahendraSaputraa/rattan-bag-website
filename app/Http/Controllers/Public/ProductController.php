<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\PublicHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = trim((string) $request->query('category', ''));

        $categories = Category::query()->orderBy('name_id')->get();

        $products = Product::query()
            ->active()
            ->with(['category', 'primaryImage'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name_id', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($categorySlug !== '', function ($query) use ($categorySlug) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('public.products.index', compact('products', 'categories', 'search', 'categorySlug'));
    }

    public function show(string $locale, Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['category', 'images']);

        $relatedProducts = Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->with(['category', 'primaryImage'])
            ->latest()
            ->take(3)
            ->get();

        $waMessage = __('ui.catalog.wa_product_message', [
            'product' => $product->translated('name'),
        ]);
        $whatsappProductUrl = PublicHelper::whatsappUrl($waMessage);

        return view('public.products.show', compact('product', 'relatedProducts', 'whatsappProductUrl'));
    }
}
