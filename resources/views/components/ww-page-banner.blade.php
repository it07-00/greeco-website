@props([
    'title',
    'subtitle' => null,
    'image' => null,
    'breadcrumbs' => [],
])

<section class="ww-page-banner-wrap no-top no-bottom">
    <div class="container">
        @if (! empty($breadcrumbs))
            <nav class="ww-page-breadcrumb" aria-label="{{ __('Đường dẫn') }}">
                <a href="{{ website_route('home') }}" class="ww-crumb-home" aria-label="{{ __('Trang chủ') }}">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                </a>
                @foreach ($breadcrumbs as $index => $crumb)
                    @if ($index === 0)
                        @continue
                    @endif
                    <span class="ww-crumb-sep" aria-hidden="true">/</span>
                    @if ($loop->last)
                        <span class="ww-crumb-current">{{ $crumb['name'] }}</span>
                    @else
                        <a href="{{ $crumb['url'] }}" class="ww-crumb-link">{{ $crumb['name'] }}</a>
                    @endif
                @endforeach
            </nav>
        @endif

        <div class="ww-page-banner">
            <div class="ww-page-banner-left">
                <div class="ww-banner-mosaic ww-banner-mosaic--left" aria-hidden="true">
                    <span></span><span></span><span></span>
                    <span></span><span></span><span></span>
                    <span></span><span></span><span></span>
                </div>
                <div class="ww-page-banner-text">
                    <h1 class="ww-page-banner-title">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="ww-page-banner-subtitle">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            <div class="ww-page-banner-right">
                <img
                    src="{{ $image ?: asset('assets/images/services/2.webp') }}"
                    alt="{{ $title }}"
                    class="ww-page-banner-img"
                    loading="eager"
                    decoding="async"
                >
                <div class="ww-banner-mosaic ww-banner-mosaic--right" aria-hidden="true">
                    <span></span><span></span>
                    <span></span><span></span>
                    <span></span><span></span>
                </div>
            </div>
        </div>
    </div>
</section>
