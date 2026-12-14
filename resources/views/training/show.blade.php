@php
    $seoTitle = $course->meta_title ?: $course->title . ' ' . __('- Viện GREECO');
    $seoDescription = $course->meta_description ?: ($course->description ?: __('Thông tin chương trình đào tạo') . ' ' . $course->title . ' ' . __('tại Viện GREECO.'));
    $canonical = $course->canonical_url ?: website_route('slug.show', $course->slug);
    $ogImage = $course->og_image
        ? asset('storage/' . $course->og_image)
        : ($course->image ? asset('storage/' . $course->image) : asset('assets/images/services/iso-9001-course.png'));
    $indexable = $course->is_indexable;

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Đào tạo & Bồi dưỡng'), 'url' => website_route('services.dao-tao')],
        ['name' => $course->title, 'url' => $canonical],
    ];

    $rawDescriptionHtml = (string) ($course->description ?? '');
    $normalizedText = html_entity_decode(
        strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/div|\/li)>/i', "\n", $rawDescriptionHtml)),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    $plainDescription = trim((string) preg_replace('/[ \t]+/', ' ', $normalizedText));

    $isAllCaps = $plainDescription !== ''
        && mb_strtoupper($plainDescription, 'UTF-8') === $plainDescription
        && mb_strtolower($plainDescription, 'UTF-8') !== $plainDescription;

    if ($isAllCaps && app()->getLocale() !== 'en') {
        $plainDescription = (string) \Illuminate\Support\Str::of($plainDescription)
            ->lower()
            ->ucfirst()
            ->replace(['iso', 'hse', 'esg', 'qhse', 'psm', 'pdca', 'ghg'], ['ISO', 'HSE', 'ESG', 'QHSE', 'PSM', 'PDCA', 'GHG']);
    }

    // Detect if the description is actually a numbered outline ("1 - ... 2 - ... 3 - ...")
    $heroHighlights = [];
    if (preg_match_all('/(?:^|[\n\r\s])\d+\s*[-–—\.\)]\s+([^\n\r]+?)(?=(?:[\n\r\s]+\d+\s*[-–—\.\)]\s+)|$)/u', $plainDescription, $matches) && count($matches[1]) >= 2) {
        $heroHighlights = collect($matches[1])
            ->map(fn ($item) => trim($item, " \t\n\r\0\x0B;.,-"))
            ->filter()
            ->values()
            ->all();
    }

    $heroDescription = $heroHighlights === []
        ? \Illuminate\Support\Str::words(preg_replace('/\s+/', ' ', $plainDescription), 40, '...')
        : '';
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/training-show.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />
    <x-schema.course :course="$course" :url="$canonical" :image="$ogImage" />

    <main class="course-page">
        <section class="course-hero">
            <div class="course-shell">
                <div class="course-hero-grid">
                    <div>
                        <ul class="course-breadcrumbs" aria-label="{{ __('Đường dẫn') }}">
                            @foreach ($breadcrumbs as $index => $crumb)
                                <li>
                                    @if ($index === count($breadcrumbs) - 1)
                                        <span>{{ $crumb['name'] }}</span>
                                    @else
                                        <a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        <h1 class="course-hero-title" data-course-hero-title>{{ $course->title }}</h1>

                        @if (! empty($heroHighlights))
                            <ul class="course-hero-highlights" data-course-hero-copy>
                                @foreach (array_slice($heroHighlights, 0, 4) as $highlight)
                                    <li>
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                        <span>{{ $highlight }}</span>
                                    </li>
                                @endforeach
                                @if (count($heroHighlights) > 4)
                                    <li class="course-hero-highlights-more">
                                        +{{ count($heroHighlights) - 4 }} {{ __('chuyên đề khác trong chương trình học') }}
                                    </li>
                                @endif
                            </ul>
                        @elseif ($heroDescription)
                            <p class="course-hero-copy" data-course-hero-copy>{{ $heroDescription }}</p>
                        @endif

                        <div class="course-hero-price">
                            <span>{{ __('Học phí') }}</span>
                            <strong>{{ $course->price ?: __('Liên hệ') }}</strong>
                            @if ($course->original_price)
                                <del>{{ $course->original_price }}</del>
                            @endif
                        </div>

                        <div class="course-hero-actions" data-course-hero-actions>
                            <a href="{{ website_route('course-registration.create', $course) }}" class="course-button course-button-primary">
                                {{ __('Đăng ký khóa học') }}
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                            <a href="{{ ! empty($chapters) ? '#course-curriculum' : '#course-registration' }}" class="course-button course-button-secondary">
                                {{ __('Xem nội dung') }}
                            </a>
                        </div>
                    </div>

                    <div class="course-hero-visual" data-scale-reveal>
                        <img
                            src="{{ $course->image ? asset('storage/' . $course->image) : asset('assets/images/services/iso-9001-course.png') }}"
                            width="1200"
                            height="800"
                            alt="{{ $course->title }}"
                            fetchpriority="high"
                            decoding="async"
                        >
                    </div>
                </div>
            </div>
        </section>

        @if (session('success'))
            <div class="course-shell pt-4">
                <div class="alert alert-success border-0 shadow-sm" role="alert">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (! empty($chapters))
            <section class="course-curriculum" id="course-curriculum">
                <div class="course-shell">
                    <div class="course-curriculum-grid" data-pin-container>
                        <div class="course-section-heading" data-pin-panel>
                            <h2>{{ __('Chương trình học') }}</h2>
                            <p>
                                {{ __('Nội dung được chia thành từng phần để học viên dễ theo dõi, thực hành và áp dụng vào tình huống thực tế.') }}
                            </p>
                        </div>

                        <div class="accordion course-accordion" id="curriculumAccordion">
                            @foreach ($chapters as $index => $chapter)
                                @php
                                    $rawChapterTitle = trim((string) ($chapter['title'] ?? ''));
                                    $cleanChapterTitle = trim((string) preg_replace('/^\d+(?:\.\d+)*\s*[\.\:\)\-–—]\s*/u', '', $rawChapterTitle));
                                    $displayChapterTitle = $cleanChapterTitle !== '' ? $cleanChapterTitle : $rawChapterTitle;
                                @endphp
                                <article class="accordion-item">
                                    <h3 class="accordion-header" id="course-heading-{{ $index }}">
                                        <button
                                            class="accordion-button collapsed"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#course-collapse-{{ $index }}"
                                            aria-expanded="false"
                                            aria-controls="course-collapse-{{ $index }}"
                                        >
                                            <span class="course-chapter-number">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                            <span>{{ $displayChapterTitle }}</span>
                                        </button>
                                    </h3>
                                    <div
                                        id="course-collapse-{{ $index }}"
                                        class="accordion-collapse collapse"
                                        aria-labelledby="course-heading-{{ $index }}"
                                        data-bs-parent="#curriculumAccordion"
                                    >
                                        <div class="accordion-body">
                                            @foreach (($chapter['lessons'] ?? []) as $lesson)
                                                <div class="course-lesson">
                                                    <div class="course-lesson-title">
                                                        <i class="fa-regular fa-circle-check"></i>
                                                        <span>{{ $lesson['title'] }}</span>
                                                    </div>
                                                    @if (! empty($lesson['duration']))
                                                        <span class="course-lesson-duration">{{ $lesson['duration'] }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if ($course->instructor_name)
            <section class="course-instructor">
                <div class="course-shell">
                    <article class="course-instructor-card">
                        <img
                            src="{{ $course->instructor_image ? asset('storage/' . $course->instructor_image) : asset('assets/images/team/1.webp') }}"
                            width="640"
                            height="640"
                            alt="{{ $course->instructor_name }}"
                            loading="lazy"
                            decoding="async"
                            data-scale-reveal
                        >
                        <div>
                            <h2>{{ $course->instructor_name }}</h2>
                            @if ($course->instructor_role)
                                <div class="course-instructor-role">{{ $course->instructor_role }}</div>
                            @endif
                            @if ($course->instructor_description)
                                <p class="course-instructor-description">{{ $course->instructor_description }}</p>
                            @endif
                        </div>
                    </article>
                </div>
            </section>
        @endif

        <section class="course-action-section" id="course-registration">
            <div class="course-shell">
                <div class="course-action-panel">
                    <div class="course-action-copy">
                        <h2>{{ __('Sẵn sàng tham gia khóa học?') }}</h2>
                        <p>
                            {{ __('Đăng ký trực tiếp trên website hoặc quét mã QR bằng điện thoại. GREECO sẽ liên hệ xác nhận lịch học, địa điểm và học phí.') }}
                        </p>
                        <a href="{{ website_route('course-registration.create', $course) }}" class="course-button course-button-primary">
                            {{ __('Đi đến form đăng ký') }}
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

                    <aside class="course-qr-card">
                        <div class="course-qr-frame">
                            <img
                                src="{{ website_route('course-registration.qr', ['course' => $course, 'format' => 'png']) }}"
                                alt="{{ __('Mã QR đăng ký khóa học') }} {{ $course->title }}"
                                width="240"
                                height="240"
                                class="course-qr-image"
                                loading="lazy"
                                decoding="async"
                            >
                        </div>
                        <h3 class="mb-0">{{ __('Quét mã để đăng ký') }}</h3>
                    </aside>
                </div>
            </div>
        </section>
    </main>

    <div class="course-mobile-action">
        <a href="{{ website_route('course-registration.create', $course) }}" class="course-button course-button-primary">
            {{ __('Đăng ký khóa học') }}
        </a>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.body.classList.add('has-mobile-bottom-bar');
        });
    </script>
@endpush
