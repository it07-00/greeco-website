@php
    $seoTitle = __('Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO');
    $seoDescription = __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) - Đơn vị hàng đầu về chuyển giao công nghệ xanh, kinh tế tuần hoàn và ứng phó biến đổi khí hậu.');
    $canonical = website_route('home');
    $keepTogether = static fn (string $text): string => str_replace(
        ['giải pháp', 'tiến sĩ', 'giáo sư', 'chuyên gia', 'đầu ngành', 'doanh nghiệp', 'kinh tế xanh', 'Kinh tế Xanh', 'môi trường', 'bền vững', 'Net Zero', 'tuần hoàn', 'Tuần hoàn'],
        ['giải&nbsp;pháp', 'tiến&nbsp;sĩ', 'giáo&nbsp;sư', 'chuyên&nbsp;gia', 'đầu&nbsp;ngành', 'doanh&nbsp;nghiệp', 'kinh&nbsp;tế&nbsp;xanh', 'Kinh&nbsp;tế&nbsp;Xanh', 'môi&nbsp;trường', 'bền&nbsp;vững', 'Net&nbsp;Zero', 'tuần&nbsp;hoàn', 'Tuần&nbsp;hoàn'],
        e($text)
    );
@endphp

@extends('layouts.app')

@push('vendor-styles')
    <link href="{{ versioned_asset('assets/css/swiper.css') }}" rel="stylesheet" type="text/css">
@endpush

@push('scripts')
    <script src="{{ versioned_asset('assets/js/swiper.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Interactive Expanding Services Accordion
            // 1st click expands the panel; 2nd click on an active panel navigates to the page
            var accordionPanels = document.querySelectorAll('.greeco-acc-panel');
            if (accordionPanels.length > 0) {
                accordionPanels.forEach(function (panel) {
                    var link = panel.querySelector('a.featured-service-link');
                    if (link) {
                        link.addEventListener('click', function (e) {
                            if (!panel.classList.contains('is-active')) {
                                e.preventDefault();
                                accordionPanels.forEach(function (p) { p.classList.remove('is-active'); });
                                panel.classList.add('is-active');
                            }
                        });
                    }
                });
            }

            // News & Events 4-Column Swiper Carousel
            var newsSwiperEl = document.getElementById('home-news-swiper');
            if (newsSwiperEl && typeof Swiper !== 'undefined') {
                new Swiper('#home-news-swiper', {
                    slidesPerView: 1.15,
                    spaceBetween: 14,
                    watchOverflow: true,
                    grabCursor: true,
                    navigation: {
                        nextEl: '.home-news-next',
                        prevEl: '.home-news-prev',
                    },
                    pagination: {
                        el: '.home-news-pagination',
                        clickable: true,
                    },
                    breakpoints: {
                        576: { slidesPerView: 2, spaceBetween: 16 },
                        768: { slidesPerView: 3, spaceBetween: 18 },
                        1200: { slidesPerView: 4, spaceBetween: 20 },
                    },
                });
            }
        });
    </script>
@endpush

@section('content')
    <x-schema.organization />

    <div class="no-bottom no-top greeco-home-page" id="content">
        <div id="top"></div>

        <!-- 1. GREECO Full-Bleed Expanding Services Accordion Hero -->
        <section class="greeco-services-accordion-section no-top no-bottom">
            <div class="greeco-acc-track">
                @foreach($serviceCategories as $category)
                    <div class="greeco-acc-panel {{ $loop->first ? 'is-active' : '' }}">
                        <img
                            src="{{ $category['image'] }}"
                            width="1024"
                            height="1024"
                            class="greeco-acc-bg"
                            loading="lazy"
                            decoding="async"
                            alt="{{ $category['name'] }}"
                        >
                        <div class="greeco-acc-scrim"></div>
                        <a class="featured-service-link" href="{{ $category['url'] }}" aria-label="{{ __('Xem chi tiết') }} {{ $category['name'] }}">
                            <div class="greeco-acc-content">
                                <span class="greeco-acc-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h3 class="greeco-acc-title">{{ $category['name'] }}</h3>
                                <p class="greeco-acc-desc">{{ $category['description'] }}</p>
                                <span class="greeco-acc-arrow" aria-hidden="true">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 3. Editorial About Banner (Deep Cobalt Blue #00529C + Gold Highlight + Watermark) -->
        <section class="greeco-about-banner">
            <div class="greeco-about-watermark" aria-hidden="true">G</div>
            <div class="container position-relative z-2">
                <div class="greeco-eyebrow greeco-eyebrow--light wow fadeInUp">{{ __('Giới thiệu chung') }}</div>
                <h1 class="greeco-editorial-heading greeco-editorial-heading--light wow fadeInUp" data-wow-delay=".15s">
                    {!! $keepTogether(__('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) — Tiên phong')) !!}
                    <span class="greeco-highlight">{!! $keepTogether(__('chuyển giao công nghệ xanh, kiểm kê khí nhà kính & phát triển bền vững')) !!}</span>
                    {!! $keepTogether(__('đồng hành cùng doanh nghiệp Việt Nam.')) !!}
                </h1>
                <p class="greeco-about-subtext wow fadeInUp" data-wow-delay=".25s">
                    {{ __('Với đội ngũ chuyên gia đa ngành trong lĩnh vực môi trường, năng lượng tái tạo, tín chỉ carbon và quản trị ESG, GREECO kết nối nghiên cứu khoa học với thực tiễn sản xuất của doanh nghiệp và khu công nghiệp.') }}
                </p>

                <div class="greeco-about-actions wow fadeInUp" data-wow-delay=".3s">
                    <a href="{{ website_route('about') }}" class="greeco-pill-btn">
                        <span>{{ __('Xem về chúng tôi') }}</span>
                        <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                    </a>
                    <a href="{{ website_route('services.index') }}" class="greeco-pill-btn greeco-pill-btn--ghost">
                        <span>{{ __('Lĩnh vực hoạt động') }}</span>
                        <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                    </a>
                </div>

                <div class="greeco-stats-strip wow fadeInUp" data-wow-delay=".35s">
                    <div class="greeco-stat-pill">
                        <strong class="greeco-stat-value">{{ setting('journey_box2_count', '550') }}+</strong>
                        <span class="greeco-stat-label">{{ setting('journey_box2_desc', __('Dự án tư vấn thành công')) }}</span>
                    </div>
                    <div class="greeco-stat-pill">
                        <strong class="greeco-stat-value">{{ setting('journey_box3_count', '850') }}+</strong>
                        <span class="greeco-stat-label">{{ setting('journey_box3_desc', __('Doanh nghiệp đồng hành')) }}</span>
                    </div>
                    <div class="greeco-stat-pill">
                        <strong class="greeco-stat-value">4.8/5</strong>
                        <span class="greeco-stat-label">{{ setting('journey_box4_desc', __('Khảo sát chất lượng dịch vụ')) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. News & Events Carousel (#F5F6F8 + 4 Ocean-Blue Gradient Cards) -->
        @if($latestPosts->isNotEmpty())
            <section class="home-news-section greeco-bg-light">
                <div class="container">
                    <div class="home-news-header">
                        <div>
                            <div class="home-news-eyebrow wow fadeInUp">{{ __('Tin tức & sự kiện') }}</div>
                            <h2 class="home-news-heading wow fadeInUp" data-wow-delay=".15s">{{ __('Cập nhật những thông tin mới') }}</h2>
                        </div>
                        <a href="{{ website_route('posts.index') }}" class="home-news-all-btn wow fadeInUp" data-wow-delay=".2s">
                            <span>{{ __('Xem tất cả tin tức') }}</span>
                            <span class="home-news-all-icon" aria-hidden="true">
                                <i class="fa-solid fa-arrow-right"></i>
                            </span>
                        </a>
                    </div>

                    <div class="home-news-carousel-wrap">
                        <div class="swiper home-news-swiper" id="home-news-swiper">
                            <div class="swiper-wrapper">
                                @foreach($latestPosts as $post)
                                    @php
                                        $postImg = $post->thumbnail ? asset('storage/' . $post->thumbnail) : asset('assets/images/blog/' . (($loop->index % 3) + 1) . '.webp');
                                        $postDate = ($post->published_at ?? $post->created_at)?->format('d/m/Y');
                                    @endphp
                                    <div class="swiper-slide h-auto">
                                        <a href="{{ website_route('slug.show', $post->slug) }}" class="home-news-card">
                                            <div class="home-news-card-media">
                                                <img src="{{ $postImg }}" width="640" height="480" class="home-news-card-img" alt="{{ $post->title }}" loading="lazy" decoding="async">
                                            </div>
                                            <div class="home-news-card-body">
                                                <h3 class="home-news-card-title">{{ $post->title }}</h3>
                                                @php
                                                    $cardExcerpt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($post->excerpt ?: $post->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                                                @endphp
                                                @if($cardExcerpt !== '')
                                                    <p class="home-news-card-excerpt">{{ Str::limit($cardExcerpt, 115) }}</p>
                                                @endif
                                                @if($postDate)
                                                    <div class="home-news-card-footer">
                                                        <span class="home-news-card-date">{{ $postDate }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <button type="button" class="home-news-nav home-news-prev" aria-label="{{ __('Trang trước') }}">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="home-news-nav home-news-next" aria-label="{{ __('Trang sau') }}">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>

                        <div class="home-news-pagination"></div>
                    </div>
                </div>
            </section>
        @endif

        <!-- 5A. Featured Projects & Research Split Capsule Section (#0077C0 Azure) -->
        <section class="greeco-feature-split">
            <div class="greeco-circle-deco greeco-circle-deco--1" aria-hidden="true"></div>
            <div class="greeco-circle-deco greeco-circle-deco--2" aria-hidden="true"></div>
            <div class="container position-relative z-2">
                <div class="row g-5 align-items-center">
                    <div class="col-lg-6">
                        <div class="greeco-eyebrow greeco-eyebrow--light wow fadeInUp">{{ __('Dự án & Công trình') }}</div>
                        <h2 class="greeco-split-heading wow fadeInUp" data-wow-delay=".15s">
                            {!! $keepTogether(__('Triển khai thực tiễn các giải pháp')) !!}
                            <span class="greeco-highlight">{!! $keepTogether(__('Kinh tế Tuần hoàn & Net Zero')) !!}</span>
                            {!! $keepTogether(__('cho doanh nghiệp')) !!}
                        </h2>
                        <p class="greeco-split-copy wow fadeInUp" data-wow-delay=".2s">
                            {{ setting('journey_desc', __('Được thành lập bởi đội ngũ nhà khoa học, chuyên gia tâm huyết, Viện GREECO định hướng kết nối nghiên cứu với thực tiễn, đồng hành cùng doanh nghiệp và cộng đồng trong các giải pháp chuyển đổi xanh, phát triển bền vững.')) }}
                        </p>

                        @if($featuredProjects->isNotEmpty())
                            <div class="greeco-project-links wow fadeInUp" data-wow-delay=".25s">
                                @foreach($featuredProjects->take(4) as $project)
                                    <a href="{{ website_route('slug.show', $project->slug) }}" class="greeco-project-link-item">
                                        <span class="greeco-project-link-dot" aria-hidden="true"></span>
                                        <span class="greeco-project-link-text">{{ $project->title }}</span>
                                        <i class="fa-solid fa-arrow-up-right-from-square ms-auto" aria-hidden="true"></i>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-4 wow fadeInUp" data-wow-delay=".3s">
                            <a href="{{ website_route('projects.index') }}" class="greeco-pill-btn">
                                <span>{{ __('Xem tất cả dự án') }}</span>
                                <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        @php
                            $showcaseProject = $featuredProjects->first();
                            $showcaseImg = $showcaseProject && $showcaseProject->thumbnail
                                ? asset('storage/' . $showcaseProject->thumbnail)
                                : asset('assets/images/misc/1.webp');
                        @endphp
                        <div class="greeco-capsule-frame wow zoomIn" data-wow-delay=".2s">
                            <img
                                src="{{ $showcaseImg }}"
                                width="1024"
                                height="720"
                                class="greeco-capsule-img"
                                loading="lazy"
                                decoding="async"
                                alt="{{ $showcaseProject?->title ?? __('Dự án nghiên cứu GREECO') }}"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5B. Dual 50/50 Edge-to-Edge Split CTA Banner (Contact + KCN Q&A Portal) -->
        <section class="greeco-dual-cta no-top no-bottom">
            <div class="greeco-dual-grid">
                <div class="greeco-dual-col greeco-dual-col--primary">
                    <div class="greeco-dual-inner wow fadeInUp">
                        <div class="greeco-eyebrow greeco-eyebrow--light">{{ __('Hợp tác & Tư vấn') }}</div>
                        <h2 class="greeco-dual-heading text-white">{{ __('Liên hệ hợp tác cùng Viện GREECO') }}</h2>
                        <p class="greeco-dual-text text-white-50">
                            {{ __('Nhận tư vấn chuyên sâu về kiểm kê khí nhà kính ISO 14064, báo cáo ESG, tín chỉ carbon và đào tạo doanh nghiệp.') }}
                        </p>
                        <a href="{{ website_route('contact') }}" class="greeco-pill-btn greeco-pill-btn--ghost">
                            <span>{{ __('Liên hệ ngay') }}</span>
                            <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                        </a>
                    </div>
                </div>

                <div class="greeco-dual-col greeco-dual-col--light">
                    <div class="greeco-dual-inner wow fadeInUp" data-wow-delay=".15s">
                        <div class="greeco-eyebrow">{{ __('Cổng Hỏi đáp KCN & Doanh nghiệp') }}</div>
                        <h2 class="greeco-dual-heading greeco-text-primary">{{ __('Đặt câu hỏi trực tiếp cho Chuyên gia') }}</h2>
                        <p class="greeco-dual-text">
                            {{ __('Doanh nghiệp tại các khu công nghiệp có thể gửi câu hỏi pháp lý môi trường, EPR, ESG để nhận phản hồi trực tiếp từ Hội đồng Chuyên gia.') }}
                        </p>
                        <a href="{{ website_route('qa.index') }}" class="greeco-pill-btn">
                            <span>{{ __('Gửi câu hỏi ngay') }}</span>
                            <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6A. Client Testimonials + Partners Strip (#FFFFFF) -->
        <section class="greeco-testimonials-section bg-white">
            <div class="container">
                <div class="text-center mb-5">
                    <div class="greeco-eyebrow justify-content-center wow fadeInUp">{{ __('Đánh giá từ đối tác') }}</div>
                    <h2 class="greeco-section-title wow fadeInUp" data-wow-delay=".15s">{{ __('Cảm nhận từ khách hàng') }}</h2>
                </div>

                <div class="row g-4">
                    <div class="col-lg-4 col-md-6 wow fadeInUp">
                        <article class="greeco-testimonial-card h-100">
                            <div class="greeco-testimonial-top">
                                <span class="greeco-testimonial-avatar"><i class="fa-solid fa-building-shield"></i></span>
                                <div>
                                    <div class="greeco-testimonial-name">{{ setting('testimonial_author', __('ThS. Lê Hoàng Nam')) }}</div>
                                    <div class="greeco-testimonial-role">{{ __('Đối tác chiến lược ESG & Net Zero') }}</div>
                                </div>
                            </div>
                            <p class="greeco-testimonial-quote">
                                “{{ setting('testimonial_content', __('Chúng tôi đánh giá rất cao sự chuyên nghiệp và kiến thức chuyên sâu của Viện GREECO trong việc tư vấn lộ trình Net Zero và ESG. Giải pháp của Viện rất thiết thực, hiệu quả và dễ dàng tích hợp vào hệ thống của chúng tôi.')) }}”
                            </p>
                        </article>
                    </div>

                    <div class="col-lg-4 col-md-6 wow fadeInUp" data-wow-delay=".12s">
                        <article class="greeco-testimonial-card h-100">
                            <div class="greeco-testimonial-top">
                                <span class="greeco-testimonial-avatar"><i class="fa-solid fa-industry"></i></span>
                                <div>
                                    <div class="greeco-testimonial-name">{{ __('Ban Quản lý Khối Doanh nghiệp KCN') }}</div>
                                    <div class="greeco-testimonial-role">{{ __('Chương trình đào tạo Kiểm kê KNK') }}</div>
                                </div>
                            </div>
                            <p class="greeco-testimonial-quote">
                                “{{ __('Các khóa bồi dưỡng về kiểm kê khí nhà kính theo ISO 14064-1 và tuân thủ EPR của GREECO bám sát quy định thực tế, giúp đội ngũ kỹ thuật nhà máy tự tin triển khai ngay sau khóa học.') }}”
                            </p>
                        </article>
                    </div>

                    <div class="col-lg-4 col-md-12 wow fadeInUp" data-wow-delay=".24s">
                        <article class="greeco-testimonial-card h-100">
                            <div class="greeco-testimonial-top">
                                <span class="greeco-testimonial-avatar"><i class="fa-solid fa-leaf"></i></span>
                                <div>
                                    <div class="greeco-testimonial-name">{{ __('Khối Doanh nghiệp Xuất khẩu') }}</div>
                                    <div class="greeco-testimonial-role">{{ __('Tư vấn CBAM & Chuỗi cung ứng xanh') }}</div>
                                </div>
                            </div>
                            <p class="greeco-testimonial-quote">
                                “{{ __('Đội ngũ chuyên gia GREECO đồng hành tận tâm từ khâu rà soát số liệu phát thải đến hoàn thiện báo cáo đạt chuẩn quốc tế, rút ngắn đáng kể thời gian đáp ứng yêu cầu đối tác châu Âu.') }}”
                            </p>
                        </article>
                    </div>
                </div>

                @if($partners->isNotEmpty())
                    <div class="greeco-partners-strip mt-5 pt-4 border-top">
                        <div class="text-center mb-3">
                            <span class="greeco-eyebrow">{{ __('Đối tác & Khách hàng đồng hành') }}</span>
                        </div>
                        <div class="partners-track-wrapper">
                            @foreach([1, 2, 3] as $repeat)
                                <div class="partners-track" aria-hidden="{{ $repeat > 1 ? 'true' : 'false' }}">
                                    @foreach($partners as $partner)
                                        <div class="partner-item">
                                            @if($partner->website_url)
                                                <a href="{{ $partner->website_url }}" target="_blank" rel="noopener noreferrer"
                                                    class="partner-logo-link" aria-label="{{ __('Truy cập website') }} {{ $partner->name }}" data-name="{{ $partner->name }}">
                                            @else
                                                <div class="partner-logo-link" data-name="{{ $partner->name }}">
                                            @endif
                                                    <img src="{{ asset('storage/' . $partner->logo) }}" class="partner-logo-img"
                                                        alt="{{ $partner->name }}" title="{{ $partner->name }}" loading="lazy" decoding="async">
                                            @if($partner->website_url)
                                                </a>
                                            @else
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- 6B. Team / Experts Editorial Section (#F5F6F8) -->
        @if($teamMembers->isNotEmpty())
            <section class="greeco-experts-section greeco-bg-light">
                <div class="container">
                    <div class="greeco-experts-header">
                        <div>
                            <div class="greeco-eyebrow wow fadeInUp">{{ __('Hội đồng khoa học') }}</div>
                            <h2 class="greeco-editorial-heading greeco-text-primary wow fadeInUp" data-wow-delay=".15s">
                                {!! $keepTogether(__('Quy tụ đội ngũ')) !!} <span class="greeco-highlight-dark">{!! $keepTogether(__('giáo sư, tiến sĩ & chuyên gia đầu ngành')) !!}</span> {!! $keepTogether(__('về kinh tế xanh và môi trường.')) !!}
                            </h2>
                        </div>
                        <div class="mt-3 mt-lg-0 wow fadeInUp" data-wow-delay=".2s">
                            <a href="{{ website_route('team') }}" class="greeco-pill-btn">
                                <span>{{ __('Xem đội ngũ chuyên gia') }}</span>
                                <span class="greeco-pill-btn__icon" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                            </a>
                        </div>
                    </div>

                    <div class="row g-4 mt-2">
                        @foreach($teamMembers->take(4) as $member)
                            <div class="col-xl-3 col-lg-3 col-md-6 wow fadeInUp" data-wow-delay="{{ ($loop->index % 4) * 0.1 }}s">
                                <div class="relative team-member-card">
                                    <div class="abs bottom-0 w-100">
                                        <div class="d-flex justify-content-between align-items-center rounded-1 m-3 bg-white p-3 shadow-sm">
                                            <div>
                                                <h4 class="mb-0">{{ $member->name }}</h4>
                                                <p class="mb-0 team-member-summary">{{ $member->role }}</p>
                                            </div>
                                            <div class="team-member-info" tabindex="0" aria-label="{{ __('Xem chi tiết') }} {{ $member->name }}">
                                                <i class="fa-solid fa-circle-info"></i>
                                                <div class="team-member-detail">
                                                    <strong>{{ $member->name }}</strong>
                                                    <span>{{ $member->description ?: $member->role }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="team-member-img-wrap rounded-10px overflow-hidden">
                                        <img src="{{ $member->image ? asset(str_starts_with($member->image, 'assets') ? $member->image : 'storage/' . $member->image) : asset('assets/images/team/1.webp') }}"
                                             width="500" height="600" class="w-100 h-100 object-fit-cover"
                                             alt="{{ $member->name }}" loading="lazy" decoding="async">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
