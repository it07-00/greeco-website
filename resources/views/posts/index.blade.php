@php
    $pageNumber = max((int) request()->query('page', 1), 1);
    $hasActiveTag = filled($activeTag);
    $activeCategory = $activeCategory ?? '';
    $seoTitle = $hasActiveTag
        ? __('Tin tức về') . ' ' . $activeTag . ' ' . __('- Viện GREECO')
        : __('Tin tức & Sự kiện - Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO');
    $seoDescription = $hasActiveTag
        ? __('Các bài viết, tin tức và góc nhìn chuyên gia của Viện GREECO về') . ' ' . $activeTag . '.'
        : __('Cập nhật tin tức, sự kiện mới nhất về kinh tế xanh, biến đổi khí hậu và chuyển đổi phát triển bền vững tại Việt Nam.');

    if ($pageNumber > 1) {
        $seoTitle .= __(' - Trang ') . $pageNumber;
    }

    // Canonical always points to clean URL (no ?tag=) to avoid duplicate content.
    // Only ?page= is kept for paginated canonical.
    $canonical = website_route('posts.index', array_filter([
        'page' => $pageNumber > 1 ? $pageNumber : null,
    ]));

    // Tag-filtered pages should not be indexed — they are duplicates of the main listing.
    $indexable = !$hasActiveTag;

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Tin tức'), 'url' => website_route('posts.index')],
    ];

    $showFeatured = $pageNumber === 1 && !$hasActiveTag && $activeCategory === '' && $posts->count() >= 4;
    $featuredPost = $showFeatured ? $posts->first() : null;
    $spotlightSidePosts = $showFeatured ? $posts->slice(1, 5) : collect();
    $gridPosts = $showFeatured ? $posts->slice(6) : $posts;
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/posts.css') }}" rel="stylesheet" type="text/css">
@endpush

@if($posts->previousPageUrl())
    @push('seo')
        <link rel="prev" href="{{ $posts->previousPageUrl() }}">
    @endpush
@endif

@if($posts->nextPageUrl())
    @push('seo')
        <link rel="next" href="{{ $posts->nextPageUrl() }}">
    @endpush
@endif

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />
    <x-schema.post-list
        :items="$posts"
        :name="$seoTitle"
        :description="$seoDescription"
        :url="$canonical"
    />

    <div class="no-bottom no-top posts-index-page greeco-news-page" id="content">
        <div id="top"></div>

        <x-greeco-page-banner
            :title="__('Tin tức & Sự kiện')"
            :subtitle="__('Cập nhật góc nhìn chuyên gia, chính sách môi trường, ESG, kiểm kê khí nhà kính và các hoạt động nổi bật của Viện GREECO.')"
            :image="asset('assets/images/services/5.webp')"
            :breadcrumbs="$breadcrumbs"
        />

        <section class="greeco-news-main-section">
            <div class="greeco-news-container">
                <!-- Category Chips & Search Filter Bar -->
                <div class="posts-filter-bar greeco-posts-filter-bar greeco-news-toolbar">
                    <div class="posts-category-chips">
                        <a href="{{ website_route('posts.index', array_filter(['search' => $activeTag ?: null])) }}"
                            class="posts-cat-chip {{ $activeCategory === '' ? 'is-active' : '' }}">
                            {{ __('Tất cả') }}
                        </a>
                        @foreach($categories as $category)
                            <a href="{{ website_route('posts.index', array_filter(['category' => $category->slug, 'search' => $activeTag ?: null])) }}"
                                class="posts-cat-chip {{ $activeCategory === $category->slug ? 'is-active' : '' }}">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ website_route('posts.index') }}" class="posts-search-form">
                        @if (app()->getLocale() === 'en')
                            <input type="hidden" name="lang" value="en">
                        @endif
                        @if ($activeCategory !== '')
                            <input type="hidden" name="category" value="{{ $activeCategory }}">
                        @endif
                        <input
                            type="search"
                            name="search"
                            value="{{ $activeTag }}"
                            placeholder="{{ __('Tìm kiếm bài viết...') }}"
                            class="posts-search-input"
                        >
                        <button type="submit" class="posts-search-btn" aria-label="{{ __('Tìm kiếm') }}">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                    </form>
                </div>

                @if ($hasActiveTag || $activeCategory !== '')
                    <div class="posts-active-filter greeco-active-filter mb-4">
                        <span>
                            {{ __('Đang lọc theo:') }}
                            @if ($activeCategory !== '')
                                <strong>{{ optional($categories->firstWhere('slug', $activeCategory))->name ?? $activeCategory }}</strong>
                            @endif
                            @if ($hasActiveTag)
                                @if ($activeCategory !== '') • @endif
                                <strong>"{{ $activeTag }}"</strong>
                            @endif
                        </span>
                        <a href="{{ website_route('posts.index') }}" class="posts-clear-filter">
                            <i class="fa-solid fa-xmark me-1"></i>{{ __('Xóa lọc') }}
                        </a>
                    </div>
                @endif

                <!-- Featured Spotlight Block: Left Tall Gradient Card + Right 5 Horizontal List -->
                @if ($featuredPost)
                    @php
                        $featuredImg = $featuredPost->thumbnail
                            ? asset('storage/' . $featuredPost->thumbnail)
                            : asset('assets/images/blog/1.webp');
                        $featuredDate = ($featuredPost->published_at ?? $featuredPost->created_at)?->format('d/m/Y');
                        $featuredExcerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($featuredPost->excerpt ?: $featuredPost->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    @endphp
                    <div class="greeco-spotlight-block">
                        <div class="greeco-spotlight-heading-row">
                            <h2 class="greeco-spotlight-heading">{{ __('Tin tức nổi bật') }}</h2>
                        </div>

                        <div class="greeco-spotlight-grid">
                            {{-- Left Tall Gradient Hero Card --}}
                            <a href="{{ website_route('slug.show', $featuredPost->slug) }}" class="greeco-spotlight-hero">
                                <div class="greeco-spotlight-hero-top">
                                    <span class="greeco-spotlight-kicker">
                                        {{ $featuredPost->category?->name ?: __('Tin tức') }}
                                    </span>
                                    <h3 class="greeco-spotlight-hero-title">{{ $featuredPost->title }}</h3>
                                </div>

                                <div class="greeco-spotlight-hero-media">
                                    <img
                                        src="{{ $featuredImg }}"
                                        width="960"
                                        height="600"
                                        alt="{{ $featuredPost->title }}"
                                        loading="eager"
                                        decoding="async"
                                    >
                                </div>

                                @if ($featuredExcerpt !== '')
                                    <p class="greeco-spotlight-hero-excerpt">
                                        {{ Str::limit($featuredExcerpt, 230) }}
                                    </p>
                                @endif

                                @if ($featuredDate)
                                    <div class="greeco-spotlight-hero-date">
                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                        <span>{{ $featuredDate }}</span>
                                    </div>
                                @endif
                            </a>

                            {{-- Right Stacked Horizontal List (up to 5 items) --}}
                            <div class="greeco-spotlight-side">
                                <div class="greeco-spotlight-list">
                                    @foreach ($spotlightSidePosts as $sidePost)
                                        @php
                                            $sideImg = $sidePost->thumbnail
                                                ? asset('storage/' . $sidePost->thumbnail)
                                                : asset('assets/images/blog/' . (($loop->index % 6) + 1) . '.webp');
                                            $sideDate = ($sidePost->published_at ?? $sidePost->created_at)?->format('d/m/Y');
                                        @endphp
                                        <a href="{{ website_route('slug.show', $sidePost->slug) }}" class="greeco-spotlight-item">
                                            <div class="greeco-spotlight-item-media">
                                                <img
                                                    src="{{ $sideImg }}"
                                                    width="360"
                                                    height="225"
                                                    alt="{{ $sidePost->title }}"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            </div>
                                            <div class="greeco-spotlight-item-body">
                                                <h3 class="greeco-spotlight-item-title">{{ $sidePost->title }}</h3>
                                                @if ($sideDate)
                                                    <div class="greeco-spotlight-item-date">
                                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                                        <span>{{ $sideDate }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </a>
                                    @endforeach
                                </div>

                                @if ($gridPosts->isNotEmpty() || $posts->hasMorePages())
                                    <div class="greeco-spotlight-more-wrap">
                                        <a href="{{ $gridPosts->isNotEmpty() ? '#all-posts-grid' : $posts->nextPageUrl() }}" class="greeco-spotlight-more-btn">
                                            <span>{{ __('Xem thêm') }}</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- 3-Column News Card Grid -->
                @if ($gridPosts->isNotEmpty() || $posts->isEmpty())
                @if ($showFeatured && $gridPosts->isNotEmpty())
                    <div class="greeco-spotlight-heading-row mt-5" id="all-posts-grid">
                        <h2 class="greeco-spotlight-heading">{{ __('Bài viết mới cập nhật') }}</h2>
                    </div>
                @endif
                <div class="row g-4">
                    @if($posts->isNotEmpty())
                        @foreach($gridPosts as $post)
                            @php
                                $postImg = $post->thumbnail
                                    ? asset('storage/' . $post->thumbnail)
                                    : asset('assets/images/blog/' . (($loop->index % 6) + 1) . '.webp');
                                $postDate = ($post->published_at ?? $post->created_at)?->format('d/m/Y');
                                $postExcerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($post->excerpt ?: $post->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                            @endphp
                            <div class="col-lg-4 col-md-6">
                                <article class="greeco-news-card h-100">
                                    <a href="{{ website_route('slug.show', $post->slug) }}" class="greeco-news-card-media">
                                        <img
                                            src="{{ $postImg }}"
                                            width="640"
                                            height="480"
                                            class="greeco-news-card-img"
                                            alt="{{ $post->title }}"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                        @if ($post->category)
                                            <span class="greeco-news-card-cat-overlay">{{ $post->category->name }}</span>
                                        @endif
                                    </a>
                                    <div class="greeco-news-card-body">
                                        @if ($postDate)
                                            <div class="greeco-news-date-chip">
                                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                                <span>{{ $postDate }}</span>
                                            </div>
                                        @endif
                                        <h3 class="greeco-news-card-title">
                                            <a href="{{ website_route('slug.show', $post->slug) }}">{{ $post->title }}</a>
                                        </h3>
                                        @if ($postExcerpt !== '')
                                            <p class="greeco-news-card-excerpt">{{ Str::limit($postExcerpt, 125) }}</p>
                                        @endif
                                        <div class="greeco-news-card-footer">
                                            <a href="{{ website_route('slug.show', $post->slug) }}" class="greeco-news-read-more">
                                                <span>{{ __('Xem chi tiết') }}</span>
                                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    @else
                        <div class="col-12">
                            <div class="greeco-news-empty text-center py-5">
                                <i class="fa-regular fa-newspaper mb-3" aria-hidden="true"></i>
                                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Đang cập nhật danh sách bài viết...') }}</h3>
                                @if ($hasActiveTag || $activeCategory !== '')
                                    <a href="{{ website_route('posts.index') }}" class="greeco-pill-btn mt-2">
                                        <span>{{ __('Xem tất cả tin tức') }}</span>
                                        <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
                @endif

                @if($posts->hasPages())
                    <div class="pt-4 mt-2 d-flex justify-content-center greeco-pagination-wrap">
                        {{ $posts->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
