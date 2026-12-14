@php
    $seoTitle = $post->meta_title ?: $post->title . ' | ' . config('app.name');
    $seoDescription = $post->meta_description ?: ($post->excerpt ?: Str::limit(strip_tags($post->content), 160));
    $canonical = $post->canonical_url ?: website_route('slug.show', $post->slug);
    $ogImage = $post->og_image
        ? asset('storage/' . $post->og_image)
        : ($post->thumbnail ? asset('storage/' . $post->thumbnail) : asset('assets/images/og-default.jpg'));
    $ogType = 'article';
    $publishedTime = $post->published_at?->toIso8601String();
    $modifiedTime = $post->updated_at?->toIso8601String();
    $articleSection = $post->category?->name;
    $articleTags = $post->tags ?? [];
    $indexable = $post->is_indexable;
    $subheaderLabel = $post->category?->name ?: __('Tin tức');

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Tin tức'), 'url' => website_route('posts.index')],
    ];

    if ($post->category) {
        $breadcrumbs[] = [
            'name' => $post->category->name,
            'url' => website_route('posts.index', ['category' => $post->category->slug]),
        ];
    }

    $breadcrumbs[] = ['name' => $post->title, 'url' => $canonical];

    $wordCount = str_word_count(strip_tags($post->content ?? ''));
    $readTime = max(1, (int) ceil($wordCount / 220));
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/posts.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />
    <x-schema.article
        :headline="$post->title"
        :description="$seoDescription"
        :url="$canonical"
        :image="$ogImage"
        :publishDate="$post->published_at?->toIso8601String()"
        :modifiedDate="$post->updated_at?->toIso8601String()"
        :section="$post->category?->name"
        :tags="$post->tags ?? []"
    />

    <!-- Reading Progress Bar -->
    <div id="reading-progress-bar"></div>

    <div class="no-bottom no-top posts-show-page greeco-article-page" id="content">
        <div id="top"></div>

        <!-- Dark Forest Teal 2-Column Split Hero -->
        <section class="greeco-editorial-hero greeco-editorial-hero--article no-top no-bottom">
            <div class="greeco-article-container">
                <div class="greeco-editorial-hero-grid {{ $post->thumbnail && $post->content_type !== 'pdf' ? '' : 'greeco-editorial-hero-grid--single' }}">
                    <div class="greeco-editorial-hero-copy">
                        <nav class="greeco-hero-breadcrumb" aria-label="{{ __('Đường dẫn') }}">
                            <a href="{{ website_route('home') }}">{{ __('Trang chủ') }}</a>
                            <span aria-hidden="true">/</span>
                            <a href="{{ website_route('posts.index') }}">{{ __('Tin tức') }}</a>
                            @if ($post->category)
                                <span aria-hidden="true">/</span>
                                <a href="{{ website_route('posts.index', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>
                            @endif
                        </nav>

                        <span class="greeco-news-cat-pill mb-3">{{ $subheaderLabel }}</span>

                        <h1 class="greeco-editorial-hero-title greeco-article-hero-h1">{{ $post->title }}</h1>

                        @if($post->excerpt)
                            <p class="greeco-editorial-hero-lead">{{ $post->excerpt }}</p>
                        @endif

                        <div class="post-detail-meta greeco-article-meta">
                            @if($post->published_at)
                                <span class="post-detail-meta__item">
                                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                    <time datetime="{{ $post->published_at->format('Y-m-d') }}">{{ $post->published_at->format('d/m/Y') }}</time>
                                </span>
                            @endif
                            <span class="post-detail-meta__item">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                <span>{{ $readTime }} {{ __('phút đọc') }}</span>
                            </span>
                        </div>
                    </div>

                    @if($post->thumbnail && $post->content_type !== 'pdf')
                        <div class="greeco-editorial-hero-media greeco-editorial-hero-media--natural">
                            <img
                                src="{{ asset('storage/' . $post->thumbnail) }}"
                                alt="{{ $post->title }}"
                                loading="eager"
                                decoding="async"
                            >
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- Spacious Pure-White Editorial Body: Left Sticky TOC + Wide Right Prose -->
        <section class="greeco-article-body-section">
            <div class="greeco-article-container">
                <div class="greeco-article-layout">
                    <!-- Left Sticky Table of Contents (auto-populated by post-detail.js) -->
                    <aside class="greeco-article-toc-aside" data-article-toc-slot aria-label="{{ __('Mục lục bài viết') }}"></aside>

                    <!-- Main Wide Reading Column -->
                    <article class="greeco-article-prose blog-read">
                        <div class="post-text">
                            @if($post->content_type === 'pdf' && $post->pdf_path)
                                <!-- Desktop PDF Iframe Viewer -->
                                <div class="d-none d-lg-block mb-4">
                                    <div class="pdf-viewer-wrapper shadow-soft rounded-10px overflow-hidden border mb-4" style="border-color: rgba(11,59,46,0.16) !important;">
                                        <iframe src="{{ Storage::url($post->pdf_path) }}"
                                                width="100%"
                                                height="900px"
                                                style="border: none; display: block; background-color: #f3f4f6;">
                                        </iframe>
                                    </div>

                                    <div class="greeco-pdf-bar p-4 border rounded-3 my-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="greeco-pdf-icon-circle">
                                                <i class="fa-regular fa-file-pdf fs-22"></i>
                                            </div>
                                            <div>
                                                <h5 class="mb-1 text-dark fw-bold">{{ __('Tài liệu đính kèm bài viết') }}</h5>
                                                <span class="text-muted fs-14">{{ __('Tệp tin định dạng PDF') }}</span>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="{{ Storage::url($post->pdf_path) }}" target="_blank" class="btn btn-outline-primary py-2 px-4 rounded-pill fw-bold d-flex align-items-center gap-2">
                                                <i class="fa-solid fa-up-right-from-square"></i> {{ __('Mở tab mới') }}
                                            </a>
                                            <a href="{{ Storage::url($post->pdf_path) }}" download class="btn btn-primary text-white py-2 px-4 rounded-pill fw-bold d-flex align-items-center gap-2" style="background:var(--greeco-primary-btn, #0F513E);border-color:var(--greeco-primary-btn, #0F513E);">
                                                <i class="fa-solid fa-download"></i> {{ __('Tải bản PDF') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Mobile PDF Preview Card -->
                                <div class="d-block d-lg-none my-4">
                                    <div class="card border-0 shadow-sm rounded-3 overflow-hidden" style="background-color: #f8fafc; border: 1px solid rgba(11, 59, 46, 0.16) !important;">
                                        <div class="card-body p-4 text-center">
                                            <div class="greeco-pdf-icon-circle mx-auto mb-3" style="width: 64px; height: 64px;">
                                                <i class="fa-regular fa-file-pdf fs-28"></i>
                                            </div>
                                            <h4 class="text-dark fw-bold mb-2">{{ __('Tài liệu đính kèm') }}</h4>
                                            <p class="text-muted fs-14 mb-4">{{ __('Bài viết này được trình bày dưới dạng tài liệu PDF. Để có trải nghiệm đọc tốt nhất trên thiết bị di động, vui lòng chọn một trong hai tùy chọn dưới đây.') }}</p>

                                            <div class="d-grid gap-2">
                                                <a href="{{ Storage::url($post->pdf_path) }}" target="_blank" class="btn btn-outline-primary py-2 rounded-pill fw-bold d-flex align-items-center justify-content-center gap-2">
                                                    <i class="fa-solid fa-book-open"></i> {{ __('Xem trực tuyến (Toàn màn hình)') }}
                                                </a>
                                                <a href="{{ Storage::url($post->pdf_path) }}" download class="btn btn-primary text-white py-2 rounded-pill fw-bold d-flex align-items-center justify-content-center gap-2" style="background:var(--greeco-primary-btn, #0F513E);border-color:var(--greeco-primary-btn, #0F513E);">
                                                    <i class="fa-solid fa-download"></i> {{ __('Tải bản PDF về máy') }}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                {!! $post->content !!}
                            @endif
                        </div>

                        <!-- Article Tags -->
                        @if(!empty($post->tags))
                            <div class="greeco-article-tags mt-4 pt-4 border-top">
                                <span class="fw-bold me-2 text-dark"><i class="fa-solid fa-tags me-1 greeco-text-primary"></i>{{ __('Thẻ bài viết:') }}</span>
                                @foreach($post->tags as $tag)
                                    <a href="{{ website_route('posts.index', ['tag' => $tag]) }}" rel="nofollow" class="greeco-tag-pill">{{ $tag }}</a>
                                @endforeach
                            </div>
                        @endif

                        <!-- Social Share Bar -->
                        <div class="greeco-share-bar">
                            <span class="fw-bold text-dark"><i class="fa-solid fa-share-nodes me-2 greeco-text-primary"></i>{{ __('Chia sẻ bài viết:') }}</span>
                            <div class="d-flex gap-2">
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($canonical) }}" target="_blank" rel="noopener noreferrer" class="btn btn-light rounded-circle d-inline-flex align-items-center justify-content-center p-0 share-btn share-facebook" title="{{ __('Chia sẻ lên Facebook') }}">
                                    <i class="fa-brands fa-facebook-f"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url={{ urlencode($canonical) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener noreferrer" class="btn btn-light rounded-circle d-inline-flex align-items-center justify-content-center p-0 share-btn share-twitter" title="{{ __('Chia sẻ lên Twitter / X') }}">
                                    <i class="fa-brands fa-x-twitter"></i>
                                </a>
                                <a href="https://zalo.me/s/share?url={{ urlencode($canonical) }}" target="_blank" rel="noopener noreferrer" class="btn btn-light rounded-circle d-inline-flex align-items-center justify-content-center p-0 share-btn share-zalo" title="{{ __('Chia sẻ lên Zalo') }}">
                                    <span class="zalo-share-icon">Z</span>
                                </a>
                                <button class="btn btn-light rounded-circle d-inline-flex align-items-center justify-content-center p-0 share-btn share-copy position-relative" id="copy-share-link" data-url="{{ $canonical }}" title="{{ __('Sao chép liên kết') }}">
                                    <i class="fa-solid fa-link"></i>
                                    <span class="copy-tooltip" id="copy-tooltip">{{ __('Đã sao chép!') }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- GREECO Editorial / E-E-A-T Box -->
                        <div class="greeco-eeat-box">
                            <div class="greeco-eeat-badge">{{ __('Ban Biên tập & Hội đồng Chuyên gia GREECO') }}</div>
                            <p class="greeco-eeat-text">
                                {{ __('Nội dung được tổng hợp và kiểm duyệt chuyên môn bởi Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO), nhằm hỗ trợ doanh nghiệp cập nhật chính xác các quy định môi trường, kiểm kê khí nhà kính, ESG và xu hướng chuyển đổi xanh.') }}
                            </p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Bottom Related Articles (Full-Width 3-Column Crisp Cards) -->
        @if($relatedPosts->isNotEmpty())
            <section class="greeco-related-section">
                <div class="greeco-article-container">
                    <div class="greeco-related-section-head">
                        <h2 class="greeco-related-section-title">{{ __('Bài viết liên quan') }}</h2>
                        <a href="{{ website_route('posts.index') }}" class="greeco-related-all-link">
                            <span>{{ __('Xem tất cả tin tức') }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="greeco-article-grid">
                        @foreach($relatedPosts->take(3) as $relPost)
                            @php
                                $relImg = $relPost->thumbnail
                                    ? asset('storage/' . $relPost->thumbnail)
                                    : asset('assets/images/blog-thumbnail/2.webp');
                                $relDate = ($relPost->published_at ?? $relPost->created_at)?->format('d/m/Y');
                            @endphp
                            <article class="greeco-ed-card">
                                <a href="{{ website_route('slug.show', $relPost->slug) }}" class="greeco-ed-card-link">
                                    <div class="greeco-ed-card-media">
                                        <img
                                            src="{{ $relImg }}"
                                            width="640"
                                            height="400"
                                            alt="{{ $relPost->title }}"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    </div>
                                    <div class="greeco-ed-card-body">
                                        <div class="greeco-ed-card-meta">
                                            @if ($relPost->category)
                                                <span class="greeco-ed-card-cat">{{ $relPost->category->name }}</span>
                                            @endif
                                            @if ($relDate)
                                                <span class="greeco-ed-card-date">{{ $relDate }}</span>
                                            @endif
                                        </div>
                                        <h3 class="greeco-ed-card-title">{{ $relPost->title }}</h3>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>

                    <!-- Bottom Horizontal CTA Banner -->
                    <div class="greeco-ed-cta-banner">
                        <div class="greeco-ed-cta-copy">
                            <h3>{{ __('Tư vấn Phát triển Bền vững & Kiểm kê Khí nhà kính') }}</h3>
                            <p>{{ __('Liên hệ Viện GREECO để được tư vấn chuyên sâu về tín chỉ carbon, ESG và chuẩn hóa quốc tế.') }}</p>
                        </div>
                        <a href="{{ website_route('contact') }}" class="greeco-ed-cta-btn">
                            <span>{{ __('Liên hệ ngay') }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ versioned_asset('assets/js/post-detail.js') }}" defer></script>
@endpush
