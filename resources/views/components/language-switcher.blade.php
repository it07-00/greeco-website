@php
    $currentLocale = app()->getLocale() === 'en' ? 'en' : 'vi';
@endphp

<nav class="language-switcher lang-switcher-dropdown" aria-label="{{ __('Ngôn ngữ') }}" data-lang-dropdown>
    <button
        type="button"
        class="lang-pill-btn"
        aria-haspopup="true"
        aria-expanded="false"
        aria-label="{{ __('Ngôn ngữ') }}"
        data-lang-toggle
    >
        <svg class="lang-pill-chevron" viewBox="0 0 12 8" width="10" height="7" aria-hidden="true">
            <path d="M1 1.5L6 6.5L11 1.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
        </svg>

        @if ($currentLocale === 'en')
            <svg class="lang-flag-svg" viewBox="0 0 32 32" width="26" height="26" aria-hidden="true">
                <defs>
                    <clipPath id="flag-uk-trigger"><circle cx="16" cy="16" r="16" /></clipPath>
                </defs>
                <g clip-path="url(#flag-uk-trigger)">
                    <rect width="32" height="32" fill="#012169" />
                    <path d="M0 0L32 32M32 0L0 32" stroke="#ffffff" stroke-width="6" />
                    <path d="M0 0L32 32M32 0L0 32" stroke="#C8102E" stroke-width="2.6" />
                    <path d="M16 0V32M0 16H32" stroke="#ffffff" stroke-width="9" />
                    <path d="M16 0V32M0 16H32" stroke="#C8102E" stroke-width="5" />
                </g>
            </svg>
        @else
            <svg class="lang-flag-svg" viewBox="0 0 32 32" width="26" height="26" aria-hidden="true">
                <circle cx="16" cy="16" r="16" fill="#DA251D" />
                <polygon points="16,7.5 18.2,13.6 24.6,13.6 19.4,17.4 21.3,23.5 16,19.8 10.7,23.5 12.6,17.4 7.4,13.6 13.8,13.6" fill="#FFDE00" />
            </svg>
        @endif
    </button>

    <div class="lang-dropdown-menu" role="menu" data-lang-menu>
        <a
            href="{{ website_url(request()->fullUrl(), 'vi') }}"
            lang="vi"
            hreflang="vi"
            role="menuitem"
            aria-label="Tiếng Việt"
            onclick="const target = new URL(window.location.href); target.searchParams.delete('lang'); this.href = target.toString();"
            @if ($currentLocale === 'vi') aria-current="true" @endif
            class="lang-dropdown-item {{ $currentLocale === 'vi' ? 'is-active' : '' }}"
        >
            <span class="lang-dropdown-left">
                <svg class="lang-flag-svg" viewBox="0 0 32 32" width="24" height="24" aria-hidden="true">
                    <circle cx="16" cy="16" r="16" fill="#DA251D" />
                    <polygon points="16,7.5 18.2,13.6 24.6,13.6 19.4,17.4 21.3,23.5 16,19.8 10.7,23.5 12.6,17.4 7.4,13.6 13.8,13.6" fill="#FFDE00" />
                </svg>
                <span>Tiếng Việt</span>
            </span>
            @if ($currentLocale === 'vi')
                <svg class="lang-check-icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                    <path d="M3 8.5L6.5 12L13 4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            @endif
        </a>

        <a
            href="{{ website_url(request()->fullUrl(), 'en') }}"
            lang="en"
            hreflang="en"
            role="menuitem"
            aria-label="English"
            onclick="const target = new URL(window.location.href); target.searchParams.set('lang', 'en'); this.href = target.toString();"
            @if ($currentLocale === 'en') aria-current="true" @endif
            class="lang-dropdown-item {{ $currentLocale === 'en' ? 'is-active' : '' }}"
        >
            <span class="lang-dropdown-left">
                <svg class="lang-flag-svg" viewBox="0 0 32 32" width="24" height="24" aria-hidden="true">
                    <defs>
                        <clipPath id="flag-uk-item"><circle cx="16" cy="16" r="16" /></clipPath>
                    </defs>
                    <g clip-path="url(#flag-uk-item)">
                        <rect width="32" height="32" fill="#012169" />
                        <path d="M0 0L32 32M32 0L0 32" stroke="#ffffff" stroke-width="6" />
                        <path d="M0 0L32 32M32 0L0 32" stroke="#C8102E" stroke-width="2.6" />
                        <path d="M16 0V32M0 16H32" stroke="#ffffff" stroke-width="9" />
                        <path d="M16 0V32M0 16H32" stroke="#C8102E" stroke-width="5" />
                    </g>
                </svg>
                <span>English</span>
            </span>
            @if ($currentLocale === 'en')
                <svg class="lang-check-icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true">
                    <path d="M3 8.5L6.5 12L13 4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            @endif
        </a>
    </div>
</nav>
