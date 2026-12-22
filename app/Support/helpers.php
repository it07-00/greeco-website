<?php

use App\Models\Setting;

if (! function_exists('website_url')) {
    function website_url(string $url, ?string $locale = null): string
    {
        $parts = parse_url($url);
        if ($parts === false
            || (isset($parts['scheme']) && ! in_array($parts['scheme'], ['http', 'https'], true))
            || (isset($parts['host']) && $parts['host'] !== request()->getHost())
            || str_starts_with($url, '#')) {
            return $url;
        }

        parse_str($parts['query'] ?? '', $query);
        unset($query['lang']);
        if (($locale ?? app()->getLocale()) === 'en') {
            $query['lang'] = 'en';
        }

        return preg_replace('/[?#].*$/', '', $url)
            .($query ? '?'.http_build_query($query) : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}

if (! function_exists('website_route')) {
    function website_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return website_url(route($name, $parameters, $absolute));
    }
}

if (! function_exists('form_text')) {
    function form_text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::getValue($key, $default);
    }
}

if (! function_exists('versioned_asset')) {
    function versioned_asset(string $path): string
    {
        $publicPath = public_path($path);
        $version = is_file($publicPath) ? filemtime($publicPath) : null;

        return asset($path).($version ? "?v={$version}" : '');
    }
}

if (! function_exists('format_course_heading')) {
    function format_course_heading(?string $text): string
    {
        $raw = trim((string) $text);
        if ($raw === '' || app()->getLocale() === 'en') {
            return $raw;
        }

        $isAllCaps = mb_strtoupper($raw, 'UTF-8') === $raw
            && mb_strtolower($raw, 'UTF-8') !== $raw;

        if (! $isAllCaps) {
            return $raw;
        }

        $lowered = mb_strtolower($raw, 'UTF-8');
        $lowered = mb_strtoupper(mb_substr($lowered, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($lowered, 1, null, 'UTF-8');

        // Capitalize first letter after dash/colon separators ("Giai đoạn 1 – Khởi động...")
        $lowered = preg_replace_callback('/([–—:\-])\s+(\p{Ll})/u', static function (array $m): string {
            return $m[1].' '.mb_strtoupper($m[2], 'UTF-8');
        }, $lowered) ?? $lowered;

        $acronyms = [
            'greeco', 'iso', 'hse', 'qhse', 'esg', 'ghg', 'cbam', 'gri', 'epr',
            'lca', 'epd', 'leed', 'edge', 'lotus', 'cascale', 'higg', 'fem',
            'fslm', 'slcp', 'bsci', 'smeta', 'csr', 'psm', 'pdca', 'sop', 'kpi',
            'capa', 'ai', 'sBTi', 'sbti', 'tcfd', 'issb', 'ifrs', 'cop', 'unfccc',
        ];

        foreach ($acronyms as $acronym) {
            $upper = strtoupper($acronym);
            $lowered = preg_replace('/\b'.preg_quote(strtolower($acronym), '/').'\b/iu', $upper, $lowered) ?? $lowered;
        }

        return $lowered;
    }
}
