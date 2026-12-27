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
    public const ALLOWED_SORTS = ['harga_terendah', 'harga_tertinggi', 'nama_az', 'nama_za'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $rawSort = trim((string) $request->query('sort', ''));
        $sort = in_array($rawSort, self::ALLOWED_SORTS, true) ? $rawSort : '';

        $categories = Category::query()->orderBy('name_id')->get();

        $query = Product::query()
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
            ->latest();

        $nama = app()->getLocale() === 'en'
            ? "LOWER(COALESCE(NULLIF(TRIM(name_en), ''), name_id))"
            : 'LOWER(name_id)';

        match ($sort) {
            'harga_terendah' => $query->reorder('price', 'asc'),
            'harga_tertinggi' => $query->reorder('price', 'desc'),
            'nama_az' => $query->reorder()->orderByRaw("{$nama} ASC"),
            'nama_za' => $query->reorder()->orderByRaw("{$nama} DESC"),
            default => null,
        };

        $query->orderByDesc('id');

        $products = $query
            ->paginate(12)
            ->withQueryString();

        return view('public.products.index', compact('products', 'categories', 'search', 'categorySlug', 'sort'));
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
