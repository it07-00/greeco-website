@php
    $seoTitle = $course->meta_title ?: $course->title . ' ' . __('- Viện GREECO');
    $seoDescription = $course->meta_description ?: ($course->description ?: __('Thông tin chương trình đào tạo') . ' ' . $course->title . ' ' . __('tại Viện GREECO.'));
    $canonical = $course->canonical_url ?: website_route('slug.show', $course->slug);
    $ogImage = $course->og_image
        ? asset('storage/' . $course->og_image)
        : ($course->image ? asset('storage/' . $course->image) : asset('assets/images/services/iso-9001-course.png'));
    $indexable = $course->is_indexable;
    $relatedCourses = $relatedCourses ?? collect();

    $displayCourseTitle = format_course_heading($course->title);

    $breadcrumbs = array_values(array_filter([
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Đào tạo & Bồi dưỡng'), 'url' => website_route('services.dao-tao')],
        $course->category
            ? ['name' => $course->category->name, 'url' => website_route('services.dao-tao', ['category' => $course->category->slug])]
            : null,
        ['name' => $displayCourseTitle, 'url' => $canonical],
    ]));

    $rawDescriptionHtml = (string) ($course->description ?? '');
    $normalizedText = html_entity_decode(
        strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/div|\/li)>/i', "\n", $rawDescriptionHtml)),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    $plainDescription = trim((string) preg_replace('/[ \t]+/', ' ', $normalizedText));

    $rawLines = collect(preg_split('/[\r\n]+/', $plainDescription) ?: [])
        ->map(fn ($line) => trim((string) $line))
        ->filter()
        ->values();

    $heroHighlights = [];
    if ($rawLines->count() >= 2) {
        $heroHighlights = $rawLines
            ->map(fn ($line) => format_course_heading(trim((string) preg_replace('/^(?:Giai đoạn|Ngày|Phần|Module)?\s*\d+\s*[-–—\.\):]\s*/iu', '', $line))))
            ->filter()
            ->values()
            ->all();
    } elseif (preg_match_all('/(?:^|[\n\r\s])\d+\s*[-–—\.\)]\s+([^\n\r]+?)(?=(?:[\n\r\s]+\d+\s*[-–—\.\)]\s+)|$)/u', $plainDescription, $matches) && count($matches[1]) >= 2) {
        $heroHighlights = collect($matches[1])
            ->map(fn ($item) => format_course_heading(trim($item, " \t\n\r\0\x0B;.,-")))
            ->filter()
            ->values()
            ->all();
    }

    $normalizedChapters = [];
    $totalLessonsCount = 0;

    foreach (($chapters ?? []) as $idx => $chapter) {
        $rawChapterTitle = trim((string) ($chapter['title'] ?? ''));
        $cleanChapterTitle = trim((string) preg_replace('/^\d+(?:\.\d+)*\s*[\.\:\)\-–—]\s*/u', '', $rawChapterTitle));
        $formattedChapterTitle = format_course_heading($cleanChapterTitle !== '' ? $cleanChapterTitle : $rawChapterTitle);

        $chapterDuration = null;
        $filteredLessons = [];
        foreach (($chapter['lessons'] ?? []) as $lesson) {
            $lTitle = trim((string) ($lesson['title'] ?? ''));
            $lDuration = trim((string) ($lesson['duration'] ?? ''));
            if ($lTitle === '') {
                continue;
            }
            if (mb_stripos($lTitle, 'thời gian dự kiến') !== false && $lDuration !== '') {
                $chapterDuration = $lDuration;
                continue;
            }
            $filteredLessons[] = [
                'title' => format_course_heading($lTitle),
                'duration' => $lDuration !== '' ? $lDuration : null,
            ];
        }

        $totalLessonsCount += count($filteredLessons);
        $normalizedChapters[] = [
            'title' => $formattedChapterTitle,
            'duration' => $chapterDuration,
            'lessons' => $filteredLessons,
        ];
    }

    if (empty($heroHighlights) && !empty($normalizedChapters)) {
        $heroHighlights = collect($normalizedChapters)->pluck('title')->take(6)->all();
    }

    $heroLead = count($rawLines) === 1
        ? format_course_heading(\Illuminate\Support\Str::words($plainDescription, 42, '...'))
        : __('Chương trình đào tạo chuyên sâu của Viện GREECO được thiết kế bài bản theo tiêu chuẩn quốc tế và thực tiễn vận hành tại doanh nghiệp Việt Nam.');
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/training-show.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />
    <x-schema.course :course="$course" :url="$canonical" :image="$ogImage" />

    <div class="course-page course-detail-page">
        <section class="gc-detail-hero">
            <div class="container">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <ul class="gc-detail-breadcrumbs" aria-label="{{ __('Đường dẫn') }}">
                            @foreach ($breadcrumbs as $index => $crumb)
                                <li>
                                    @if ($index === count($breadcrumbs) - 1)
                                        <span class="is-current">{{ \Illuminate\Support\Str::limit($crumb['name'], 52) }}</span>
                                    @else
                                        <a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($course->category?->name || $course->tag)
                            <div class="gc-detail-badges">
                                @if ($course->category?->name)
                                    <span class="gc-topic-pill">{{ $course->category->name }}</span>
                                @endif
                                @if ($course->tag && $course->tag !== $course->category?->name)
                                    <span class="gc-topic-pill is-subtle">{{ $course->tag }}</span>
                                @endif
                            </div>
                        @endif

                        <h1 class="gc-detail-title">{{ $displayCourseTitle }}</h1>

                        <p class="gc-detail-lead">{{ $heroLead }}</p>

                        <div class="gc-detail-meta-bar">
                            <span class="gc-meta-item">
                                <i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>
                                {{ $course->instructor_name ?: __('Hội đồng Chuyên gia Viện GREECO') }}
                            </span>
                            @if (! empty($normalizedChapters))
                                <span class="gc-meta-sep" aria-hidden="true">·</span>
                                <span class="gc-meta-item">
                                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                    {{ count($normalizedChapters) }} {{ __('học phần') }}
                                    @if ($totalLessonsCount > 0)
                                        ({{ $totalLessonsCount }} {{ __('chuyên đề') }})
                                    @endif
                                </span>
                            @endif
                            <span class="gc-meta-sep" aria-hidden="true">·</span>
                            <span class="gc-meta-item">
                                <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                                {{ __('Chứng nhận Viện GREECO') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <nav class="gc-detail-tabs-bar" aria-label="{{ __('Mục lục khóa học') }}">
            <div class="container">
                <div class="gc-detail-tabs-list">
                    <a href="#gioi-thieu" class="gc-tab-link is-active" data-course-tab>{{ __('Giới thiệu & Mục tiêu') }}</a>
                    @if (! empty($normalizedChapters))
                        <a href="#noi-dung" class="gc-tab-link" data-course-tab>{{ __('Nội dung khóa học') }}</a>
                    @endif
                    <a href="#giang-vien" class="gc-tab-link" data-course-tab>{{ __('Đơn vị & Giảng viên') }}</a>
                    <a href="#course-registration" class="gc-tab-link" data-course-tab>{{ __('Đăng ký & Mã QR') }}</a>
                </div>
            </div>
        </nav>

        <section class="gc-detail-body">
            <div class="container">
                @if (session('success'))
                    <div class="alert alert-success border-0 shadow-sm mb-4" role="alert">
                        {{ session('success') }}
                    </div>
                @endif

                <div class="row g-4 align-items-start">
                    <div class="col-lg-8">
                        <section class="gc-content-card" id="gioi-thieu">
                            <h2 class="gc-section-title">{{ __('Trọng tâm & Giá trị khóa học mang lại') }}</h2>

                            @if (! empty($heroHighlights))
                                <ul class="gc-outcomes-grid">
                                    @foreach ($heroHighlights as $highlight)
                                        <li>
                                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                            <span>{{ $highlight }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif ($plainDescription !== '')
                                <p class="gc-prose-text mb-0">{{ format_course_heading($plainDescription) }}</p>
                            @endif

                            <div class="gc-benefits-strip">
                                <div class="gc-benefit-chip">
                                    <i class="fa-solid fa-file-signature" aria-hidden="true"></i>
                                    <span>{{ __('Tài liệu & biểu mẫu chuẩn hóa áp dụng ngay') }}</span>
                                </div>
                                <div class="gc-benefit-chip">
                                    <i class="fa-solid fa-award" aria-hidden="true"></i>
                                    <span>{{ __('Chứng nhận hoàn thành từ Viện GREECO') }}</span>
                                </div>
                                <div class="gc-benefit-chip">
                                    <i class="fa-solid fa-building-shield" aria-hidden="true"></i>
                                    <span>{{ __('Hỗ trợ đào tạo In-house tại doanh nghiệp') }}</span>
                                </div>
                            </div>
                        </section>

                        @if (! empty($normalizedChapters))
                            <div id="course-curriculum"></div>
                            <section class="gc-content-card" id="noi-dung">
                                <div class="gc-curriculum-head">
                                    <div>
                                        <h2 class="gc-section-title mb-1">{{ __('Nội dung khóa học') }}</h2>
                                        <p class="gc-curriculum-meta mb-0">
                                            <strong>{{ count($normalizedChapters) }}</strong> {{ __('học phần') }}
                                            @if ($totalLessonsCount > 0)
                                                <span class="mx-1">·</span>
                                                <strong>{{ $totalLessonsCount }}</strong> {{ __('bài / chuyên đề thực hành') }}
                                            @endif
                                        </p>
                                    </div>

                                    @if (count($normalizedChapters) > 1)
                                        <button
                                            type="button"
                                            class="gc-expand-all-btn"
                                            id="toggle-all-chapters-btn"
                                            data-expand-text="{{ __('Mở rộng tất cả') }}"
                                            data-collapse-text="{{ __('Thu gọn tất cả') }}"
                                            data-expanded="false"
                                        >
                                            {{ __('Mở rộng tất cả') }}
                                        </button>
                                    @endif
                                </div>

                                <div class="accordion gc-curriculum-accordion" id="curriculumAccordion">
                                    @foreach ($normalizedChapters as $index => $chapter)
                                        @php
                                            $isOpen = $index === 0;
                                            $lessonCount = count($chapter['lessons']);
                                        @endphp
                                        <article class="accordion-item gc-chapter-item">
                                            <h3 class="accordion-header" id="course-heading-{{ $index }}">
                                                <button
                                                    class="accordion-button {{ $isOpen ? '' : 'collapsed' }}"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#course-collapse-{{ $index }}"
                                                    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                                                    aria-controls="course-collapse-{{ $index }}"
                                                >
                                                    <span class="gc-chapter-head-main">
                                                        <span class="gc-chapter-badge">{{ __('Phần') }} {{ $index + 1 }}</span>
                                                        <span class="gc-chapter-title">{{ $chapter['title'] }}</span>
                                                    </span>
                                                    <span class="gc-chapter-head-meta">
                                                        @if ($lessonCount > 0)
                                                            <span>{{ $lessonCount }} {{ __('chuyên đề') }}</span>
                                                        @endif
                                                        @if (! empty($chapter['duration']))
                                                            <span class="gc-chapter-duration">
                                                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                                                {{ $chapter['duration'] }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                </button>
                                            </h3>
                                            <div
                                                id="course-collapse-{{ $index }}"
                                                class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}"
                                                aria-labelledby="course-heading-{{ $index }}"
                                            >
                                                <div class="accordion-body">
                                                    @forelse ($chapter['lessons'] as $lIdx => $lesson)
                                                        <div class="gc-lesson-row">
                                                            <div class="gc-lesson-left">
                                                                <span class="gc-lesson-icon" aria-hidden="true">
                                                                    <i class="fa-regular fa-circle-check"></i>
                                                                </span>
                                                                <span class="gc-lesson-num">{{ $index + 1 }}.{{ $lIdx + 1 }}</span>
                                                                <span class="gc-lesson-title">{{ $lesson['title'] }}</span>
                                                            </div>
                                                            @if (! empty($lesson['duration']))
                                                                <span class="gc-lesson-duration">{{ $lesson['duration'] }}</span>
                                                            @endif
                                                        </div>
                                                    @empty
                                                        <div class="gc-lesson-row">
                                                            <span class="text-secondary small">{{ __('Nội dung chi tiết được cung cấp trong đề cương đào tạo.') }}</span>
                                                        </div>
                                                    @endforelse
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        <section class="gc-content-card" id="giang-vien">
                            <h2 class="gc-section-title">{{ __('Chuyên gia & Đơn vị đào tạo') }}</h2>
                            <div class="gc-instructor-box">
                                <img
                                    src="{{ $course->instructor_image ? asset('storage/' . $course->instructor_image) : asset('assets/images/logo-emblem-cropped.png') }}"
                                    width="96"
                                    height="96"
                                    alt="{{ $course->instructor_name ?: 'Viện GREECO' }}"
                                    class="gc-instructor-avatar {{ $course->instructor_image ? '' : 'is-logo' }}"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div>
                                    <h3 class="gc-instructor-name">
                                        {{ $course->instructor_name ?: __('Hội đồng Chuyên gia Viện GREECO') }}
                                    </h3>
                                    <div class="gc-instructor-role">
                                        {{ $course->instructor_role ?: __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO)') }}
                                    </div>
                                    <p class="gc-instructor-bio mb-0">
                                        {{ $course->instructor_description ?: __('Đội ngũ giảng viên, chuyên gia đánh giá trưởng (Lead Auditor) và cố vấn kỹ thuật của Viện GREECO giàu kinh nghiệm triển khai thực tế các dự án ISO, HSE, Kiểm kê Khí nhà kính, ESG và Kinh tế tuần hoàn cho các doanh nghiệp và khu công nghiệp trên toàn quốc.') }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <section class="gc-content-card gc-qr-banner-card" id="course-registration">
                            <div class="gc-qr-banner-grid">
                                <div>
                                    <span class="gc-qr-kicker">{{ __('Đăng ký nhanh chóng') }}</span>
                                    <h2 class="gc-section-title mb-2">{{ __('Sẵn sàng đăng ký tham gia khóa học?') }}</h2>
                                    <p class="gc-prose-text mb-3">
                                        {{ __('Doanh nghiệp chỉ cần cử 1 người đại diện để nhận báo giá & đề cương chi tiết, danh sách học viên sẽ được chốt sau khi thống nhất báo giá.') }}
                                    </p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ website_route('course-registration.create', $course) }}" class="gc-cta-btn gc-cta-primary">
                                            {{ __('Đi đến form đăng ký') }}
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                        <a href="{{ website_route('contact', ['message' => __('Tôi cần tư vấn đào tạo In-house cho khóa học: ') . $course->title]) }}" class="gc-cta-btn gc-cta-outline">
                                            {{ __('Yêu cầu đào tạo In-house') }}
                                        </a>
                                    </div>
                                </div>

                                <div class="gc-qr-inline-card">
                                    <img
                                        src="{{ website_route('course-registration.qr', ['course' => $course, 'format' => 'png']) }}"
                                        alt="{{ __('Mã QR đăng ký khóa học') }} {{ $course->title }}"
                                        width="148"
                                        height="148"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                    <span>{{ __('Quét mã để đăng ký') }}</span>
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="col-lg-4">
                        <aside class="gc-sticky-enroll-card">
                            <div class="gc-enroll-thumb">
                                <img
                                    src="{{ $course->image ? asset('storage/' . $course->image) : asset('assets/images/services/iso-9001-course.png') }}"
                                    width="800"
                                    height="450"
                                    alt="{{ $course->title }}"
                                    fetchpriority="high"
                                    decoding="async"
                                >
                                @if ($course->discount)
                                    <span class="gc-enroll-discount-pill">{{ $course->discount }}</span>
                                @endif
                            </div>

                            <div class="gc-enroll-body">
                                <div class="gc-enroll-price-label">{{ __('Học phí khóa học') }}</div>
                                <div class="gc-enroll-price-row">
                                    <strong class="gc-enroll-price">{{ $course->price ?: __('Liên hệ') }}</strong>
                                    @if ($course->original_price)
                                        <del class="gc-enroll-old-price">{{ $course->original_price }}</del>
                                    @endif
                                </div>

                                <div class="d-grid gap-2 mt-3">
                                    <a href="{{ website_route('course-registration.create', $course) }}" class="gc-cta-btn gc-cta-primary w-100">
                                        {{ __('Đăng ký khóa học') }}
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                    @if (! empty($normalizedChapters))
                                        <a href="#noi-dung" class="gc-cta-btn gc-cta-outline w-100">
                                            <i class="fa-solid fa-list-check"></i>
                                            {{ __('Xem nội dung khóa học') }}
                                        </a>
                                    @endif
                                </div>

                                <ul class="gc-enroll-specs">
                                    @if (! empty($normalizedChapters))
                                        <li>
                                            <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                            <span><strong>{{ count($normalizedChapters) }} {{ __('học phần') }}</strong>{{ $totalLessonsCount > 0 ? ' · ' . $totalLessonsCount . ' ' . __('chuyên đề') : '' }}</span>
                                        </li>
                                    @endif
                                    <li>
                                        <i class="fa-solid fa-building-user" aria-hidden="true"></i>
                                        <span>{{ __('Hình thức: Public & In-house doanh nghiệp') }}</span>
                                    </li>
                                    <li>
                                        <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                                        <span>{{ __('Kèm bộ tài liệu, SOP & biểu mẫu thực hành') }}</span>
                                    </li>
                                    <li>
                                        <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                                        <span>{{ __('Chứng nhận đào tạo cấp bởi Viện GREECO') }}</span>
                                    </li>
                                </ul>
                            </div>
                        </aside>
                    </div>
                </div>

                @if ($relatedCourses->isNotEmpty())
                    <section class="gc-related-section">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="gc-section-title mb-0">{{ __('Khóa học cùng lĩnh vực') }}</h2>
                            <a href="{{ website_route('services.dao-tao', array_filter(['category' => $course->category?->slug])) }}" class="gc-all-courses-link">
                                {{ __('Xem tất cả khóa học') }} <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>

                        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                            @foreach ($relatedCourses as $rel)
                                <div class="col">
                                    <a href="{{ website_route('slug.show', $rel->slug) }}" class="gc-related-card h-100">
                                        <div class="gc-related-img">
                                            <img
                                                src="{{ $rel->image ? asset('storage/' . $rel->image) : asset('assets/images/services/iso-9001-course.png') }}"
                                                width="640"
                                                height="360"
                                                alt="{{ $rel->title }}"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </div>
                                        <div class="gc-related-body">
                                            <h3 class="gc-related-title">{{ format_course_heading($rel->title) }}</h3>
                                            <div class="gc-related-author">{{ $rel->instructor_name ?: __('Viện GREECO') }}</div>
                                            <div class="gc-related-price">{{ $rel->price ?: __('Liên hệ') }}</div>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </section>
    </div>

    <div class="course-mobile-action">
        <div class="course-mobile-price-col">
            <span class="course-mobile-price-label">{{ __('Học phí') }}</span>
            <strong class="course-mobile-price-val">{{ $course->price ?: __('Liên hệ') }}</strong>
        </div>
        <a href="{{ website_route('course-registration.create', $course) }}" class="gc-cta-btn gc-cta-primary">
            {{ __('Đăng ký khóa học') }}
        </a>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.body.classList.add('has-mobile-bottom-bar');

            var toggleAllBtn = document.getElementById('toggle-all-chapters-btn');
            var accordion = document.getElementById('curriculumAccordion');
            if (toggleAllBtn && accordion) {
                toggleAllBtn.addEventListener('click', function () {
                    var isExpanded = toggleAllBtn.getAttribute('data-expanded') === 'true';
                    var nextExpand = !isExpanded;
                    var panels = accordion.querySelectorAll('.accordion-collapse');
                    var buttons = accordion.querySelectorAll('.accordion-button');

                    panels.forEach(function (panel) {
                        if (window.bootstrap && window.bootstrap.Collapse) {
                            var instance = window.bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false });
                            nextExpand ? instance.show() : instance.hide();
                        } else {
                            panel.classList.toggle('show', nextExpand);
                        }
                    });

                    buttons.forEach(function (btn) {
                        btn.classList.toggle('collapsed', !nextExpand);
                        btn.setAttribute('aria-expanded', nextExpand ? 'true' : 'false');
                    });

                    toggleAllBtn.setAttribute('data-expanded', nextExpand ? 'true' : 'false');
                    toggleAllBtn.textContent = nextExpand
                        ? toggleAllBtn.getAttribute('data-collapse-text')
                        : toggleAllBtn.getAttribute('data-expand-text');
                });
            }

            var tabLinks = document.querySelectorAll('[data-course-tab]');
            tabLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    tabLinks.forEach(function (l) { l.classList.remove('is-active'); });
                    link.classList.add('is-active');
                });
            });
        });
    </script>
@endpush
