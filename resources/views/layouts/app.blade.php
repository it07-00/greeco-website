<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
$faviconValue = setting('favicon');
$faviconPath = $faviconValue ? 'storage/' . $faviconValue : 'assets/images/favicon.png';
if (str_ends_with($faviconPath, '.webp')) {
    $pngPath = str_replace('.webp', '.png', $faviconPath);
    if (file_exists(public_path($pngPath))) {
        $faviconUrl = asset($pngPath);
    } else {
        $faviconUrl = asset('assets/images/favicon.png');
    }
} else {
    $faviconUrl = asset($faviconPath);
}
$faviconVersion = is_file(public_path($faviconPath)) ? filemtime(public_path($faviconPath)) : '2';
    ?>
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}?v={{ $faviconVersion }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}?v={{ $faviconVersion }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ $faviconVersion }}">

    @php
        $defaultSiteOgImage = setting('og_image')
            ? asset('storage/' . setting('og_image'))
            : asset('assets/images/og-default.jpg');
    @endphp

    <x-seo
        :title="$seoTitle ?? __('Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO')"
        :description="$seoDescription ?? __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) - Đơn vị hàng đầu về chuyển giao công nghệ xanh, kinh tế tuần hoàn và ứng phó biến đổi khí hậu.')"
        :canonical="$canonical ?? url()->current()"
        :image="$ogImage ?? $defaultSiteOgImage"
        :indexable="$indexable ?? true"
        :type="$seoType ?? 'website'"
        :published-time="$seoPublishedTime ?? null"
        :modified-time="$seoModifiedTime ?? null"
        :section="$seoSection ?? null"
        :tags="$seoTags ?? []"
    />
    @stack('seo')

    @stack('vendor-styles')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    <link rel="preload" href="{{ versioned_asset('assets/css/bootstrap.min.css') }}" as="style">
    <link rel="preload" href="{{ versioned_asset('assets/css/style.css') }}" as="style">
    <link rel="preload" href="{{ versioned_asset('assets/css/custom.css') }}" as="style">

    @stack('preloads')

    <!-- CSS Files ================================================== -->
    <link href="{{ versioned_asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" id="bootstrap">
    <link rel="preload" href="{{ versioned_asset('assets/css/plugins.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="{{ versioned_asset('assets/css/plugins.css') }}" rel="stylesheet" type="text/css">
    </noscript>
    <link rel="preload" href="{{ versioned_asset('assets/fonts/fontawesome4/css/font-awesome.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="{{ versioned_asset('assets/fonts/fontawesome6/css/fontawesome.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="{{ versioned_asset('assets/fonts/fontawesome6/css/brands.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="{{ versioned_asset('assets/fonts/fontawesome6/css/solid.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="{{ versioned_asset('assets/fonts/elegant_font/HTML_CSS/style.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="{{ versioned_asset('assets/fonts/et-line-font/style.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="{{ versioned_asset('assets/fonts/icofont/icofont.min.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="{{ versioned_asset('assets/fonts/fontawesome4/css/font-awesome.css') }}" rel="stylesheet" type="text/css">
        <link href="{{ versioned_asset('assets/fonts/fontawesome6/css/fontawesome.css') }}" rel="stylesheet" type="text/css">
        <link href="{{ versioned_asset('assets/fonts/fontawesome6/css/brands.css') }}" rel="stylesheet" type="text/css">
        <link href="{{ versioned_asset('assets/fonts/fontawesome6/css/solid.css') }}" rel="stylesheet" type="text/css">
        <link href="{{ versioned_asset('assets/fonts/elegant_font/HTML_CSS/style.css') }}" rel="stylesheet" type="text/css">
        <link href="{{ versioned_asset('assets/fonts/et-line-font/style.css') }}" rel="stylesheet" type="text/css">
        <link href="{{ versioned_asset('assets/fonts/icofont/icofont.min.css') }}" rel="stylesheet" type="text/css">
    </noscript>
    <link href="{{ versioned_asset('assets/css/style.css') }}" rel="stylesheet" type="text/css">
    <link rel="preload" href="{{ versioned_asset('assets/css/coloring.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" id="colors" href="{{ versioned_asset('assets/css/colors/scheme-01.css') }}" as="style"
        onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="{{ versioned_asset('assets/css/coloring.css') }}" rel="stylesheet" type="text/css">
        <link id="colors-noscript" href="{{ versioned_asset('assets/css/colors/scheme-01.css') }}" rel="stylesheet" type="text/css">
    </noscript>
    <link href="{{ versioned_asset('assets/css/custom.css') }}" rel="stylesheet" type="text/css">

    @stack('styles')
</head>

<body>
    <!-- Page Preloader with GREECO Logo -->
    <div id="greeco-preloader" aria-hidden="true">
        <div class="greeco-preloader-inner">
            <img
                src="{{ setting('logo_dark') ? asset('storage/' . setting('logo_dark')) : asset('assets/images/logo-text-cropped.png') }}"
                alt="GREECO"
                width="260"
                height="85"
                class="greeco-preloader-logo"
                fetchpriority="high"
            >
            <div class="greeco-preloader-bar">
                <span class="greeco-preloader-progress"></span>
            </div>
        </div>
    </div>
    <noscript><style>#greeco-preloader{display:none!important;}</style></noscript>

    <div id="wrapper">
        <a href="#" id="back-to-top" aria-label="{{ __('Cuộn lên đầu trang') }}" title="{{ __('Cuộn lên đầu trang') }}"></a>

        <!-- Floating Contact Buttons -->
        @php
            $rawPhone = setting('phone', '09369 96390');
            $phoneName = setting('phone_name');
            $cleanPhone = preg_replace('/\D/', '', $rawPhone);
            $rawPhone2 = setting('phone_2');
            $phone2Name = setting('phone_2_name');
            $cleanPhone2 = $rawPhone2 ? preg_replace('/\D/', '', $rawPhone2) : null;

            $zaloUrl = setting('zalo_url');
            if (!$zaloUrl) {
                $zaloUrl = 'https://zalo.me/' . $cleanPhone;
            }

            $messengerUrl = setting('messenger_url');
            if (!$messengerUrl) {
                $fbUrl = setting('facebook_url');
                if ($fbUrl && preg_match('/facebook\.com\/([a-zA-Z0-9\.]+)/', $fbUrl, $matches)) {
                    $messengerUrl = 'https://m.me/' . $matches[1];
                } else {
                    $messengerUrl = 'https://m.me/greecoofficial';
                }
            }
        @endphp
        <div class="floating-contact-buttons">
            <a href="{{ website_route('contact') }}" class="contact-btn map-btn"
                data-tooltip="{{ __('Địa chỉ & Bản đồ') }}" aria-label="{{ __('Địa chỉ & Bản đồ') }}">
                <i class="fa-solid fa-location-dot"></i>
            </a>
            <a href="{{ $messengerUrl }}" target="_blank" rel="noopener noreferrer" class="contact-btn messenger-btn"
                data-tooltip="Chat Messenger" aria-label="Messenger">
                <i class="fa-brands fa-facebook-messenger"></i>
            </a>
            <a href="{{ $zaloUrl }}" target="_blank" rel="noopener noreferrer" class="contact-btn zalo-btn"
                data-tooltip="Chat Zalo" aria-label="Zalo">
                <svg viewBox="0 0 24 24" width="24" height="24">
                    <path
                        d="M12 2C6.5 2 2 6 2 11c0 2.3 1.1 4.4 2.8 6L3.5 21c-.3.5.3 1 1 .8l4.2-2.1c1.2.4 2.2.8 3.3.8 5.5 0 10-4 10-9s-4.5-9-10-9z"
                        fill="#ffffff" />
                    <text x="12" y="15" font-family="'Inter', sans-serif" font-weight="900" font-size="12"
                        fill="#3d7f22" text-anchor="middle">Z</text>
                </svg>
            </a>
            @if($cleanPhone2)
                <div class="contact-btn phone-btn multi-phone-btn" data-tooltip="{{ __('Gọi điện thoại') }}" aria-label="{{ __('Gọi điện thoại') }}" tabindex="0">
                    <span class="pulse-ring"></span>
                    <i class="fa-solid fa-phone"></i>
                    <div class="phone-submenu">
                        <a href="tel:{{ $cleanPhone }}" class="submenu-item">
                            <i class="fa-solid fa-phone-volume me-2"></i> {{ $rawPhone }}{{ $phoneName ? ' - ' . $phoneName : '' }}
                        </a>
                        <a href="tel:{{ $cleanPhone2 }}" class="submenu-item">
                            <i class="fa-solid fa-phone-volume me-2"></i> {{ $rawPhone2 }}{{ $phone2Name ? ' - ' . $phone2Name : '' }}
                        </a>
                    </div>
                </div>
            @else
                <a href="tel:{{ $cleanPhone }}" class="contact-btn phone-btn" data-tooltip="{{ __('Gọi điện thoại') }}"
                    aria-label="{{ __('Gọi điện thoại') }}">
                    <span class="pulse-ring"></span>
                    <i class="fa-solid fa-phone"></i>
                </a>
            @endif
        </div>

        <x-header />

        <!-- content begin -->
        <main id="main-content">
            @yield('content')
        </main>
        <!-- content end -->

        <x-footer />
    </div>

    <x-extra-wrap />

    <!-- Javascript Files ================================================== -->
    <script src="{{ versioned_asset('assets/js/plugins.js') }}" defer></script>
    <script src="{{ versioned_asset('assets/js/greeco-main.js') }}" defer></script>
    @vite('resources/js/app.js')

    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var multiPhoneBtn = document.querySelector('.multi-phone-btn');
            if (multiPhoneBtn) {
                // Toggle active class on click for touch support
                multiPhoneBtn.addEventListener('click', function(e) {
                    if (e.target.closest('.submenu-item')) {
                        return; // Let the link click go through
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    this.classList.toggle('active');
                });
                
                // Close menu if clicked outside
                document.addEventListener('click', function() {
                    multiPhoneBtn.classList.remove('active');
                });
            }

            // Header Language Dropdown & Search Popover
            var langDropdown = document.querySelector('[data-lang-dropdown]');
            var langToggle = langDropdown ? langDropdown.querySelector('[data-lang-toggle]') : null;
            var searchWrap = document.querySelector('[data-header-search]');
            var searchToggle = searchWrap ? searchWrap.querySelector('[data-search-toggle]') : null;
            var searchInput = searchWrap ? searchWrap.querySelector('[data-search-input]') : null;
            var searchForm = searchWrap ? searchWrap.querySelector('[data-search-form]') : null;

            function closeHeaderPopovers() {
                if (langDropdown) {
                    langDropdown.classList.remove('is-open');
                    if (langToggle) langToggle.setAttribute('aria-expanded', 'false');
                }
                if (searchWrap) {
                    searchWrap.classList.remove('is-open');
                    if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
                }
            }

            if (langToggle && langDropdown) {
                langToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var willOpen = !langDropdown.classList.contains('is-open');
                    closeHeaderPopovers();
                    if (willOpen) {
                        langDropdown.classList.add('is-open');
                        langToggle.setAttribute('aria-expanded', 'true');
                    }
                });
            }

            if (searchToggle && searchWrap) {
                var searchDefault = searchWrap.querySelector('[data-search-default]');
                var searchResultsWrap = searchWrap.querySelector('[data-search-results-wrap]');
                var searchResultsList = searchWrap.querySelector('[data-search-results]');
                var searchEmpty = searchWrap.querySelector('[data-search-empty]');
                var suggestUrl = searchWrap.getAttribute('data-suggest-url');
                var searchTimer = null;

                searchToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var willOpen = !searchWrap.classList.contains('is-open');
                    closeHeaderPopovers();
                    if (willOpen) {
                        searchWrap.classList.add('is-open');
                        searchToggle.setAttribute('aria-expanded', 'true');
                        if (searchInput) setTimeout(function() { searchInput.focus(); }, 60);
                    }
                });

                if (searchInput && suggestUrl) {
                    searchInput.addEventListener('input', function() {
                        var q = searchInput.value.trim();
                        clearTimeout(searchTimer);

                        if (q.length < 2) {
                            if (searchDefault) searchDefault.classList.remove('d-none');
                            if (searchResultsWrap) searchResultsWrap.classList.add('d-none');
                            return;
                        }

                        searchTimer = setTimeout(function() {
                            var url = new URL(suggestUrl, window.location.origin);
                            url.searchParams.set('q', q);

                            fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
                                .then(function(r) { return r.json(); })
                                .then(function(data) {
                                    if (searchDefault) searchDefault.classList.add('d-none');
                                    if (searchResultsWrap) searchResultsWrap.classList.remove('d-none');
                                    if (!searchResultsList) return;

                                    searchResultsList.innerHTML = '';
                                    var items = (data && Array.isArray(data.items)) ? data.items : [];

                                    if (items.length === 0) {
                                        if (searchEmpty) searchEmpty.classList.remove('d-none');
                                        return;
                                    }

                                    if (searchEmpty) searchEmpty.classList.add('d-none');
                                    items.forEach(function(item) {
                                        var li = document.createElement('li');
                                        var a = document.createElement('a');
                                        a.className = 'header-search-item';
                                        a.href = item.url;

                                        var check = document.createElement('span');
                                        check.className = 'header-search-check';
                                        check.innerHTML = '<svg viewBox="0 0 16 16" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5L6.5 11.5L12.5 5" /></svg>';

                                        var title = document.createElement('span');
                                        title.className = 'header-search-item-title';
                                        title.textContent = item.title;

                                        var badge = document.createElement('span');
                                        badge.className = 'header-search-item-badge';
                                        badge.textContent = item.badge;

                                        a.appendChild(check);
                                        a.appendChild(title);
                                        a.appendChild(badge);
                                        li.appendChild(a);
                                        searchResultsList.appendChild(li);
                                    });
                                })
                                .catch(function() {});
                        }, 220);
                    });
                }
            }

            document.addEventListener('click', function(e) {
                if (langDropdown && !langDropdown.contains(e.target) && searchWrap && !searchWrap.contains(e.target)) {
                    closeHeaderPopovers();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeHeaderPopovers();
                }
            });

            // Lightweight CTA click tracking (Hotline, Zalo, Messenger, Registration, Contact, Download)
            var ctaEndpoint = @json(route('analytics.cta'));
            var ctaToken = @json(csrf_token());
            var ctaLocale = @json(app()->getLocale());

            function detectCta(el) {
                if (!el) return null;
                var explicitType = el.getAttribute('data-cta-type');
                var href = (el.getAttribute('href') || '').trim();
                var lowerHref = href.toLowerCase();
                var text = (el.getAttribute('data-cta-label') || el.getAttribute('data-tooltip') || el.getAttribute('aria-label') || el.textContent || '').replace(/\s+/g, ' ').trim();

                if (explicitType) {
                    return { type: explicitType, label: text || explicitType, target: href };
                }
                if (lowerHref.indexOf('tel:') === 0) {
                    return { type: 'phone', label: text || 'Gọi Hotline', target: href };
                }
                if (lowerHref.indexOf('zalo.me') !== -1) {
                    return { type: 'zalo', label: text || 'Chat Zalo', target: href };
                }
                if (lowerHref.indexOf('m.me/') !== -1 || lowerHref.indexOf('messenger.com') !== -1) {
                    return { type: 'messenger', label: text || 'Chat Messenger', target: href };
                }
                if (lowerHref.indexOf('mailto:') === 0) {
                    return { type: 'email', label: text || 'Gửi Email', target: href };
                }
                if (lowerHref.indexOf('/dang-ky-khoa-hoc') !== -1) {
                    return { type: 'course_registration', label: text || 'Đăng ký khóa học', target: href };
                }
                if (el.hasAttribute('download') || /\.pdf(\?|$)/i.test(lowerHref)) {
                    return { type: 'download', label: text || 'Tải tài liệu PDF', target: href };
                }
                if (lowerHref.indexOf('/lien-he') !== -1 && (el.classList.contains('btn') || el.classList.contains('btn-main') || el.classList.contains('course-button'))) {
                    return { type: 'contact', label: text || 'Liên hệ tư vấn', target: href };
                }
                return null;
            }

            document.addEventListener('click', function(e) {
                var target = e.target.closest('a, button, [data-cta-type]');
                var cta = detectCta(target);
                if (!cta) return;

                var formData = new FormData();
                formData.append('_token', ctaToken);
                formData.append('cta_type', cta.type);
                formData.append('cta_label', cta.label.slice(0, 190));
                formData.append('target_url', (cta.target || '').slice(0, 490));
                formData.append('source_path', window.location.pathname || '/');
                formData.append('locale', ctaLocale);

                if (navigator.sendBeacon) {
                    navigator.sendBeacon(ctaEndpoint, formData);
                } else {
                    fetch(ctaEndpoint, { method: 'POST', body: formData, keepalive: true }).catch(function() {});
                }
            }, true);

            // Global hashtag pill badges across the entire website (#GREECO, #ESG, #NetZero, ...)
            var mainContent = document.getElementById('main-content');
            var tagSearchBase = @json(website_route('posts.index'));
            if (mainContent) {
                var hashtagRegex = /#[\p{L}\p{N}_-]+/gu;
                var walker = document.createTreeWalker(mainContent, NodeFilter.SHOW_TEXT, null);
                var textNodes = [];
                var currentNode;

                while ((currentNode = walker.nextNode())) {
                    if (currentNode.parentElement && currentNode.parentElement.closest('code, pre, script, style, input, textarea, select, option, button, .post-inline-hashtag')) {
                        continue;
                    }
                    if (hashtagRegex.test(currentNode.nodeValue || '')) {
                        hashtagRegex.lastIndex = 0;
                        textNodes.push(currentNode);
                    }
                }

                textNodes.forEach(function (node) {
                    var insideLink = !!(node.parentElement && node.parentElement.closest('a'));
                    var frag = document.createDocumentFragment();
                    var parts = (node.nodeValue || '').split(/(#[\p{L}\p{N}_-]+)/gu);
                    parts.forEach(function (part) {
                        if (/^#[\p{L}\p{N}_-]+$/u.test(part)) {
                            var tagName = part.slice(1);
                            var el;
                            if (insideLink) {
                                el = document.createElement('span');
                            } else {
                                el = document.createElement('a');
                                var sep = tagSearchBase.indexOf('?') === -1 ? '?' : '&';
                                el.href = tagSearchBase + sep + 'tag=' + encodeURIComponent(tagName);
                                el.rel = 'nofollow';
                            }
                            el.className = 'post-inline-hashtag';
                            el.textContent = part;
                            frag.appendChild(el);
                        } else if (part) {
                            frag.appendChild(document.createTextNode(part));
                        }
                    });
                    node.parentNode.replaceChild(frag, node);
                });
            }
        });
    </script>
    <script>
        (function () {
            var preloader = document.getElementById('greeco-preloader');
            if (!preloader) return;
            var startTime = Date.now();
            var dismissed = false;

            function dismissPreloader() {
                if (dismissed) return;
                dismissed = true;
                var elapsed = Date.now() - startTime;
                var wait = Math.max(0, 380 - elapsed);
                setTimeout(function () {
                    preloader.classList.add('is-loaded');
                    setTimeout(function () {
                        if (preloader.parentNode) {
                            preloader.parentNode.removeChild(preloader);
                        }
                    }, 520);
                }, wait);
            }

            if (document.readyState === 'complete') {
                dismissPreloader();
            } else {
                window.addEventListener('load', dismissPreloader, { once: true });
                setTimeout(dismissPreloader, 1800);
            }
        })();
    </script>
</body>

</html>
