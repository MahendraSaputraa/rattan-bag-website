<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $favoriteProducts = Product::query()
            ->active()
            ->favorite()
            ->with(['category', 'primaryImage'])
            ->orderedForFavorites()
            ->take(Product::MAX_FAVORITES)
            ->get();

        $latestProducts = Product::query()
            ->active()
            ->with(['category', 'primaryImage'])
            ->latest()
            ->take(6)
            ->get();

        $resellerMinQty = (int) Setting::getValue('reseller_min_qty', 10);

        $testimonials = Testimonial::query()
            ->active()
            ->orderBy('sort_order')
            ->latest()
            ->take(6)
            ->get();

        return view('public.home', compact('favoriteProducts', 'latestProducts', 'resellerMinQty', 'testimonials'));
    }
}
