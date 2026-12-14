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
    $gridPosts = $showFeatured ? $posts->slice(1) : $posts;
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

                <!-- Featured Spotlight Article (Page 1, Unfiltered) -->
                @if ($featuredPost)
                    @php
                        $featuredImg = $featuredPost->thumbnail
                            ? asset('storage/' . $featuredPost->thumbnail)
                            : asset('assets/images/blog/1.webp');
                        $featuredDate = ($featuredPost->published_at ?? $featuredPost->created_at)?->format('d/m/Y');
                        $featuredExcerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($featuredPost->excerpt ?: $featuredPost->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    @endphp
                    <article class="greeco-news-featured">
                        <div class="greeco-news-featured-grid">
                            <div class="greeco-news-featured-col-media">
                                <a href="{{ website_route('slug.show', $featuredPost->slug) }}" class="greeco-news-featured-media">
                                    <img
                                        src="{{ $featuredImg }}"
                                        width="1024"
                                        height="680"
                                        class="greeco-news-featured-img"
                                        alt="{{ $featuredPost->title }}"
                                        loading="eager"
                                        decoding="async"
                                    >
                                    <span class="greeco-news-featured-badge">{{ __('Nổi bật') }}</span>
                                </a>
                            </div>
                            <div class="greeco-news-featured-body">
                                <div class="greeco-news-meta-row mb-3">
                                    @if ($featuredPost->category)
                                        <span class="greeco-news-cat-pill">{{ $featuredPost->category->name }}</span>
                                    @endif
                                    @if ($featuredDate)
                                        <span class="greeco-news-date-text">
                                            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>{{ $featuredDate }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="greeco-news-featured-title">
                                    <a href="{{ website_route('slug.show', $featuredPost->slug) }}">{{ $featuredPost->title }}</a>
                                </h2>
                                @if ($featuredExcerpt !== '')
                                    <p class="greeco-news-featured-excerpt">{{ Str::limit($featuredExcerpt, 220) }}</p>
                                @endif
                                <div>
                                    <a href="{{ website_route('slug.show', $featuredPost->slug) }}" class="greeco-pill-btn">
                                        <span>{{ __('Đọc bài viết') }}</span>
                                        <span class="greeco-pill-btn__icon" aria-hidden="true">
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endif

                <!-- 3-Column News Card Grid -->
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

                    @if($posts->hasPages())
                        <div class="col-lg-12 pt-4 d-flex justify-content-center greeco-pagination-wrap">
                            {{ $posts->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
