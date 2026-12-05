<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $latestProducts = Product::query()
            ->active()
            ->with(['category', 'primaryImage'])
            ->latest()
            ->take(6)
            ->get();

        $resellerMinQty = (int) Setting::getValue('reseller_min_qty', 20);

        return view('public.home', compact('latestProducts', 'resellerMinQty'));
    }
}
