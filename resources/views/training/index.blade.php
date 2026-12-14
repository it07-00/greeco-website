@php
    $pageNumber = max((int) request()->query('page', 1), 1);
    $hasFilters = filled($search) || filled($category);
    $seoTitle = __('Đào tạo & Bồi dưỡng Chuyên môn Bền vững - Viện GREECO');
    $seoDescription = __('Viện GREECO cung cấp các chương trình đào tạo và bồi dưỡng chuyên sâu, thực tiễn từ cơ bản đến nâng cao. Đội ngũ chuyên gia của chúng tôi hỗ trợ doanh nghiệp xây dựng năng lực nội tại, chuẩn hóa hệ thống quản lý và đáp ứng các tiêu chuẩn xuất khẩu khắt khe về phát triển bền vững và trung hòa carbon.');
    if ($pageNumber > 1) {
        $seoTitle .= ' - Trang ' . $pageNumber;
    }

    // Canonical always points to clean URL (no ?search= or ?category=) to avoid duplicate content.
    // Only ?page= is kept for paginated canonical.
    $canonical = website_route('services.dao-tao', array_filter([
        'page' => $pageNumber > 1 ? $pageNumber : null,
    ]));

    // Filtered pages should not be indexed — they are duplicates of the main listing.
    $indexable = !$hasFilters;

    $ogImage = asset('assets/images/services/iso-9001-course.png');
    $programItems = collect($programs->items());
    $firstCoursePosition = $programs->firstItem() ?? 1;

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Đào tạo & Bồi dưỡng'), 'url' => website_route('services.dao-tao')],
    ];

    $courseListSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => __('Chương trình đào tạo GREECO'),
        'itemListElement' => $programItems->values()->map(fn ($program, $index) => [
            '@type' => 'ListItem',
            'position' => $firstCoursePosition + $index,
            'name' => $program['title'],
            'url' => website_route('slug.show', $program['slug']),
        ])->all(),
    ];
@endphp

@extends('layouts.app')

@if($programs->previousPageUrl())
    @push('seo')
        <link rel="prev" href="{{ $programs->previousPageUrl() }}">
    @endpush
@endif

@if($programs->nextPageUrl())
    @push('seo')
        <link rel="next" href="{{ $programs->nextPageUrl() }}">
    @endpush
@endif

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/training-index.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />
    <x-schema.json-ld :data="$courseListSchema" />

    <div class="academy-catalog-page">
        <!-- Hero Section -->
        <section class="academy-hero-banner">
            <div class="container">
                <h1 class="academy-hero-title text-white mb-2">{{ __('Nâng cao năng lực Phát triển bền vững') }}</h1>
                <p class="academy-hero-copy text-white-50 max-width-600 mx-auto mb-3">
                    {{ __('Các khóa học chất lượng cao về ISO, HSE, ESG, Carbon giúp bạn và doanh nghiệp bứt phá trong kỷ nguyên xanh.') }}
                </p>

                <!-- Course Categories -->
                <div class="academy-category-panel my-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h2 class="fw-bold fs-6 mb-0 text-white">{{ __('Danh mục khóa học') }}</h2>
                        <a href="{{ website_route('services.dao-tao', array_filter(['search' => $search])) }}#chuong-trinh-dao-tao"
                            id="clear-category-filter" class="text-white fw-bold text-decoration-none small">
                            {{ __('Xem tất cả') }}
                        </a>
                    </div>

                    <div class="row row-cols-2 row-cols-md-4 g-2">
                        @foreach ($categories as $cat)
                            <div class="col">
                                <a href="{{ website_route('services.dao-tao', array_filter(['search' => $search, 'category' => $cat->slug])) }}#chuong-trinh-dao-tao"
                                    class="category-box h-100 {{ $category === $cat->slug ? 'active' : '' }}"
                                    data-category="{{ $cat->slug }}"
                                    aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}">
                                    <div class="category-icon-wrapper"
                                        style="background-color: {{ $cat->bg }}; color: {{ $cat->color }};">
                                        <i class="fa-solid {{ $cat->icon }}"></i>
                                    </div>
                                    <strong class="academy-heading small text-dark" style="font-size: 0.78rem; line-height: 1.3;">{{ $cat->name }}</strong>
                                    <span class="category-count">{{ $cat->courses_count }} {{ __('khóa học') }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Search box -->
                <div class="search-box-wrapper">
                    <form action="{{ website_route('services.dao-tao') }}" method="GET" id="search-courses-form" role="search">
                            @if(app()->getLocale() === 'en')<input type="hidden" name="lang" value="en">@endif
                        <input type="text" class="search-box-input" placeholder="{{ __('Tìm khóa học bạn quan tâm...') }}"
                            id="search-input" name="search" value="{{ $search }}" maxlength="100" autocomplete="off"
                            aria-autocomplete="list" aria-controls="course-search-suggestions" aria-expanded="false">
                        <input type="hidden" name="category" id="active-category-input" value="{{ $category }}">
                        <button type="submit" class="search-box-btn" aria-label="{{ __('Tìm kiếm') }}"><i
                                class="fa-solid fa-magnifying-glass"></i></button>
                    </form>
                    <div id="course-search-suggestions" class="course-search-suggestions"
                        role="listbox" aria-label="{{ __('Gợi ý khóa học') }}" aria-live="polite" hidden></div>
                </div>
            </div>
        </section>

        <!-- Featured Courses Section -->
        <section class="featured-courses-section" id="chuong-trinh-dao-tao">
            <div class="container">
                <div class="featured-courses-header">
                    <div>
                        <h2 class="featured-courses-title">{{ __('Khóa học nổi bật') }}</h2>
                        <span class="featured-courses-count" id="course-results-summary">{{ trans_choice('website.matching_courses', $programs->total()) }}</span>
                    </div>
                    <a
                        href="{{ website_route('contact', ['message' => __('Tôi muốn yêu cầu tư vấn thiết kế chương trình đào tạo riêng cho doanh nghiệp.')]) }}"
                        class="featured-courses-request"
                    >
                        {{ __('Yêu cầu chương trình riêng') }}
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                @include('training.partials.course-results', ['programs' => $programs])
            </div>
        </section>

        <!-- Testimonials Section -->
        <section class="py-5 bg-white">
            <div class="container py-lg-4 max-width-800">
                <h2 class="academy-heading fw-bold fs-4 text-center mb-5">{{ __('Học viên nói gì về GREECO') }}</h2>
                <div class="testimonial-bubble mx-auto mb-4">
                    <p class="text-dark italic mb-4">
                        {{ __('"Khóa học rất thực tế, giảng viên giàu kinh nghiệm, hỗ trợ nhiệt tình. Chứng chỉ của GREECO giúp ích rất nhiều cho công việc của tôi."') }}
                    </p>
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <span class="academy-icon-sm" style="width: 40px; height: 40px;"><i
                                    class="fa-solid fa-user"></i></span>
                            <div class="text-start">
                                <strong class="d-block academy-heading small">{{ __('Nguyễn Hoàng Nam') }}</strong>
                                <small class="text-dark" style="font-size: 0.75rem;">{{ __('Chuyên viên QHSE') }}</small>
                            </div>
                        </div>
                        <div class="course-rating-stars">
                            @for ($i = 0; $i < 5; $i++)
                                <i class="fa-solid fa-star"></i>
                            @endfor
                            <small class="fw-bold text-dark ms-2">5.0</small>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var searchForm = document.getElementById('search-courses-form');
            var searchInput = document.getElementById('search-input');
            var searchSuggestions = document.getElementById('course-search-suggestions');
            var categoryInput = document.getElementById('active-category-input');
            var resultsSummary = document.getElementById('course-results-summary');
            var categoryLinks = document.querySelectorAll('.category-box');
            var clearFilterLink = document.getElementById('clear-category-filter');
            var debounceTimer;
            var activeRequest;
            var suggestionsEnabled = false;

            function hideSearchSuggestions() {
                window.clearTimeout(debounceTimer);
                suggestionsEnabled = false;
                searchSuggestions.hidden = true;
                searchInput.setAttribute('aria-expanded', 'false');
            }

            function showSearchSuggestions(html) {
                suggestionsEnabled = true;
                searchSuggestions.innerHTML = html;
                searchSuggestions.hidden = false;
                searchInput.setAttribute('aria-expanded', 'true');
            }

            function showSearchSuggestionsLoading() {
                showSearchSuggestions(
                    '<div class="course-search-suggestions-loading">' +
                        '<span class="spinner-border spinner-border-sm text-success" aria-hidden="true"></span>' +
                        '<span>' + {{ \Illuminate\Support\Js::from(__('Đang tìm khóa học...')) }} + '</span>' +
                    '</div>'
                );
            }

            function setActiveCategory(category) {
                categoryInput.value = category;

                categoryLinks.forEach(function (link) {
                    var isActive = link.getAttribute('data-category') === category;
                    link.classList.toggle('active', isActive);
                    link.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
            }

            function buildUrl(pageUrl) {
                var url = new URL(pageUrl || searchForm.action, window.location.origin);
                var search = searchInput.value.trim();
                var category = categoryInput.value;

                if (!pageUrl) {
                    url.searchParams.delete('page');
                }

                if (search) {
                    url.searchParams.set('search', search);
                } else {
                    url.searchParams.delete('search');
                }

                if (category) {
                    url.searchParams.set('category', category);
                } else {
                    url.searchParams.delete('category');
                }

                return url;
            }

            function updateBrowserUrl(url) {
                var publicUrl = new URL(url.toString());
                publicUrl.hash = 'chuong-trinh-dao-tao';
                window.history.replaceState({}, '', publicUrl.toString());
            }

            function loadCourses(pageUrl, shouldScroll, shouldShowSuggestions) {
                window.clearTimeout(debounceTimer);
                var url = buildUrl(pageUrl);
                var currentResults = document.getElementById('course-results');
                var hasSearchQuery = searchInput.value.trim() !== '';

                if (activeRequest) {
                    activeRequest.abort();
                }

                if (shouldShowSuggestions && hasSearchQuery) {
                    showSearchSuggestionsLoading();
                }

                var requestController = new AbortController();
                activeRequest = requestController;
                currentResults.classList.add('is-loading');
                currentResults.setAttribute('aria-busy', 'true');

                fetch(url.toString(), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: requestController.signal
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Course search failed');
                        }

                        return response.json();
                    })
                    .then(function (payload) {
                        if (activeRequest !== requestController) {
                            return;
                        }
                        currentResults.outerHTML = payload.html;
                        resultsSummary.textContent = payload.summary;
                        updateBrowserUrl(url);

                        if (shouldShowSuggestions && suggestionsEnabled) {
                            if (hasSearchQuery) {
                                showSearchSuggestions(payload.suggestions_html);
                            } else {
                                hideSearchSuggestions();
                            }
                        }

                        if (shouldScroll) {
                            document.getElementById('chuong-trinh-dao-tao').scrollIntoView({
                                behavior: 'smooth',
                                block: 'start'
                            });
                        }
                    })
                    .catch(function (error) {
                        if (activeRequest !== requestController) {
                            return;
                        }
                        if (error.name !== 'AbortError') {
                            currentResults.classList.remove('is-loading');
                            currentResults.removeAttribute('aria-busy');

                            if (shouldShowSuggestions && suggestionsEnabled) {
                                showSearchSuggestions(
                                    '<div class="course-search-suggestions-empty">' +
                                        '<span>' + {{ \Illuminate\Support\Js::from(__('Không thể tải gợi ý. Vui lòng thử lại.')) }} + '</span>' +
                                    '</div>'
                                );
                            }
                        }
                    });
            }

            searchForm.addEventListener('submit', function (event) {
                event.preventDefault();
                hideSearchSuggestions();
                loadCourses(null, true, false);
            });

            searchInput.addEventListener('input', function () {
                window.clearTimeout(debounceTimer);

                if (searchInput.value.trim() === '') {
                    hideSearchSuggestions();
                } else {
                    showSearchSuggestionsLoading();
                }

                debounceTimer = window.setTimeout(function () {
                    loadCourses(null, false, searchInput.value.trim() !== '');
                }, 300);
            });

            searchInput.addEventListener('focus', function () {
                if (searchInput.value.trim() !== '') {
                    loadCourses(null, false, true);
                }
            });

            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    hideSearchSuggestions();
                }
            });

            categoryLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();

                    var selectedCategory = link.getAttribute('data-category');
                    var nextCategory = categoryInput.value === selectedCategory ? '' : selectedCategory;

                    setActiveCategory(nextCategory);
                    hideSearchSuggestions();
                    loadCourses(null, true, false);
                });
            });

            clearFilterLink.addEventListener('click', function (event) {
                event.preventDefault();
                setActiveCategory('');
                hideSearchSuggestions();
                loadCourses(null, true, false);
            });

            document.addEventListener('click', function (event) {
                var pageLink = event.target.closest('#course-results .pagination a');

                if (pageLink) {
                    event.preventDefault();
                    hideSearchSuggestions();
                    loadCourses(pageLink.href, true, false);
                }

                if (!event.target.closest('.search-box-wrapper')) {
                    hideSearchSuggestions();
                }
            });

            window.addEventListener('popstate', function () {
                var currentUrl = new URL(window.location.href);
                searchInput.value = currentUrl.searchParams.get('search') || '';
                setActiveCategory(currentUrl.searchParams.get('category') || '');
                hideSearchSuggestions();
                loadCourses(currentUrl.toString(), false, false);
            });
        });
    </script>
@endpush
