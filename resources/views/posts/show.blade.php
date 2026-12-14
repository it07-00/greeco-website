@php
    $seoTitle = $post->meta_title ?: $post->title . ' | ' . config('app.name');
    $seoDescription = $post->meta_description ?: $post->excerpt;
    $canonical = $post->canonical_url ?: website_route('slug.show', $post->slug);
    $ogImage = $post->og_image
        ? asset('storage/' . $post->og_image)
        : asset('assets/images/og-default.jpg');
    $indexable = $post->is_indexable;
    $seoType = 'article';
    $seoPublishedTime = $post->published_at?->toIso8601String();
    $seoModifiedTime = $post->updated_at->toIso8601String();
    $seoSection = $post->category?->name;
    $seoTags = $post->tags ?? [];

    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Tin tức'), 'url' => website_route('posts.index')],
        ['name' => $post->title, 'url' => $canonical],
    ];
    $subheaderLabel = $post->category?->name ?? __('Tin tức');
    $wordCount = str_word_count(strip_tags($post->content ?? $post->excerpt ?? ''));
    $readTime = max(1, (int) ceil($wordCount / 200));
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
        :image="$post->thumbnail ? asset('storage/' . $post->thumbnail) : asset('assets/images/background/8.webp')"
        :publishDate="$post->published_at ? $post->published_at->toIso8601String() : now()->toIso8601String()"
        :modifiedDate="$post->updated_at->toIso8601String()"
        :url="$canonical"
        :section="$seoSection"
        :tags="$seoTags"
    />

    <div class="no-bottom no-top posts-show-page greeco-article-page" id="content">
        <div id="top"></div>

        <!-- Clean GREECO Editorial Article Header -->
        <section class="greeco-article-hero no-top no-bottom">
            <div class="greeco-article-container">
                <nav class="greeco-page-breadcrumb" aria-label="{{ __('Đường dẫn') }}">
                    <a href="{{ website_route('home') }}" class="greeco-crumb-home" aria-label="{{ __('Trang chủ') }}">
                        <i class="fa-solid fa-house" aria-hidden="true"></i>
                    </a>
                    <span class="greeco-crumb-sep" aria-hidden="true">/</span>
                    <a href="{{ website_route('posts.index') }}" class="greeco-crumb-link">{{ __('Tin tức') }}</a>
                    @if ($post->category)
                        <span class="greeco-crumb-sep" aria-hidden="true">/</span>
                        <a href="{{ website_route('posts.index', ['category' => $post->category->slug]) }}" class="greeco-crumb-link">{{ $post->category->name }}</a>
                    @endif
                </nav>

                <div class="greeco-article-hero-inner">
                    <span class="greeco-news-cat-pill mb-3">{{ $subheaderLabel }}</span>
                    <h1 class="greeco-article-title">{{ $post->title }}</h1>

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
            </div>
        </section>

        <!-- Main Article Body + Sticky Sidebar -->
        <section class="greeco-article-body-section">
            <div class="greeco-article-container">
                <div class="greeco-article-layout">
                    <!-- Main Content -->
                    <div class="greeco-article-main">
                        <article class="greeco-article-card blog-read">
                            @if($post->thumbnail && $post->content_type !== 'pdf')
                                <div class="greeco-article-cover">
                                    <img
                                        src="{{ asset('storage/' . $post->thumbnail) }}"
                                        alt="{{ $post->title }}"
                                        loading="eager"
                                        decoding="async"
                                    >
                                </div>
                            @endif

                            @if($post->excerpt)
                                <div class="greeco-article-lead">
                                    {{ $post->excerpt }}
                                </div>
                            @endif

                            <!-- Post Main Content -->
                            <div class="post-text">
                                @if($post->content_type === 'pdf' && $post->pdf_path)
                                    <!-- Desktop PDF Iframe Viewer -->
                                    <div class="d-none d-lg-block mb-4">
                                        <div class="pdf-viewer-wrapper shadow-soft rounded-10px overflow-hidden border mb-4" style="border-color: rgba(103,181,69,0.2) !important;">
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
                                        <div class="card border-0 shadow-sm rounded-3 overflow-hidden" style="background-color: #f8fafc; border: 1px solid rgba(103, 181, 69, 0.22) !important;">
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
                                <div class="greeco-article-tags mt-4 pt-3 border-top">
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
                        </article>
                    </div>

                    <!-- Sticky Right Sidebar -->
                    <div class="greeco-article-side">
                        <aside class="post-sidebar-sticky">
                            <!-- Related Posts Card -->
                            <div class="greeco-sidebar-card">
                                <h4 class="greeco-sidebar-title">{{ __('Bài viết liên quan') }}</h4>
                                @if($relatedPosts->isNotEmpty())
                                    <div class="d-flex flex-column">
                                        @foreach($relatedPosts as $relPost)
                                            @php
                                                $relDate = ($relPost->published_at ?? $relPost->created_at)?->format('d/m/Y');
                                            @endphp
                                            <a href="{{ website_route('slug.show', $relPost->slug) }}" class="greeco-related-item">
                                                <img
                                                    src="{{ $relPost->thumbnail ? asset('storage/' . $relPost->thumbnail) : asset('assets/images/blog-thumbnail/2.webp') }}"
                                                    alt="{{ $relPost->title }}"
                                                    class="greeco-related-img"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                                <div class="min-w-0">
                                                    <div class="greeco-related-title">{{ $relPost->title }}</div>
                                                    @if ($relDate)
                                                        <small class="greeco-related-date">
                                                            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>{{ $relDate }}
                                                        </small>
                                                    @endif
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-muted small mb-0">{{ __('Không có bài viết liên quan khác.') }}</p>
                                @endif
                            </div>

                            <!-- Popular Keywords Card -->
                            <div class="greeco-sidebar-card">
                                <h4 class="greeco-sidebar-title">{{ __('Từ khóa phổ biến') }}</h4>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ website_route('posts.index', ['tag' => __('Kinh tế xanh')]) }}" rel="nofollow" class="greeco-tag-pill">{{ __('Kinh tế xanh') }}</a>
                                    <a href="{{ website_route('posts.index', ['tag' => 'ESG']) }}" rel="nofollow" class="greeco-tag-pill">ESG</a>
                                    <a href="{{ website_route('posts.index', ['tag' => 'Net Zero']) }}" rel="nofollow" class="greeco-tag-pill">Net Zero</a>
                                    <a href="{{ website_route('posts.index', ['tag' => 'Carbon']) }}" rel="nofollow" class="greeco-tag-pill">Carbon</a>
                                    <a href="{{ website_route('posts.index', ['tag' => __('Môi trường')]) }}" rel="nofollow" class="greeco-tag-pill">{{ __('Môi trường') }}</a>
                                    <a href="{{ website_route('posts.index', ['tag' => __('Tái chế')]) }}" rel="nofollow" class="greeco-tag-pill">{{ __('Tái chế') }}</a>
                                    <a href="{{ website_route('posts.index', ['tag' => __('Bền vững')]) }}" rel="nofollow" class="greeco-tag-pill">{{ __('Bền vững') }}</a>
                                    <a href="{{ website_route('posts.index', ['tag' => __('Tuần hoàn')]) }}" rel="nofollow" class="greeco-tag-pill">{{ __('Tuần hoàn') }}</a>
                                </div>
                            </div>

                            <!-- Consultation & Q&A CTA Card (#67b545 Cobalt) -->
                            <div class="greeco-sidebar-cta">
                                <div class="greeco-sidebar-cta-icon">
                                    <i class="fa-solid fa-lightbulb" aria-hidden="true"></i>
                                </div>
                                <h5 class="fw-bold text-white mb-2">{{ __('Tư vấn Phát triển Bền vững') }}</h5>
                                <p class="small mb-4" style="color: rgba(255, 255, 255, 0.85);">
                                    {{ __('Liên hệ Viện GREECO để được tư vấn chuyên sâu về tín chỉ carbon, ESG và chuẩn hóa quốc tế.') }}
                                </p>
                                <a href="{{ website_route('contact') }}" class="greeco-pill-btn w-100 justify-content-between">
                                    <span>{{ __('Liên hệ ngay') }}</span>
                                    <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                                </a>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ versioned_asset('assets/js/post-detail.js') }}" defer></script>
@endpush
