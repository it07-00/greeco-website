@php
    $seoTitle = __('Đăng ký khóa học - Viện nghiên cứu và phát triển kinh tế xanh - Greeco');
    $seoDescription = __('Chọn khóa học phù hợp và đăng ký tham gia tại Viện nghiên cứu và phát triển kinh tế xanh - Greeco.');
    $canonical = website_route('course-registration.index');
    $indexable = false;
    $courseCategories = $courses
        ->pluck('category.name')
        ->filter()
        ->unique()
        ->values();

    if ($courseCategories->isEmpty()) {
        $courseCategories = $courses->pluck('title')->take(8)->values();
    }

    $coursesMeta = $courses->mapWithKeys(fn ($c) => [
        $c->slug => [
            'title' => $c->title,
            'category' => $c->category?->name ?: __('Khóa học chuyên đề'),
            'price' => $c->price ?: __('Liên hệ'),
            'description' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $c->description)), 160),
            'detailUrl' => website_route('slug.show', $c->slug),
        ],
    ]);
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/course-registrations.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <main class="course-picker-page" data-course-picker>
        <section class="picker-hero">
            <div class="course-picker-shell">
                <div class="picker-hero-grid">
                    <div>
                        <div class="picker-hero-kicker" data-picker-kicker>{{ __('Đăng ký khóa học tại Viện nghiên cứu và phát triển kinh tế xanh - Greeco') }}</div>
                        <h1 class="picker-hero-title" data-picker-title>
                            {{ __('Chọn khóa học bạn muốn đăng ký') }}
                        </h1>
                        <div class="picker-hero-actions" data-picker-actions>
                            <a class="picker-button picker-button-primary" href="#chon-khoa-hoc">
                                {{ __('Chọn khóa học') }}
                                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                            </a>
                            <a class="picker-button picker-button-secondary" href="{{ website_route('services.dao-tao') }}">
                                {{ __('Xem nội dung đào tạo') }}
                            </a>
                        </div>
                    </div>

                    <figure class="picker-hero-visual" data-picker-visual>
                        <img
                            src="{{ asset('assets/images/services/iso-9001-course.png') }}"
                            alt="{{ __('Chương trình đào tạo chuyên nghiệp tại GREECO') }}"
                            width="900"
                            height="1125"
                            loading="eager"
                            fetchpriority="high"
                        >
                    </figure>
                </div>
            </div>
        </section>

        @if ($courseCategories->isNotEmpty())
            <div class="picker-marquee" aria-label="{{ __('Các nhóm khóa học') }}">
                <div class="picker-marquee-track">
                    @foreach ([1, 2] as $group)
                        <div class="picker-marquee-group" @if ($group === 2) aria-hidden="true" @endif>
                            @foreach ($courseCategories as $category)
                                <span class="picker-marquee-item">{{ $category }}</span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <section class="picker-interest" id="chon-khoa-hoc">
            <div class="course-picker-shell">
                <div class="picker-section-heading">
                    <h2>{{ __('Chọn chương trình đào tạo phù hợp') }}</h2>
                </div>

                <div class="picker-bento" data-picker-panel>
                    <div class="picker-form-panel">
                        @if ($courses->isNotEmpty())
                            @php
                                $groupedCourses = $courses->groupBy(fn ($c) => $c->category?->name ?: __('Khóa học khác'));
                            @endphp
                            <form method="GET" action="{{ website_route('course-registration.index') }}">
                                @if(app()->getLocale() === 'en')<input type="hidden" name="lang" value="en">@endif

                                <div class="mb-3">
                                    <label class="picker-form-label" for="picker-search-input">
                                        {{ __('Tìm nhanh khóa học') }}
                                    </label>
                                    <div class="picker-search-wrap">
                                        <i class="fa-solid fa-magnifying-glass picker-search-icon" aria-hidden="true"></i>
                                        <input
                                            type="search"
                                            id="picker-search-input"
                                            class="picker-search-input"
                                            placeholder="{{ __('Nhập từ khóa (VD: ISO 14064, ESG, HSE, Workshop...)') }}"
                                            autocomplete="off"
                                        >
                                    </div>
                                </div>

                                <label class="picker-form-label" for="course">
                                    {{ __('Khóa học') }} <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <select class="picker-select" id="course" name="course" required>
                                    <option value="" selected disabled>{{ __('-- Chọn khóa học --') }}</option>
                                    @foreach ($groupedCourses as $categoryName => $group)
                                        <optgroup label="{{ $categoryName }}">
                                            @foreach ($group as $course)
                                                <option value="{{ $course->slug }}">
                                                    {{ $course->title }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <div class="small text-danger mt-1 d-none" id="picker-no-match">
                                    {{ __('Không tìm thấy khóa học khớp từ khóa. Vui lòng thử từ khóa khác.') }}
                                </div>

                                <div class="picker-course-preview d-none" id="picker-course-preview" aria-live="polite">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                        <span class="summary-meta-pill" id="preview-course-category"></span>
                                        <strong class="gc-price-accent small" id="preview-course-price"></strong>
                                    </div>
                                    <div class="fw-bold text-dark mb-1" id="preview-course-title"></div>
                                    <p class="small text-secondary mb-2" id="preview-course-desc"></p>
                                    <a href="#" target="_blank" rel="noopener" class="small fw-bold text-success text-decoration-none" id="preview-course-link">
                                        {{ __('Xem chi tiết đề cương khóa học') }} ↗
                                    </a>
                                </div>

                                <button class="picker-submit" type="submit">
                                    {{ __('Tiếp tục đăng ký') }}
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </button>
                            </form>
                        @else
                            <div class="alert alert-info mb-0" role="status">
                                {{ __('Hiện chưa có khóa học nào đang mở đăng ký. Vui lòng quay lại sau.') }}
                            </div>
                        @endif
                    </div>

                    <aside class="picker-context-panel">
                        <div class="text-center text-md-start">
                            <div class="qr-code-box bg-white p-2 rounded-3 d-inline-block shadow-sm my-2">
                                <img src="{{ website_route('course-registration.selection-qr', ['format' => 'png']) }}"
                                     alt="{{ __('Mã QR đăng ký khóa học') }}"
                                     width="130"
                                     height="130"
                                     class="d-block rounded">
                            </div>
                            <p class="small text-white-50 mb-0 mt-2">
                                {{ __('Quét mã QR để mở nhanh biểu mẫu đăng ký trên điện thoại.') }}
                            </p>
                        </div>
                        <a class="picker-context-link" href="{{ website_route('services.dao-tao') }}">
                            {{ __('Khám phá toàn bộ khóa học') }}
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </aside>
                </div>
            </div>
        </section>

        <section class="picker-desire">
            <div class="course-picker-shell">
                <div class="picker-steps">
                    <article class="picker-step" data-picker-step>
                        <span class="picker-step-number">01</span>
                        <div>
                            <h3>{{ __('Chọn khóa học') }}</h3>
                            <p>{{ __('Lựa chọn chương trình đào tạo phù hợp với nhu cầu.') }}</p>
                        </div>
                    </article>
                    <article class="picker-step" data-picker-step>
                        <span class="picker-step-number">02</span>
                        <div>
                            <h3>{{ __('Điền thông tin') }}</h3>
                            <p>{{ __('Cung cấp thông tin đăng ký cho cá nhân hoặc doanh nghiệp.') }}</p>
                        </div>
                    </article>
                    <article class="picker-step" data-picker-step>
                        <span class="picker-step-number">03</span>
                        <div>
                            <h3>{{ __('GREECO xác nhận') }}</h3>
                            <p>{{ __('Đội ngũ GREECO liên hệ xác nhận lịch học & học phí.') }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="picker-action">
            <div class="course-picker-shell">
                <div class="picker-action-inner">
                    <h2>{{ __('Sẵn sàng chọn khóa học phù hợp?') }}</h2>
                    <a class="picker-button" href="#chon-khoa-hoc">
                        {{ __('Bắt đầu đăng ký') }}
                        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    @if ($courses->isNotEmpty())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const coursesMeta = @json($coursesMeta);
                const selectEl = document.getElementById('course');
                const searchInput = document.getElementById('picker-search-input');
                const noMatchEl = document.getElementById('picker-no-match');
                const previewEl = document.getElementById('picker-course-preview');
                if (!selectEl) return;

                const originalGroups = Array.from(selectEl.querySelectorAll('optgroup')).map(function (group) {
                    return {
                        label: group.label,
                        options: Array.from(group.querySelectorAll('option')).map(function (opt) {
                            return { value: opt.value, text: opt.textContent.trim() };
                        }),
                    };
                });

                function updatePreview() {
                    const slug = selectEl.value;
                    const meta = slug && coursesMeta[slug];
                    if (!meta || !previewEl) {
                        previewEl?.classList.add('d-none');
                        return;
                    }
                    document.getElementById('preview-course-category').textContent = meta.category;
                    document.getElementById('preview-course-price').textContent = meta.price;
                    document.getElementById('preview-course-title').textContent = meta.title;
                    const descEl = document.getElementById('preview-course-desc');
                    descEl.textContent = meta.description || '';
                    descEl.classList.toggle('d-none', !meta.description);
                    document.getElementById('preview-course-link').href = meta.detailUrl;
                    previewEl.classList.remove('d-none');
                }

                selectEl.addEventListener('change', updatePreview);

                searchInput?.addEventListener('input', function () {
                    const keyword = this.value.trim().toLowerCase();
                    const currentVal = selectEl.value;

                    Array.from(selectEl.querySelectorAll('optgroup')).forEach(g => g.remove());

                    let matchCount = 0;
                    let firstMatchSlug = '';

                    originalGroups.forEach(function (group) {
                        const matched = group.options.filter(function (opt) {
                            return keyword === ''
                                || opt.text.toLowerCase().includes(keyword)
                                || group.label.toLowerCase().includes(keyword);
                        });
                        if (matched.length === 0) return;

                        const optgroup = document.createElement('optgroup');
                        optgroup.label = group.label;
                        matched.forEach(function (opt) {
                            const option = document.createElement('option');
                            option.value = opt.value;
                            option.textContent = opt.text;
                            if (opt.value === currentVal) option.selected = true;
                            optgroup.appendChild(option);
                            matchCount++;
                            if (!firstMatchSlug) firstMatchSlug = opt.value;
                        });
                        selectEl.appendChild(optgroup);
                    });

                    if (keyword !== '' && matchCount === 1 && firstMatchSlug) {
                        selectEl.value = firstMatchSlug;
                    } else if (!selectEl.querySelector(`option[value="${CSS.escape(currentVal)}"]`)) {
                        selectEl.selectedIndex = 0;
                    }

                    noMatchEl?.classList.toggle('d-none', matchCount > 0);
                    updatePreview();
                });
            });
        </script>
    @endif
@endpush
