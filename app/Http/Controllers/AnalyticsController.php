<?php

namespace App\Http\Controllers;

use App\Http\Middleware\TrackWebsiteAnalytics;
use App\Models\WebsiteCtaClick;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

class AnalyticsController extends Controller
{
    public function trackCta(Request $request): Response
    {
        $validated = $request->validate([
            'cta_type' => ['required', 'string', 'max:40'],
            'cta_label' => ['nullable', 'string', 'max:191'],
            'target_url' => ['nullable', 'string', 'max:500'],
            'source_path' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'in:vi,en'],
        ]);

        $type = array_key_exists($validated['cta_type'], WebsiteCtaClick::TYPES)
            ? $validated['cta_type']
            : 'other';

        $label = trim((string) ($validated['cta_label'] ?? ''));
        if ($label === '') {
            $label = WebsiteCtaClick::labelForType($type);
        }

        $sourcePath = '/'.ltrim((string) ($validated['source_path'] ?? '/'), '/');
        if ($sourcePath === '//') {
            $sourcePath = '/';
        }

        try {
            $today = now('Asia/Ho_Chi_Minh')->toDateString();
            $userAgent = (string) $request->userAgent();
            $visitorHash = hash('sha256', ((string) $request->ip()).'|'.$userAgent.'|'.$today.'|'.config('app.key'));

            WebsiteCtaClick::create([
                'clicked_date' => $today,
                'cta_type' => $type,
                'cta_label' => Str::limit($label, 191, ''),
                'target_url' => filled($validated['target_url'] ?? null) ? Str::limit((string) $validated['target_url'], 500, '') : null,
                'source_path' => Str::limit($sourcePath, 255, ''),
                'locale' => ($validated['locale'] ?? 'vi') === 'en' ? 'en' : 'vi',
                'visitor_hash' => $visitorHash,
                'device_type' => TrackWebsiteAnalytics::detectDeviceType($userAgent),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Never fail client-side beacon requests.
        }

        return response()->noContent();
    }
}
