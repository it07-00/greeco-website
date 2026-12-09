<?php

namespace App\Http\Middleware;

use App\Models\WebsitePageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackWebsiteAnalytics
{
    private const BOT_PATTERN = '/bot|crawler|spider|slurp|curl|wget|python|headless|lighthouse|uptime|pingdom|facebookexternalhit|zalo/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        try {
            $today = now('Asia/Ho_Chi_Minh')->toDateString();
            $path = '/'.ltrim($request->path(), '/');
            if ($path === '//') {
                $path = '/';
            }

            $userAgent = (string) $request->userAgent();
            $ip = (string) $request->ip();
            $visitorHash = hash('sha256', $ip.'|'.$userAgent.'|'.$today.'|'.config('app.key'));

            WebsitePageView::create([
                'visited_date' => $today,
                'path' => Str::limit($path, 255, ''),
                'page_title' => $this->extractTitle($response),
                'locale' => app()->getLocale() === 'en' ? 'en' : 'vi',
                'visitor_hash' => $visitorHash,
                'device_type' => self::detectDeviceType($userAgent),
                'referrer_host' => $this->extractExternalReferrerHost($request),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Analytics must never interrupt page rendering.
        }

        return $response;
    }

    public static function detectDeviceType(string $userAgent): string
    {
        if (preg_match('/ipad|tablet|playbook|silk/i', $userAgent)) {
            return 'tablet';
        }

        if (preg_match('/mobile|android|iphone|ipod|blackberry|opera mini|iemobile/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }

        if ($response->getStatusCode() !== 200) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && ! str_contains(strtolower($contentType), 'text/html')) {
            return false;
        }

        if ($request->is(
            'admin',
            'admin/*',
            'livewire/*',
            'analytics/*',
            'sitemap.xml',
            'up',
            'eduquiz/admin',
            'eduquiz/admin/*',
            'assets/*',
            'storage/*',
            'build/*',
        )) {
            return false;
        }

        $userAgent = (string) $request->userAgent();
        if ($userAgent !== '' && preg_match(self::BOT_PATTERN, $userAgent)) {
            return false;
        }

        return true;
    }

    private function extractTitle(Response $response): ?string
    {
        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return null;
        }

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $content, $matches)) {
            $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

            return $title !== '' ? Str::limit($title, 255, '') : null;
        }

        return null;
    }

    private function extractExternalReferrerHost(Request $request): ?string
    {
        $referer = (string) $request->headers->get('referer', '');
        if ($referer === '') {
            return null;
        }

        $host = parse_url($referer, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        $currentHost = preg_replace('/^www\./i', '', (string) $request->getHost());
        $refHost = preg_replace('/^www\./i', '', strtolower($host));

        if ($refHost === strtolower((string) $currentHost)) {
            return null;
        }

        return Str::limit($refHost, 191, '');
    }
}
