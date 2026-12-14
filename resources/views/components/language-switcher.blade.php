@php
    $currentLocale = app()->getLocale() === 'en' ? 'en' : 'vi';
@endphp

<nav class="language-switcher greeco-lang-inline" aria-label="{{ __('Ngôn ngữ') }}">
    <a
        href="{{ website_url(request()->fullUrl(), 'vi') }}"
        lang="vi"
        hreflang="vi"
        aria-label="Tiếng Việt"
        onclick="const target = new URL(window.location.href); target.searchParams.delete('lang'); this.href = target.toString();"
        @if ($currentLocale === 'vi') aria-current="true" @endif
        class="greeco-lang-link {{ $currentLocale === 'vi' ? 'is-active' : '' }}"
    >VI</a>
    <span class="greeco-lang-sep" aria-hidden="true">|</span>
    <a
        href="{{ website_url(request()->fullUrl(), 'en') }}"
        lang="en"
        hreflang="en"
        aria-label="English"
        onclick="const target = new URL(window.location.href); target.searchParams.set('lang', 'en'); this.href = target.toString();"
        @if ($currentLocale === 'en') aria-current="true" @endif
        class="greeco-lang-link {{ $currentLocale === 'en' ? 'is-active' : '' }}"
    >EN</a>
</nav>
