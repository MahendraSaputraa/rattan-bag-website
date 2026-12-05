<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $resellerMinQty = (int) Setting::getValue('reseller_min_qty', 20);
        $resellerDiscount = (float) Setting::getValue('reseller_discount_percent', 15);

        return view('public.pages.about', compact('resellerMinQty', 'resellerDiscount'));
    }

    public function contact(): View
    {
        $resellerMinQty = (int) Setting::getValue('reseller_min_qty', 20);
        $whatsappNumber = (string) Setting::getValue('whatsapp_number', '6281238409120');

        return view('public.pages.contact', compact('resellerMinQty', 'whatsappNumber'));
    }

    public function privacy(): View
    {
        $retentionDays = (int) Setting::getValue('visit_retention_days', 365);

        return view('public.pages.privacy', compact('retentionDays'));
    }
}
