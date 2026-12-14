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

    $canonical = website_route('posts.index', array_filter([
        'page' => $pageNumber > 1 ? $pageNumber : null,
    ]));

    $indexable = !$hasActiveTag;

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Tin tức'), 'url' => website_route('posts.index')],
    ];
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

        <!-- Dark Forest Teal Split Hero -->
        <section class="greeco-editorial-hero no-top no-bottom">
            <div class="greeco-news-container">
                <div class="greeco-editorial-hero-grid">
                    <div class="greeco-editorial-hero-copy">
                        <nav class="greeco-hero-breadcrumb" aria-label="{{ __('Đường dẫn') }}">
                            <a href="{{ website_route('home') }}">{{ __('Trang chủ') }}</a>
                            <span aria-hidden="true">/</span>
                            <span>{{ __('Tin tức') }}</span>
                        </nav>

                        <span class="greeco-hero-eyebrow">{{ __('Thư viện & Tin tức') }}</span>

                        <h1 class="greeco-editorial-hero-title">
                            {{ __('Tin tức') }} <span>&amp; {{ __('Sự kiện') }}</span>
                        </h1>

                        <p class="greeco-editorial-hero-lead">
                            {{ __('Cập nhật góc nhìn chuyên gia, chính sách môi trường, ESG, kiểm kê khí nhà kính và các hoạt động nổi bật của Viện GREECO.') }}
                        </p>
                    </div>

                    <div class="greeco-editorial-hero-media">
                        <img
                            src="{{ asset('assets/images/services/5.webp') }}"
                            width="960"
                            height="540"
                            alt="{{ __('Tin tức & Sự kiện') }}"
                            loading="eager"
                            decoding="async"
                        >
                    </div>
                </div>
            </div>
        </section>

        <!-- Clean White Archive Section -->
        <section class="greeco-news-main-section">
            <div class="greeco-news-container">
                <!-- Minimalist Outlined Category Pills + Search -->
                <div class="greeco-news-filter-bar">
                    <div class="greeco-filter-chips">
                        <a href="{{ website_route('posts.index', array_filter(['search' => $activeTag ?: null])) }}"
                            class="greeco-filter-chip {{ $activeCategory === '' ? 'is-active' : '' }}">
                            {{ __('Tất cả') }}
                        </a>
                        @foreach($categories as $category)
                            <a href="{{ website_route('posts.index', array_filter(['category' => $category->slug, 'search' => $activeTag ?: null])) }}"
                                class="greeco-filter-chip {{ $activeCategory === $category->slug ? 'is-active' : '' }}">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ website_route('posts.index') }}" class="greeco-news-search-form">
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
                            class="greeco-news-search-input"
                        >
                        <button type="submit" class="greeco-news-search-btn" aria-label="{{ __('Tìm kiếm') }}">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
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
                            <i class="fa-solid fa-xmark me-1" aria-hidden="true"></i>{{ __('Xóa lọc') }}
                        </a>
                    </div>
                @endif

                <!-- Crisp 3-Column Bordered Editorial Card Grid -->
                @if($posts->isNotEmpty())
                    <div class="greeco-article-grid">
                        @foreach($posts as $post)
                            @php
                                $postImg = $post->thumbnail
                                    ? asset('storage/' . $post->thumbnail)
                                    : asset('assets/images/blog/' . (($loop->index % 6) + 1) . '.webp');
                                $postDate = ($post->published_at ?? $post->created_at)?->format('d/m/Y');
                                $postExcerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($post->excerpt ?: $post->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                            @endphp
                            <article class="greeco-ed-card">
                                <a href="{{ website_route('slug.show', $post->slug) }}" class="greeco-ed-card-link">
                                    <div class="greeco-ed-card-media">
                                        <img
                                            src="{{ $postImg }}"
                                            width="640"
                                            height="400"
                                            alt="{{ $post->title }}"
                                            loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}"
                                            decoding="async"
                                        >
                                    </div>
                                    <div class="greeco-ed-card-body">
                                        <div class="greeco-ed-card-meta">
                                            @if ($post->category)
                                                <span class="greeco-ed-card-cat">{{ $post->category->name }}</span>
                                            @endif
                                            @if ($postDate)
                                                <span class="greeco-ed-card-date">{{ $postDate }}</span>
                                            @endif
                                        </div>
                                        <h2 class="greeco-ed-card-title">{{ $post->title }}</h2>
                                        @if ($postExcerpt !== '')
                                            <p class="greeco-ed-card-excerpt">{{ Str::limit($postExcerpt, 115) }}</p>
                                        @endif
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                @else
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
                @endif

                @if($posts->hasPages())
                    <div class="greeco-ed-pagination">
                        {{ $posts->links() }}
                    </div>
                @endif

                <!-- Bottom Horizontal CTA Banner -->
                <div class="greeco-ed-cta-banner">
                    <div class="greeco-ed-cta-copy">
                        <h3>{{ __('Cần tư vấn chuyên sâu về ESG, Kiểm kê KNK & Chuyển đổi xanh?') }}</h3>
                        <p>{{ __('Kết nối trực tiếp với Hội đồng Chuyên gia Viện GREECO để được hỗ trợ lộ trình phù hợp cho doanh nghiệp.') }}</p>
                    </div>
                    <a href="{{ website_route('contact') }}" class="greeco-ed-cta-btn">
                        <span>{{ __('Đăng ký tư vấn') }}</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
