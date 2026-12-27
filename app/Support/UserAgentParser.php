<?php

namespace App\Support;

use Illuminate\Http\Request;
use Jaybizzle\CrawlerDetect\CrawlerDetect;

class UserAgentParser
{
    private static ?CrawlerDetect $crawlerDetect = null;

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
        'gptbot',
        'chatgpt',
        'oai-searchbot',
        'claudebot',
        'anthropic',
        'bytespider',
        'petalbot',
        'amazonbot',
        'ccbot',
        'perplexity',
        'ahrefs',
        'semrush',
        'mj12',
        'dotbot',
        'yandex',
        'baidu',
        'sogou',
        'exabot',
        'duckduck',
        'applebot',
        'bingbot',
        'googlebot',
        'google-inspectiontool',
        'googleother',
        'meta-external',
        'twitterbot',
        'linkedinbot',
        'slackbot',
        'discordbot',
        'pinterest',
        'ia_archiver',
        'archive.org',
        'go-http-client',
        'java/',
        'okhttp',
        'apache-httpclient',
        'node-fetch',
        'axios',
        'undici',
        'got/',
        'guzzle',
        'aiohttp',
        'httpx',
        'ruby',
        'perl',
        'php/',
        'libwww',
        'lwp-',
        'scrapy',
        'mechanize',
        'httrack',
        'puppeteer',
        'playwright',
        'selenium',
        'webdriver',
        'phantomjs',
        'pagespeed',
        'gtmetrix',
        'uptime',
        'monitor',
        'pingdom',
        'statuscake',
        'datadog',
        'newrelic',
        'betterstack',
        'hetrix',
        'check_http',
        'healthcheck',
        'zgrab',
        'censys',
        'shodan',
        'nuclei',
        'nikto',
        'sqlmap',
        'wpscan',
        'masscan',
        'nmap',
        'scanner',
        'probe',
        'preview',
        'prerender',
        'validator',
        'w3c',
        'feed',
        'rss',
        'kube-probe',
        'elb-healthchecker',
        'uptimerobot',
        'freshping',
        'cron-job',
        'health',
        'cloudflare',
        'railway',
        'render/',
        'fly.io',
        'node/',
        'deno/',
        'bun/',
    ];

    public static function isBot(?string $userAgent): bool
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return true;
        }

        if (self::crawlerDetect()->isCrawler($userAgent)) {
            return true;
        }

        $ua = strtolower($userAgent);

        if (! str_contains($ua, 'mozilla/') && ! str_contains($ua, 'opera/')) {
            return true;
        }

        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($ua, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public static function isPrefetchRequest(Request $request): bool
    {
        foreach (['Sec-Purpose', 'Purpose', 'X-Purpose', 'X-Moz'] as $header) {
            $value = strtolower((string) $request->header($header, ''));
            if ($value !== '' && (str_contains($value, 'prefetch') || str_contains($value, 'prerender') || str_contains($value, 'preview'))) {
                return true;
            }
        }

        return false;
    }

    private static function crawlerDetect(): CrawlerDetect
    {
        return self::$crawlerDetect ??= new CrawlerDetect;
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
