@props([
    'title',
    'subtitle' => null,
    'image' => null,
    'breadcrumbs' => [],
])

<section class="greeco-page-banner-wrap no-top no-bottom">
    <div class="container">
        @if (! empty($breadcrumbs))
            <nav class="greeco-page-breadcrumb" aria-label="{{ __('Đường dẫn') }}">
                <a href="{{ website_route('home') }}" class="greeco-crumb-home" aria-label="{{ __('Trang chủ') }}">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                </a>
                @foreach ($breadcrumbs as $index => $crumb)
                    @if ($index === 0)
                        @continue
                    @endif
                    <span class="greeco-crumb-sep" aria-hidden="true">/</span>
                    @if ($loop->last)
                        <span class="greeco-crumb-current">{{ $crumb['name'] }}</span>
                    @else
                        <a href="{{ $crumb['url'] }}" class="greeco-crumb-link">{{ $crumb['name'] }}</a>
                    @endif
                @endforeach
            </nav>
        @endif

        <div class="greeco-page-banner">
            <div class="greeco-page-banner-left">
                <div class="greeco-banner-mosaic greeco-banner-mosaic--left" aria-hidden="true">
                    <span></span><span></span><span></span>
                    <span></span><span></span><span></span>
                    <span></span><span></span><span></span>
                </div>
                <div class="greeco-page-banner-text">
                    <h1 class="greeco-page-banner-title">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="greeco-page-banner-subtitle">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            <div class="greeco-page-banner-right">
                <img
                    src="{{ $image ?: asset('assets/images/services/2.webp') }}"
                    alt="{{ $title }}"
                    class="greeco-page-banner-img"
                    loading="eager"
                    decoding="async"
                >
                <div class="greeco-banner-mosaic greeco-banner-mosaic--right" aria-hidden="true">
                    <span></span><span></span>
                    <span></span><span></span>
                    <span></span><span></span>
                </div>
            </div>
        </div>
    </div>
</section>
