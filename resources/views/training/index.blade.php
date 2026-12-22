@php
    $pageNumber = max((int) request()->query('page', 1), 1);
    $sort = $sort ?? 'popular';
    $totalActiveCourses = $totalActiveCourses ?? $programs->total();
    $hasFilters = filled($search) || filled($category);
    $activeCategoryObj = filled($category) ? $categories->firstWhere('slug', $category) : null;

    $seoTitle = __('Đào tạo & Bồi dưỡng Chuyên môn Bền vững - Viện GREECO');
    $seoDescription = __('Viện GREECO cung cấp các chương trình đào tạo và bồi dưỡng chuyên sâu, thực tiễn từ cơ bản đến nâng cao. Đội ngũ chuyên gia của chúng tôi hỗ trợ doanh nghiệp xây dựng năng lực nội tại, chuẩn hóa hệ thống quản lý và đáp ứng các tiêu chuẩn xuất khẩu khắt khe về phát triển bền vững và trung hòa carbon.');
    if ($pageNumber > 1) {
        $seoTitle .= ' - Trang ' . $pageNumber;
    }

    $canonical = website_route('services.dao-tao', array_filter([
        'page' => $pageNumber > 1 ? $pageNumber : null,
    ]));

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
        <section class="academy-hero-banner">
            <div class="container">
                <div class="gc-catalog-hero-grid">
                    <div>
                        <nav class="gc-breadcrumbs" aria-label="{{ __('Đường dẫn') }}">
                            <a href="{{ website_route('home') }}">{{ __('Trang chủ') }}</a>
                            <span class="gc-crumb-sep" aria-hidden="true">/</span>
                            <span class="gc-crumb-current">{{ __('Khóa học') }}</span>
                        </nav>

                        <h1 class="academy-hero-title" id="catalog-main-heading">
                            {{ $activeCategoryObj ? $activeCategoryObj->name : __('Tất cả khóa học') }}
                        </h1>
                        <p class="academy-hero-copy mb-0">
                            {{ __('Nâng cao năng lực Phát triển bền vững · Chương trình đào tạo thực tiễn từ Hội đồng Chuyên gia Viện GREECO') }}
                        </p>
                    </div>

                    <div class="gc-stat-badge-card">
                        <div class="gc-stat-badge-icon" aria-hidden="true">
                            <i class="fa-solid fa-book-open"></i>
                        </div>
                        <div>
                            <strong class="gc-stat-badge-title">{{ $totalActiveCourses }} {{ __('khóa học') }}</strong>
                            <span class="gc-stat-badge-sub">{{ __('Viện Nghiên cứu & Phát triển Kinh tế Xanh') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="featured-courses-section" id="chuong-trinh-dao-tao-wrap">
            <div class="container">
                <div class="gc-filter-card">
                    <div class="gc-filter-top">
                        <div class="gc-filter-left">
                            <span class="gc-filter-label">
                                <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                                {{ __('Danh mục khóa học') }}
                            </span>

                            <a href="{{ website_route('services.dao-tao', array_filter(['search' => $search])) }}#chuong-trinh-dao-tao"
                                id="clear-category-filter"
                                class="gc-cat-pill {{ $category === '' ? 'is-all-active' : '' }}">
                                {{ __('Tất cả') }}
                            </a>
                        </div>

                        <div class="gc-filter-right">
                            <div class="search-box-wrapper">
                                <form action="{{ website_route('services.dao-tao') }}" method="GET" id="search-courses-form" role="search">
                                    @if(app()->getLocale() === 'en')<input type="hidden" name="lang" value="en">@endif
                                    <i class="fa-solid fa-magnifying-glass search-leading-icon" aria-hidden="true"></i>
                                    <input type="text" class="search-box-input" placeholder="{{ __('Tìm khóa học bạn quan tâm...') }}"
                                        id="search-input" name="search" value="{{ $search }}" maxlength="100" autocomplete="off"
                                        aria-autocomplete="list" aria-controls="course-search-suggestions" aria-expanded="false">
                                    <input type="hidden" name="category" id="active-category-input" value="{{ $category }}">
                                    <input type="hidden" name="sort" id="active-sort-input" value="{{ $sort }}">
                                    <button type="submit" class="search-box-btn" aria-label="{{ __('Tìm kiếm') }}">
                                        {{ __('Tìm') }}
                                    </button>
                                </form>
                                <div id="course-search-suggestions" class="course-search-suggestions"
                                    role="listbox" aria-label="{{ __('Gợi ý khóa học') }}" aria-live="polite" hidden></div>
                            </div>

                            <div class="gc-sort-pill-wrap">
                                <i class="fa-solid fa-arrow-up-wide-short" aria-hidden="true"></i>
                                <label for="course-sort-select" class="visually-hidden">{{ __('Sắp xếp') }}</label>
                                <select id="course-sort-select" class="gc-sort-select">
                                    <option value="popular" @selected($sort === 'popular')>{{ __('Sắp xếp: Tiêu biểu') }}</option>
                                    <option value="newest" @selected($sort === 'newest')>{{ __('Sắp xếp: Mới cập nhật') }}</option>
                                    <option value="title" @selected($sort === 'title')>{{ __('Sắp xếp: Tên A → Z') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="gc-category-pills-row" aria-label="{{ __('Danh mục khóa học') }}">
                        @foreach ($categories as $cat)
                            <a href="{{ website_route('services.dao-tao', array_filter(['search' => $search, 'category' => $cat->slug])) }}#chuong-trinh-dao-tao"
                                class="category-box h-100{{ $category === $cat->slug ? ' active' : '' }}"
                                data-category="{{ $cat->slug }}"
                                data-category-name="{{ $cat->name }}"
                                aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}">
                                <span class="category-icon-dot" style="background-color: {{ $cat->bg ?: '#e6f4f1' }}; color: {{ $cat->color ?: '#0F513E' }};">
                                    <i class="fa-solid {{ $cat->icon ?: 'fa-graduation-cap' }}"></i>
                                </span>
                                <span class="category-pill-name">{{ $cat->name }}</span>
                                <span class="category-count">({{ $cat->courses_count }})</span>
                            </a>
                        @endforeach
                    </div>

                    <div class="gc-filter-bottom">
                        <div class="gc-results-meta">
                            <span class="gc-results-badge">{{ __('Khóa học nổi bật') }}</span>
                            <span class="featured-courses-count" id="course-results-summary">
                                {{ trans_choice('website.matching_courses', $programs->total()) }}
                            </span>
                        </div>
                        <a
                            href="{{ website_route('contact', ['message' => __('Tôi muốn yêu cầu tư vấn thiết kế chương trình đào tạo riêng cho doanh nghiệp.')]) }}"
                            class="featured-courses-request"
                        >
                            {{ __('Yêu cầu đào tạo In-house riêng') }}
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div id="chuong-trinh-dao-tao">
                    @include('training.partials.course-results', ['programs' => $programs])
                </div>
            </div>
        </section>

        <section class="gc-testimonial-section">
            <div class="container">
                <div class="gc-testimonial-card">
                    <div class="gc-testimonial-quote">
                        <span class="gc-results-badge mb-2 d-inline-block">{{ __('Viện Nghiên cứu và Phát triển Kinh tế Xanh · GREECO') }}</span>
                        <h2 class="gc-testimonial-heading">{{ __('Chuẩn mực đào tạo & bồi dưỡng sát thực tiễn doanh nghiệp') }}</h2>
                        <p class="gc-testimonial-text mb-3">
                            {{ __('Chương trình đào tạo được biên soạn và trực tiếp giảng dạy bởi Hội đồng Chuyên gia Viện GREECO, kết hợp chặt chẽ giữa tiêu chuẩn quốc tế (ISO, ESG, Kiểm kê KNK) với quy trình vận hành thực tế tại nhà máy và khu công nghiệp.') }}
                        </p>
                        <div class="d-flex align-items-center gap-3">
                            <span class="gc-avatar-circle"><i class="fa-solid fa-award"></i></span>
                            <div>
                                <strong class="d-block gc-author-name">{{ __('Hội đồng Khoa học & Chuyên gia Viện GREECO') }}</strong>
                                <span class="gc-author-role">{{ __('Cấp chứng nhận hoàn thành & bộ tài liệu biểu mẫu chuẩn hóa') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="gc-inhouse-cta-box">
                        <span class="gc-inhouse-kicker">{{ __('Đào tạo Doanh nghiệp') }}</span>
                        <h3>{{ __('Thiết kế khóa học In-house theo nhu cầu riêng') }}</h3>
                        <p>{{ __('Tùy biến thời lượng, tình huống thực hành và khảo sát trực tiếp tại nhà máy / khu công nghiệp.') }}</p>
                        <a href="{{ website_route('course-registration.index') }}" class="gc-btn-primary">
                            {{ __('Đăng ký nhận báo giá') }}
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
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
            var sortInput = document.getElementById('active-sort-input');
            var sortSelect = document.getElementById('course-sort-select');
            var resultsSummary = document.getElementById('course-results-summary');
            var mainHeading = document.getElementById('catalog-main-heading');
            var defaultHeadingText = {{ \Illuminate\Support\Js::from(__('Tất cả khóa học')) }};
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
                var activeLabel = defaultHeadingText;

                categoryLinks.forEach(function (link) {
                    var isActive = link.getAttribute('data-category') === category;
                    link.classList.toggle('active', isActive);
                    link.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    if (isActive && link.getAttribute('data-category-name')) {
                        activeLabel = link.getAttribute('data-category-name');
                    }
                });

                if (clearFilterLink) {
                    clearFilterLink.classList.toggle('is-all-active', category === '');
                }
                if (mainHeading) {
                    mainHeading.textContent = activeLabel;
                }
            }

            function buildUrl(pageUrl) {
                var url = new URL(pageUrl || searchForm.action, window.location.origin);
                var search = searchInput.value.trim();
                var category = categoryInput.value;
                var sort = sortInput ? sortInput.value : 'popular';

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

                if (sort && sort !== 'popular') {
                    url.searchParams.set('sort', sort);
                } else {
                    url.searchParams.delete('sort');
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

            if (sortSelect && sortInput) {
                sortSelect.addEventListener('change', function () {
                    sortInput.value = sortSelect.value;
                    hideSearchSuggestions();
                    loadCourses(null, false, false);
                });
            }

            categoryLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();

                    var selectedCategory = link.getAttribute('data-category');
                    var nextCategory = categoryInput.value === selectedCategory ? '' : selectedCategory;

                    setActiveCategory(nextCategory);
                    hideSearchSuggestions();
                    loadCourses(null, false, false);
                });
            });

            clearFilterLink.addEventListener('click', function (event) {
                event.preventDefault();
                setActiveCategory('');
                hideSearchSuggestions();
                loadCourses(null, false, false);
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
                if (sortInput && sortSelect) {
                    var s = currentUrl.searchParams.get('sort') || 'popular';
                    sortInput.value = s;
                    sortSelect.value = s;
                }
                setActiveCategory(currentUrl.searchParams.get('category') || '');
                hideSearchSuggestions();
                loadCourses(currentUrl.toString(), false, false);
            });
        });
    </script>
@endpush
