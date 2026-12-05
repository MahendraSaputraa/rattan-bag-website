<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

class PublicHelper
{
    public static function whatsappUrl(?string $message = null): string
    {
        $number = preg_replace('/\D+/', '', (string) Setting::getValue('whatsapp_number', '6281238409120'));
        $base = "https://wa.me/{$number}";

        if (filled($message)) {
            return $base . '?text=' . rawurlencode($message);
        }

        return $base;
    }

    public static function switchLocaleUrl(Request $request, string $targetLocale): string
    {
        $segments = $request->segments();

        if (isset($segments[0]) && in_array($segments[0], ['id', 'en'], true)) {
            $segments[0] = $targetLocale;
        } else {
            array_unshift($segments, $targetLocale);
        }

        $path = '/' . implode('/', $segments);
        $query = $request->getQueryString();

        return $query ? "{$path}?{$query}" : $path;
    }
}
