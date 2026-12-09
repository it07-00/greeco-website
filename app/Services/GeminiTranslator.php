<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiTranslator
{
    private const ENDPOINT_TEMPLATE = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function isConfigured(): bool
    {
        return filled(config('services.gemini.api_key'));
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

        $apiKey = (string) config('services.gemini.api_key');

        if (blank($apiKey)) {
            throw new RuntimeException('Chưa cấu hình GEMINI_API_KEY trong tệp .env.');
        }

        $model = (string) config('services.gemini.model', 'gemini-4-hydrogen');
        $timeout = max(10, (int) config('services.gemini.timeout', 60));
        $url = sprintf(self::ENDPOINT_TEMPLATE, rawurlencode($model));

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

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->acceptJson()
                ->asJson()
                ->post($url, [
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
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Không thể kết nối tới Gemini API: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            $apiMessage = data_get($response->json(), 'error.message');
            $status = $response->status();

            if ($status === 429) {
                throw new RuntimeException('Gemini API đang vượt giới hạn tốc độ (429). Vui lòng thử lại sau ít phút.');
            }

            if ($status === 401 || $status === 403) {
                throw new RuntimeException('Gemini API Key không hợp lệ hoặc chưa được cấp quyền ('.$status.').'.($apiMessage ? ' '.$apiMessage : ''));
            }

            throw new RuntimeException('Lỗi Gemini API (HTTP '.$status.'): '.($apiMessage ?: $response->body()));
        }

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
