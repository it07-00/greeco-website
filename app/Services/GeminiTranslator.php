<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiTranslator
{
    private const ENDPOINT_TEMPLATE = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    private const CURSOR_CACHE_KEY = 'gemini_translator:key_cursor';

    private const COOLDOWN_PREFIX = 'gemini_translator:cooldown:';

    private static int $inProcessCursor = 0;

    /**
     * Return all configured Gemini API keys (merging GEMINI_API_KEYS and GEMINI_API_KEY).
     *
     * @return array<int, string>
     */
    public function getApiKeys(): array
    {
        $configuredList = config('services.gemini.api_keys', []);

        if (is_string($configuredList)) {
            $configuredList = explode(',', $configuredList);
        }

        $keys = is_array($configuredList) ? $configuredList : [];
        $single = config('services.gemini.api_key');

        if (is_string($single) && trim($single) !== '') {
            $keys = array_merge($keys, explode(',', $single));
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($key): string => is_string($key) ? trim($key) : '',
            $keys,
        ))));
    }

    public function isConfigured(): bool
    {
        return $this->getApiKeys() !== [];
    }

    /**
     * Return ordered list of Gemini models to try (primary GEMINI_MODEL + GEMINI_FALLBACK_MODELS).
     *
     * @return array<int, string>
     */
    public function getModels(): array
    {
        $models = [];
        $primary = config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (is_string($primary) && trim($primary) !== '') {
            $models = array_merge($models, explode(',', $primary));
        }

        $fallbacks = config('services.gemini.fallback_models', [
            'gemini-3.5-flash-lite',
            'gemini-3.5-flash',
            'gemini-4-hydrogen',
        ]);

        if (is_string($fallbacks)) {
            $fallbacks = explode(',', $fallbacks);
        }

        if (is_array($fallbacks)) {
            $models = array_merge($models, $fallbacks);
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($model): string => is_string($model) ? trim($model) : '',
            $models,
        ))));
    }

    /**
     * Translate a single text or HTML string.
     */
    public function translateText(
        string $text,
        string $sourceLocale = 'vi',
        string $targetLocale = 'en',
        bool $isHtml = false,
        ?string $context = null,
    ): string {
        if (blank($text)) {
            return '';
        }

        $key = $isHtml ? 'content' : 'text';
        $result = $this->translateFields([$key => $text], $sourceLocale, $targetLocale, $context);

        return is_string($result[$key] ?? null) ? $result[$key] : '';
    }

    /**
     * Translate an associative array of content fields in a single Gemini API call.
     *
     * Supports plain strings, HTML strings, arrays of strings (e.g. tags),
     * and structured arrays (e.g. course curriculum).
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function translateFields(
        array $fields,
        string $sourceLocale = 'vi',
        string $targetLocale = 'en',
        ?string $context = null,
    ): array {
        $payload = $this->prepareFields($fields);

        if ($payload === []) {
            return [];
        }

        $apiKeys = $this->getApiKeys();

        if ($apiKeys === []) {
            throw new RuntimeException('Chưa cấu hình GEMINI_API_KEY hoặc GEMINI_API_KEYS trong tệp .env.');
        }

        $models = $this->getModels();
        $timeout = max(10, (int) config('services.gemini.timeout', 60));

        $sourceName = $this->localeName($sourceLocale);
        $targetName = $this->localeName($targetLocale);

        $systemInstruction = implode("\n", [
            "You are a professional bilingual translator for GREECO (Institute for Green Economy Research and Development - Viện Nghiên cứu và Phát triển Kinh tế Xanh).",
            "Translate the JSON values from {$sourceName} to {$targetName}.",
            'Rules:',
            '1. Return ONLY a valid JSON object with the exact same keys and structure as the input JSON.',
            '2. Preserve all HTML tags, attributes, classes, inline styles, links (href), and image sources (src) verbatim; translate only human-readable text inside HTML.',
            '3. Preserve brand names, acronyms, standards, and proper nouns (e.g. GREECO, ESG, ISO 14064, ISO 50001, HSE, GHG, CBAM, Net Zero, Vietnamese personal names).',
            '4. Use natural, formal, professional terminology appropriate for green economy, sustainability, environmental consulting, and corporate training.',
            '5. For array fields (such as tags or curriculum chapters/lessons), preserve the exact array length and object keys (title, lessons, duration). Keep numeric durations or codes unchanged, translating only units like "phút" -> "mins" or "giờ" -> "hours".',
            '6. For meta_title and meta_description, keep translations concise and SEO-friendly.',
            '7. For price strings like "Liên hệ", translate to "Contact us"; keep VND currency values readable (e.g. "1,500,000 VND").',
        ]);

        $userPrompt = ($context ? "Content type: {$context}\n" : '')
            ."Input JSON:\n"
            .json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $response = $this->postWithModelAndKeyRotation($models, $systemInstruction, $userPrompt, $apiKeys, $timeout);

        $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');

        if (blank($rawText)) {
            throw new RuntimeException('Gemini API không trả về nội dung bản dịch.');
        }

        $decoded = $this->decodeJsonObject($rawText);

        if (! is_array($decoded)) {
            throw new RuntimeException('Không thể đọc dữ liệu JSON trả về từ Gemini API.');
        }

        $translated = [];

        foreach ($payload as $key => $originalValue) {
            if (! array_key_exists($key, $decoded)) {
                continue;
            }

            $value = $decoded[$key];

            if (is_string($originalValue) && is_string($value)) {
                $translated[$key] = trim($value);
            } elseif (is_array($originalValue) && is_array($value)) {
                $translated[$key] = $this->normalizeTranslatedArray($key, $value);
            }
        }

        return $translated;
    }

    /**
     * Try each configured model in order; for each model, rotate across all API keys.
     * Automatically falls back to the next free model when all keys hit 429/503/404.
     *
     * @param  array<int, string>  $models
     * @param  array<int, string>  $apiKeys
     */
    private function postWithModelAndKeyRotation(
        array $models,
        string $systemInstruction,
        string $userPrompt,
        array $apiKeys,
        int $timeout,
    ): Response {
        $lastError = null;
        $totalModels = count($models);

        foreach ($models as $modelIndex => $model) {
            $url = sprintf(self::ENDPOINT_TEMPLATE, rawurlencode($model));
            $requestBody = $this->buildRequestBody($model, $systemInstruction, $userPrompt);

            try {
                return $this->postWithKeyRotation($model, $url, $requestBody, $apiKeys, $timeout);
            } catch (RuntimeException $e) {
                $lastError = $e->getMessage();
                $canFallbackModel = str_contains($lastError, '(429)')
                    || str_contains($lastError, 'HTTP 503')
                    || str_contains($lastError, 'HTTP 404');

                if ($canFallbackModel && $modelIndex + 1 < $totalModels) {
                    continue;
                }

                throw $e;
            }
        }

        throw new RuntimeException($lastError ?? 'Không thể gọi Gemini API.');
    }

    /**
     * Build request payload compatible with both Gemini and Gemma models.
     *
     * @return array<string, mixed>
     */
    private function buildRequestBody(string $model, string $systemInstruction, string $userPrompt): array
    {
        if (str_starts_with(strtolower($model), 'gemma-')) {
            return [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $systemInstruction."\n\n".$userPrompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 8192,
                ],
            ];
        }

        return [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 8192,
                'responseMimeType' => 'application/json',
            ],
        ];
    }

    /**
     * Send request to Gemini API, automatically rotating across configured API keys
     * and failing over immediately when a key hits 429/401/403.
     *
     * @param  array<string, mixed>  $requestBody
     * @param  array<int, string>  $apiKeys
     */
    private function postWithKeyRotation(string $model, string $url, array $requestBody, array $apiKeys, int $timeout): Response
    {
        $orderedKeys = $this->orderKeysForRequest($model, $apiKeys);
        $lastError = null;
        $totalKeys = count($orderedKeys);

        foreach ($orderedKeys as $index => $apiKey) {
            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->acceptJson()
                    ->asJson()
                    ->post($url, $requestBody);
            } catch (ConnectionException $e) {
                throw new RuntimeException('Không thể kết nối tới Gemini API: '.$e->getMessage(), 0, $e);
            }

            if ($response->successful()) {
                return $response;
            }

            $status = $response->status();
            $apiMessage = data_get($response->json(), 'error.message');

            if ($status === 429) {
                $this->markKeyCooldown($model, $apiKey, 60);
                $lastError = $totalKeys > 1
                    ? "Tất cả {$totalKeys} Gemini API key đang vượt giới hạn tốc độ (429) trên model {$model}. Vui lòng thử lại sau ít phút hoặc thêm API key mới."
                    : "Gemini API đang vượt giới hạn tốc độ (429) trên model {$model}. Vui lòng thử lại sau ít phút.";

                if ($index + 1 < $totalKeys) {
                    continue;
                }

                throw new RuntimeException($lastError);
            }

            if ($status === 401 || $status === 403) {
                $this->markKeyCooldown($model, $apiKey, 300);
                $lastError = 'Gemini API Key không hợp lệ hoặc chưa được cấp quyền ('.$status.').'.($apiMessage ? ' '.$apiMessage : '');

                if ($index + 1 < $totalKeys) {
                    continue;
                }

                throw new RuntimeException($lastError);
            }

            throw new RuntimeException('Lỗi Gemini API (HTTP '.$status.'): '.($apiMessage ?: $response->body()));
        }

        throw new RuntimeException($lastError ?? 'Không thể gọi Gemini API.');
    }

    /**
     * Order keys using round-robin cursor, pushing keys on cooldown to the end.
     *
     * @param  array<int, string>  $apiKeys
     * @return array<int, string>
     */
    private function orderKeysForRequest(string $model, array $apiKeys): array
    {
        $count = count($apiKeys);

        if ($count <= 1) {
            return $apiKeys;
        }

        $startIndex = $this->nextCursor($count);
        $rotated = [];

        for ($i = 0; $i < $count; $i++) {
            $rotated[] = $apiKeys[($startIndex + $i) % $count];
        }

        $ready = [];
        $cooling = [];

        foreach ($rotated as $key) {
            if ($this->isKeyCoolingDown($model, $key)) {
                $cooling[] = $key;
            } else {
                $ready[] = $key;
            }
        }

        return array_merge($ready, $cooling);
    }

    private function nextCursor(int $count): int
    {
        if (app()->runningUnitTests()) {
            $index = self::$inProcessCursor % $count;
            self::$inProcessCursor++;

            return $index;
        }

        try {
            $next = Cache::increment(self::CURSOR_CACHE_KEY);

            if ($next === false || (int) $next < 1) {
                Cache::put(self::CURSOR_CACHE_KEY, 1, now()->addDay());
                $next = 1;
            }

            return (((int) $next - 1) % $count + $count) % $count;
        } catch (\Throwable) {
            $index = self::$inProcessCursor % $count;
            self::$inProcessCursor++;

            return $index;
        }
    }

    private function markKeyCooldown(string $model, string $apiKey, int $seconds): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        try {
            Cache::put(self::COOLDOWN_PREFIX.sha1($model.'|'.$apiKey), true, now()->addSeconds($seconds));
        } catch (\Throwable) {
            // Ignore cache failures; in-request rotation still works.
        }
    }

    private function isKeyCoolingDown(string $model, string $apiKey): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        try {
            return Cache::has(self::COOLDOWN_PREFIX.sha1($model.'|'.$apiKey));
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Filter and normalize fields before sending to Gemini.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function prepareFields(array $fields): array
    {
        $prepared = [];

        foreach ($fields as $key => $value) {
            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed !== '') {
                    $prepared[$key] = $trimmed;
                }

                continue;
            }

            if (is_array($value) && $value !== []) {
                if ($key === 'curriculum') {
                    $normalized = $this->normalizeCurriculum($value);
                    if ($normalized !== []) {
                        $prepared[$key] = $normalized;
                    }
                } else {
                    $list = array_values(array_filter(
                        array_map(fn ($item) => is_string($item) ? trim($item) : null, $value),
                        fn ($item) => filled($item),
                    ));
                    if ($list !== []) {
                        $prepared[$key] = $list;
                    }
                }
            }
        }

        return $prepared;
    }

    /**
     * Normalize Filament repeater curriculum state (which may use UUID keys) into a clean list.
     *
     * @param  array<int|string, mixed>  $curriculum
     * @return array<int, array{title: string, lessons: array<int, array{title: string, duration: string}>}>
     */
    private function normalizeCurriculum(array $curriculum): array
    {
        $chapters = [];

        foreach ($curriculum as $chapter) {
            if (! is_array($chapter)) {
                continue;
            }

            $title = trim((string) ($chapter['title'] ?? ''));
            $rawLessons = is_array($chapter['lessons'] ?? null) ? $chapter['lessons'] : [];
            $lessons = [];

            foreach ($rawLessons as $lesson) {
                if (! is_array($lesson)) {
                    continue;
                }

                $lessonTitle = trim((string) ($lesson['title'] ?? ''));
                $duration = trim((string) ($lesson['duration'] ?? ''));

                if ($lessonTitle !== '' || $duration !== '') {
                    $lessons[] = [
                        'title' => $lessonTitle,
                        'duration' => $duration,
                    ];
                }
            }

            if ($title !== '' || $lessons !== []) {
                $chapters[] = [
                    'title' => $title,
                    'lessons' => $lessons,
                ];
            }
        }

        return $chapters;
    }

    /**
     * @param  array<int|string, mixed>  $value
     * @return array<int, mixed>
     */
    private function normalizeTranslatedArray(string $key, array $value): array
    {
        if ($key === 'curriculum') {
            return $this->normalizeCurriculum($value);
        }

        return array_values(array_filter(
            array_map(fn ($item) => is_string($item) ? trim($item) : null, $value),
            fn ($item) => filled($item),
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonObject(string $rawText): ?array
    {
        $cleaned = trim($rawText);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $cleaned, $matches)) {
            $cleaned = trim($matches[1]);
        }

        $decoded = json_decode($cleaned, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function localeName(string $locale): string
    {
        return match (strtolower($locale)) {
            'vi', 'vi_vn' => 'Vietnamese',
            'en', 'en_us', 'en_gb' => 'English',
            default => $locale,
        };
    }
}
