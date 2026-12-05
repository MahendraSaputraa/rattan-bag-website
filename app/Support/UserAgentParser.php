<?php

namespace App\Support;

class UserAgentParser
{
    private const BOT_PATTERNS = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'lighthouse',
        'headless',
        'curl',
        'wget',
        'python',
        'postman',
        'insomnia',
        'facebookexternalhit',
        'whatsapp',
        'telegrambot',
        'bingpreview',
    ];

    public static function isBot(?string $userAgent): bool
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return true;
        }

        $ua = strtolower($userAgent);

        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($ua, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public static function deviceType(?string $userAgent): string
    {
        $ua = strtolower((string) $userAgent);

        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
            return 'tablet';
        }

        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone') || str_contains($ua, 'ipod')) {
            return 'mobile';
        }

        return 'desktop';
    }
}
