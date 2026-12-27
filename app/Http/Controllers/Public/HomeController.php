<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\WhatsappOrder;
use Illuminate\Support\Facades\DB;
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

        $soldTotals = DB::table('whatsapp_orders')
            ->select('product_id', DB::raw('SUM(quantity) AS total_unit'))
            ->where('status', WhatsappOrder::STATUS_CONFIRMED)
            ->groupBy('product_id')
            ->havingRaw('SUM(quantity) > 0');

        $bestSellingProducts = Product::query()
            ->select('products.*')
            ->joinSub($soldTotals, 'terjual', 'terjual.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->with(['category', 'primaryImage'])
            ->orderByDesc('terjual.total_unit')
            ->orderByDesc('products.id')
            ->take(3)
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

        return view('public.home', compact('favoriteProducts', 'bestSellingProducts', 'latestProducts', 'resellerMinQty', 'testimonials'));
    }
}
