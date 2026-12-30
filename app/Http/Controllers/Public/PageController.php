<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $testimonials = Testimonial::query()
            ->active()
            ->orderBy('sort_order')
            ->latest()
            ->take(6)
            ->get();

        return view('public.pages.about', compact('testimonials'));
    }

    public function wholesale(): View
    {
        $locale = app()->getLocale();
        $resellerMinQty = (int) Setting::getValue('reseller_min_qty', 10);
        $resellerDiscount = (float) Setting::getValue('reseller_discount_percent', 20);
        $wholesaleAllowMix = (string) Setting::getValue('wholesale_allow_mix_models', '1') === '1';
        $wholesaleMixNote = trim((string) Setting::getValue("wholesale_mix_note_{$locale}", ''));
        if ($wholesaleMixNote === '') {
            $wholesaleMixNote = trim((string) Setting::getValue('wholesale_mix_note_id', ''));
        }

        $wholesaleLeadTime = trim((string) Setting::getValue("wholesale_lead_time_{$locale}", ''));
        if ($wholesaleLeadTime === '') {
            $wholesaleLeadTime = trim((string) Setting::getValue('wholesale_lead_time_id', ''));
        }
        if ($wholesaleLeadTime === '') {
            $wholesaleLeadTime = $locale === 'en' ? '14 to 21 working days' : '14 hingga 21 hari kerja';
        }

        return view('public.pages.wholesale', compact(
            'resellerMinQty',
            'resellerDiscount',
            'wholesaleAllowMix',
            'wholesaleMixNote',
            'wholesaleLeadTime'
        ));
    }

    public function contact(): View
    {
        $locale = app()->getLocale();
        $resellerMinQty = (int) Setting::getValue('reseller_min_qty', 10);
        $whatsappNumber = (string) Setting::getValue('whatsapp_number', '6281238409120');

        $storeAddress = trim((string) Setting::getValue("store_address_{$locale}", ''));
        if ($storeAddress === '') {
            $storeAddress = trim((string) Setting::getValue('store_address_id', '')) ?: __('ui.nav.address');
        }

        $storeEmail = trim((string) Setting::getValue('store_email', '')) ?: __('ui.nav.email');

        $storeHours = trim((string) Setting::getValue("store_hours_{$locale}", ''));
        if ($storeHours === '') {
            $storeHours = trim((string) Setting::getValue('store_hours_id', '')) ?: __('ui.nav.hours');
        }

        $storeMapsUrl = trim((string) Setting::getValue('store_maps_url', ''));
        $storeMapsEmbedUrl = trim((string) Setting::getValue('store_maps_embed_url', ''));
        if ($storeMapsEmbedUrl !== '' && ! str_starts_with($storeMapsEmbedUrl, 'https://www.google.com/maps/embed')) {
            $storeMapsEmbedUrl = '';
        }

        return view('public.pages.contact', compact(
            'resellerMinQty',
            'whatsappNumber',
            'storeAddress',
            'storeEmail',
            'storeHours',
            'storeMapsUrl',
            'storeMapsEmbedUrl'
        ));
    }

    public function privacy(): View
    {
        $retentionDays = (int) Setting::getValue('visit_retention_days', 1095);
        $orderRetentionDays = (int) Setting::getValue('order_retention_days', 3650);

        return view('public.pages.privacy', compact('retentionDays', 'orderRetentionDays'));
    }
}
