@php
    $seoTitle = __('Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO');
    $seoDescription = __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) - Đơn vị hàng đầu về chuyển giao công nghệ xanh, kinh tế tuần hoàn và ứng phó biến đổi khí hậu.');
    $canonical = website_route('home');
    $lcpBannerImage = $banners->isNotEmpty()
        ? asset('storage/' . $banners->first()->image)
        : asset('assets/images/5.webp');
@endphp

@extends('layouts.app')

@push('preloads')
    <link rel="preload" as="image" href="{{ $lcpBannerImage }}" fetchpriority="high">
@endpush

@push('vendor-styles')
    <link href="{{ versioned_asset('assets/css/swiper.css') }}" rel="stylesheet" type="text/css">
@endpush


@push('scripts')
    <script src="{{ versioned_asset('assets/js/swiper.js') }}" defer></script>
    <script src="{{ versioned_asset('assets/js/custom-swiper-2.js') }}" defer></script>
    <script src="{{ versioned_asset('assets/js/custom-marquee.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var newsSwiperEl = document.getElementById('home-news-swiper');
            if (!newsSwiperEl || typeof Swiper === 'undefined') return;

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
                    576: {
                        slidesPerView: 2,
                        spaceBetween: 16,
                    },
                    768: {
                        slidesPerView: 3,
                        spaceBetween: 18,
                    },
                    1200: {
                        slidesPerView: 4,
                        spaceBetween: 20,
                    },
                },
            });
        });
    </script>
@endpush

@section('content')
    <x-schema.organization />

    <div class="no-bottom no-top" id="content">

        <div id="top"></div>

        <section id="section-intro" class="text-light no-top no-bottom relative overflow-hidden z-1000">
            <div class="v-center relative">

                <div class="swiper">
                    <!-- Additional required wrapper -->
                    <div class="swiper-wrapper">
                        @if($banners->isNotEmpty())
                            @foreach($banners as $banner)
                                <!-- Slide -->
                                <div class="swiper-slide banner-slide-{{ $loop->iteration }}">
                                    <div class="swiper-inner">
                                        @if($banner->url)
                                            <a href="{{ website_url($banner->url) }}">
                                                <img src="{{ asset('storage/' . $banner->image) }}" class="w-100 banner-img"
                                                    alt="GREECO Banner" width="2160" height="1215"
                                                    loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                                    fetchpriority="{{ $loop->first ? 'high' : 'low' }}" decoding="async">
                                            </a>
                                        @else
                                            <img src="{{ asset('storage/' . $banner->image) }}" class="w-100 banner-img"
                                                alt="GREECO Banner" width="2160" height="1215"
                                                loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                                fetchpriority="{{ $loop->first ? 'high' : 'low' }}" decoding="async">
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <!-- Slide Fallback 1 -->
                            <div class="swiper-slide fallback-slide-1">
                                <div class="swiper-inner">
                                    <img src="{{ asset('assets/images/5.webp') }}" class="w-100 banner-img" alt="GREECO Banner"
                                        width="2160" height="1215" loading="eager" fetchpriority="high" decoding="async">
                                </div>
                            </div>
                            <!-- Slide Fallback 2 -->
                            <div class="swiper-slide fallback-slide-2">
                                <div class="swiper-inner">
                                    <img src="{{ asset('assets/images/6.webp') }}" class="w-100 banner-img" alt="GREECO Banner"
                                        width="2160" height="1215" loading="lazy" fetchpriority="low" decoding="async">
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Navigation buttons -->
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-button-next"></div>

                </div>
            </div>
        </section>

        <section class="pb-50">
            <div class="container">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-6 mb-5 mb-lg-0 pb-4 pb-lg-0">
                        <div class="relative">
                            <div class="rounded-1 bg-body w-90 overflow-hidden wow zoomIn">
                                <img src="{{ asset('assets/images/misc/1.webp') }}" width="1024" height="1024" class="w-100 wow scaleIn"
                                    style="height: auto;" loading="lazy" decoding="async"
                                    alt="{{ __('Kinh tế xanh bền vững GREECO') }}">
                             </div>
                             <div class="rounded-1 bg-body w-50 abs mb-min-50 end-0 bottom-0 z-2 overflow-hidden shadow-soft wow zoomIn"
                                 data-wow-delay=".2s">
                                 <img src="{{ asset('assets/images/misc/2.webp') }}" width="1024" height="1024" class="w-100 wow scaleIn"
                                     style="height: auto;" loading="lazy" decoding="async"
                                     data-wow-delay=".2s" alt="{{ __('Giải pháp năng lượng tái tạo GREECO') }}">
                             </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="ps-lg-5 position-relative z-3">
                            <div class="subtitle id-color wow fadeInUp" data-wow-delay=".2s">{{ __('Chào mừng đến với GREECO') }}</div>
                            <h1 class="text-uppercase wow fadeInUp h2 text-black" data-wow-delay=".4s">{{ __('Nghiên cứu & Thúc đẩy') }} <span
                                    class="text-black">{{ __('Kinh tế Xanh') }}</span></h1>
                            <p class="wow fadeInUp text-black" data-wow-delay=".6s">{{ __('Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) là tổ chức khoa học và công nghệ hoạt động trong lĩnh vực nghiên cứu, ứng dụng và chuyển giao các giải pháp phát triển bền vững, kinh tế xanh và công nghệ môi trường. Với đội ngũ chuyên gia đa ngành trong các lĩnh vực kỹ thuật hóa học, kỹ thuật môi trường, năng lượng tái tạo, viễn thám, địa kỹ thuật và quản trị phát triển bền vững, GREECO hướng đến việc kết nối nghiên cứu khoa học với thực tiễn, tạo ra các giải pháp đổi mới sáng tạo phục vụ doanh nghiệp, cộng đồng và cơ quan quản lý.') }}</p>
                            <a class="btn-main wow fadeInUp" href="{{ website_route('services.index') }}" data-wow-delay=".6s">{{ __('Lĩnh vực hoạt động') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- marquee section begin -->
        <section class="pt-2 pb-1 bg-light mt90">
            <div class="wow fadeInRight d-flex">
                <div class="de-marquee-list relative wow">
                    <span class="fs-36 lh-1 mx-4 text-uppercase title-font">{{ __('01. Kinh tế Tuần hoàn') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-uppercase title-font">{{ __('02. Tư vấn Môi trường & Khí hậu') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-uppercase title-font">{{ __('03. Tín chỉ Carbon') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-uppercase title-font">{{ __('04. Năng lượng Tái tạo') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-uppercase title-font">{{ __('05. Chuyển giao Công nghệ Xanh') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-uppercase title-font">{{ __('06. Đào tạo Phát triển Bền vững') }}</span>
                </div>
            </div>
        </section>
        <!-- marquee section end -->

        <!-- marquee section begin -->
        <section class="pt-2 pb-1 bg-color mb60">
            <div class="wow fadeInLeft d-flex">
                <div class="de-marquee-list-2 relative wow">
                    <span class="fs-36 lh-1 mx-4 text-white text-uppercase title-font">{{ __('01. Kinh tế Tuần hoàn') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-white text-uppercase title-font">{{ __('02. Tư vấn Môi trường & Khí hậu') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-white text-uppercase title-font">{{ __('03. Tín chỉ Carbon') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-white text-uppercase title-font">{{ __('04. Năng lượng Tái tạo') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-white text-uppercase title-font">{{ __('05. Chuyển giao Công nghệ Xanh') }}</span>
                    <span class="fs-36 lh-1 mx-4 text-white text-uppercase title-font">{{ __('06. Đào tạo Phát triển Bền vững') }}</span>
                </div>
            </div>
        </section>
        <!-- marquee section end -->

        <section class="p-4">
            <div class="container-fluid featured-services-grid">
                <div class="row g-4">
                    @foreach($serviceCategories as $category)
                        <div class="col-lg-4 col-sm-6 wow fadeInRight" data-wow-delay="{{ ($loop->index % 3) * 0.3 }}s">
                            <a class="featured-service-link" href="{{ $category['url'] }}"
                                aria-label="{{ __('Xem chi tiết') }} {{ $category['name'] }}">
                                <div class="bg-color text-light rounded-1 overflow-hidden h-100 d-flex flex-column">
                                    <div class="hover relative overflow-hidden text-light text-center">
                                        <img src="{{ $category['image'] }}" width="1024" height="1024" class="hover-scale-1-1 w-100"
                                            style="height: auto;" loading="lazy" decoding="async"
                                            alt="{{ $category['name'] }}">
                                        <div class="abs w-100 px-4 hover-op-1 z-4 hover-mt-40 abs-centered">
                                            <span class="btn-main">{{ __('Xem chi tiết') }}</span>
                                        </div>
                                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="abs abs-centered w-20"
                                            style="height: auto;" loading="lazy" decoding="async"
                                            alt="GREECO icon">
                                        <div class="abs z-2 top-0 w-100 h-100 hover-op-1 service-hover-scrim"></div>
                                        <div class="abs z-2 bottom-0 mb-3 w-100 text-center hover-op-0">
                                            <h4 class="mb-3">{{ $category['name'] }}</h4>
                                        </div>
                                        <div class="gradient-trans-color-bottom abs w-100 h-40 bottom-0 z-1"></div>
                                    </div>

                                    <div class="p-4 py-2 flex-grow-1">
                                        <p class="mt-3">{{ $category['description'] }}</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="jarallax text-light relative">
            <img src="{{ asset('assets/images/background/8.webp') }}" width="1024" height="1024" class="jarallax-img"
                loading="lazy" decoding="async"
                alt="{{ __('Hành trình phát triển GREECO') }}">
            <div class="de-overlay" style="background: linear-gradient(90deg, rgba(30, 31, 34, 0.85) 0%, rgba(30, 31, 34, 0.45) 100%);"></div>
            <div class="container relative z-1">
                <div class="row g-4 gx-5 align-items-center">
                    <div class="col-lg-6">
                        <div class="subtitle wow fadeInUp mb-3">{{ setting('journey_subtitle', __('Định hướng phát triển')) }}</div>
                        <h2 class="text-uppercase wow fadeInUp" data-wow-delay=".2s">{{ setting('journey_title_1', __('Kiến tạo Giá trị Kinh tế Xanh')) }} <span
                                class="id-color-2">{{ setting('journey_title_2', __('từ những bước đầu')) }}</span></h2>
                        <p class="wow fadeInUp">{{ setting('journey_desc', __('Được thành lập bởi đội ngũ nhà khoa học, chuyên gia tâm huyết, Viện GREECO định hướng kết nối nghiên cứu với thực tiễn, đồng hành cùng doanh nghiệp và cộng đồng trong các giải pháp chuyển đổi xanh, phát triển bền vững.')) }}</p>
                        <a class="btn-main btn-line wow fadeInUp" href="{{ website_route('projects.index') }}"
                            data-wow-delay=".6s">{{ __('Dự án nghiên cứu') }}</a>
                    </div>

                    <div class="col-lg-6">
                        <div class="row g-4">
                            <div class="col-sm-6">
                                <div class="row g-4">
                                    <div class="col-lg-12">
                                        <div class="text-center p-4 bg-blur rounded-1">
                                            <h4 class="mb-1 fs-24">{{ setting('journey_box1_title', __('Uy tín & Khoa học')) }}</h4>
                                            <div class="de-rating-ext fs-18">
                                                <div class="d-stars">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <div class="fs-15 mb-2">{{ setting('journey_box1_desc', __('Đánh giá từ đối tác chiến lược')) }}</div>
                                                <img src="{{ asset('assets/images/misc/trustpilot.webp') }}" width="600" height="148" class="w-120px"
                                                    style="height: auto;" loading="lazy" decoding="async"
                                                    alt="Trustpilot rating GREECO">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="rounded-1 relative bg-blur p-4">
                                            <img src="{{ setting('icon_journey_tree') ? asset('storage/' . setting('icon_journey_tree')) : asset('assets/images/icons/tree.png') }}"
                                                width="512" height="512" loading="lazy" decoding="async"
                                                class="abs abs-middle w-60px" alt="{{ __('Dự án thành công icon') }}">
                                            <div class="de_count ps-80 wow fadeInUp">
                                                <h2 class="mb-0 fs-32"><span class="timer" data-to="{{ setting('journey_box2_count', '550') }}"
                                                        data-speed="3000"></span>+</h2>
                                                <span class="op-7">{{ setting('journey_box2_desc', __('Dự án tư vấn thành công')) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="row g-4">
                                    <div class="spacer-single sm-hide"></div>
                                    <div class="col-lg-12">
                                        <div class="rounded-1 relative bg-blur p-4">
                                            <img src="{{ setting('icon_journey_happy') ? asset('storage/' . setting('icon_journey_happy')) : asset('assets/images/icons/happy.png') }}"
                                                width="512" height="512" loading="lazy" decoding="async"
                                                class="abs abs-middle w-60px" alt="{{ __('Doanh nghiệp đồng hành icon') }}">
                                            <div class="de_count ps-80 wow fadeInUp">
                                                <h2 class="mb-0 fs-32"><span class="timer" data-to="{{ setting('journey_box3_count', '850') }}"
                                                        data-speed="3000"></span>+</h2>
                                                <span class="op-7">{{ setting('journey_box3_desc', __('Doanh nghiệp đồng hành')) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="text-center p-4 bg-blur rounded-1">
                                            <h4 class="mb-1 fs-24">{{ setting('journey_box4_title', __('Xếp hạng 4.8/5')) }}</h4>
                                            <div class="de-rating-ext fs-18">
                                                <div class="d-stars">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <div class="fs-15 mb-2">{{ setting('journey_box4_desc', __('Khảo sát chất lượng dịch vụ')) }}</div>
                                                <img src="{{ asset('assets/images/misc/google.webp') }}" width="600" height="148" class="w-120px"
                                                    style="height: auto;" loading="lazy" decoding="async"
                                                    alt="Google review GREECO">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>


    <section class="jarallax text-light relative">
        <img src="{{ asset('assets/images/background/11.webp') }}" width="1024" height="1024" class="jarallax-img" alt="{{ __('Dịch vụ khoa học GREECO') }}"
            loading="lazy" decoding="async">
        <div class="de-overlay" style="background: rgba(30, 31, 34, 0.90);"></div>
        <div class="container relative z-2">
            <div class="row g-4">
                <div class="row g-4 mb-3 align-items-center justify-content-center">
                    <div class="col-xl-6 text-center">
                        <div class="subtitle wow fadeInUp">{{ __('Dịch vụ khoa học') }}</div>
                        <h2 class="text-uppercase wow fadeInUp" data-wow-delay=".2s">{{ __('Dịch vụ &') }} <span class="id-color">{{ __('Tư vấn') }}</span></h2>
                    </div>
                </div>
            </div>
            <div class="row justify-content-center g-lg-4 gx-lg-5 wow fadeInUp">
                <div class="col-xl-8">
                    <div class="d-flex justify-content-between pb-3 mb-3 border-bottom border-white-op-1 align-items-center consult-item-row">
                        <div>
                            <h5 class="mb-1 text-white">{{ __('Tư vấn Kiểm kê Khí nhà kính') }}</h5>
                            <p class="mb-0 op-7 fs-14">{{ __('Xác định phát thải carbon cấp cơ sở và xây dựng báo cáo giảm phát thải.') }}</p>
                        </div>
                        <div class="text-end">
                            <h5 class="fw-500 mb-0"><a href="{{ website_route('contact') }}" class="id-color text-decoration-none">{{ __('Liên hệ') }} <i class="fa-solid fa-arrow-right ms-1 fs-12"></i></a></h5>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pb-3 mb-3 border-bottom border-white-op-1 align-items-center consult-item-row">
                        <div>
                            <h5 class="mb-1 text-white">{{ __('Đánh giá tác động môi trường (ĐTM)') }}</h5>
                            <p class="mb-0 op-7 fs-14">{{ __('Khảo sát hiện trạng và thực hiện hồ sơ pháp lý ĐTM toàn diện.') }}</p>
                        </div>
                        <div class="text-end">
                            <h5 class="fw-500 mb-0"><a href="{{ website_route('contact') }}" class="id-color text-decoration-none">{{ __('Liên hệ') }} <i class="fa-solid fa-arrow-right ms-1 fs-12"></i></a></h5>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pb-3 mb-3 border-bottom border-white-op-1 align-items-center consult-item-row">
                        <div>
                            <h5 class="mb-1 text-white">{{ __('Tư vấn dự án Tín chỉ Carbon') }}</h5>
                            <p class="mb-0 op-7 fs-14">{{ __('Khảo sát khả thi, đăng ký và theo dõi phát hành chứng chỉ carbon.') }}</p>
                        </div>
                        <div class="text-end">
                            <h5 class="fw-500 mb-0"><a href="{{ website_route('contact') }}" class="id-color text-decoration-none">{{ __('Liên hệ') }} <i class="fa-solid fa-arrow-right ms-1 fs-12"></i></a></h5>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pb-3 mb-3 border-bottom border-white-op-1 align-items-center consult-item-row">
                        <div>
                            <h5 class="mb-1 text-white">{{ __('Xây dựng Mô hình Kinh tế Tuần hoàn') }}</h5>
                            <p class="mb-0 op-7 fs-14">{{ __('Tư vấn giải pháp giảm thiểu rác thải, tuần hoàn tài nguyên tối ưu.') }}</p>
                        </div>
                        <div class="text-end">
                            <h5 class="fw-500 mb-0"><a href="{{ website_route('contact') }}" class="id-color text-decoration-none">{{ __('Liên hệ') }} <i class="fa-solid fa-arrow-right ms-1 fs-12"></i></a></h5>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pb-3 mb-3 border-bottom border-white-op-1 align-items-center consult-item-row">
                        <div>
                            <h5 class="mb-1 text-white">{{ __('Đào tạo và lập báo cáo ESG') }}</h5>
                            <p class="mb-0 op-7 fs-14">{{ __('Nâng cao năng lực và hướng dẫn lập báo cáo ESG chuẩn GRI cho doanh nghiệp.') }}</p>
                        </div>
                        <div class="text-end">
                            <h5 class="fw-500 mb-0"><a href="{{ website_route('contact') }}" class="id-color text-decoration-none">{{ __('Liên hệ') }} <i class="fa-solid fa-arrow-right ms-1 fs-12"></i></a></h5>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pb-3 mb-3 border-bottom border-white-op-1 align-items-center consult-item-row">
                        <div>
                            <h5 class="mb-1 text-white">{{ __('Chuyển giao công nghệ xử lý nước & rác') }}</h5>
                            <p class="mb-0 op-7 fs-14">{{ __('Giải pháp kỹ thuật hiện đại cho xử lý nước thải và rác thải hữu cơ.') }}</p>
                        </div>
                        <div class="text-end">
                            <h5 class="fw-500 mb-0"><a href="{{ website_route('contact') }}" class="id-color text-decoration-none">{{ __('Liên hệ') }} <i class="fa-solid fa-arrow-right ms-1 fs-12"></i></a></h5>
                        </div>
                    </div>
                </div>

                <div class="col-lg-12 text-center">
                    <a class="btn-main wow fadeInUp" href="{{ website_route('services.tu-van') }}">{{ __('Xem thêm dịch vụ') }}</a>
                </div>

            </div>
        </div>
    </section>

    <!-- Dynamic Latest Posts Section -->
    @if($latestPosts->isNotEmpty())
        <section class="home-news-section bg-light">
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
                                            @if($post->excerpt)
                                                <p class="home-news-card-excerpt">{{ Str::limit(strip_tags($post->excerpt), 120) }}</p>
                                            @endif
                                            <div class="home-news-card-footer">
                                                @if($postDate)
                                                    <span class="home-news-card-date">{{ $postDate }}</span>
                                                @endif
                                                <span class="home-news-card-views">
                                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                                    {{ number_format($post->views_count ?? 0) }}
                                                </span>
                                            </div>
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

    <section class="bg-light pt-0">
        <div class="container">
            <div class="row g-4 mb-3 align-items-center justify-content-center">
                <div class="col-lg-6 text-center">
                    <div class="subtitle wow fadeInUp">{{ __('Tại sao chọn GREECO') }}</div>
                    <h2 class="text-uppercase wow fadeInUp" data-wow-delay=".2s">{{ __('Cam kết Hành động vì') }} <span
                            class="id-color-2">{{ __('Tương lai Xanh') }}</span></h2>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6 wow fadeInUp">
                    <div class="relative h-100 bg-color text-light padding30 rounded-1">
                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="w-50px mb-3" style="height: auto;" alt="GREECO Icon" loading="lazy" decoding="async">
                        <div class="abs m-3 top-0 end-0 p-2 rounded-2 mb-3">01</div>
                        <div>
                            <h4>{{ __('Đội ngũ chuyên gia đầu ngành') }}</h4>
                            <p class="mb-0">{{ __('Quy tụ các nhà khoa học, giáo sư, tiến sĩ và chuyên gia giàu kinh nghiệm thực tiễn trong lĩnh vực môi trường và kinh tế.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 wow fadeInUp">
                    <div class="relative h-100 bg-color text-light padding30 rounded-1">
                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="w-50px mb-3" style="height: auto;" alt="GREECO Icon" loading="lazy" decoding="async">
                        <div class="abs m-3 top-0 end-0 p-2 rounded-2 mb-3">02</div>
                        <div>
                            <h4>{{ __('Giải pháp thiết thực & Tối ưu') }}</h4>
                            <p class="mb-0">{{ __('Chúng tôi nghiên cứu và thiết kế các giải pháp tối ưu, phù hợp nhất với điều kiện đặc thù của từng địa phương và doanh nghiệp.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 wow fadeInUp">
                    <div class="relative h-100 bg-color text-light padding30 rounded-1">
                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="w-50px mb-3" style="height: auto;" alt="GREECO Icon" loading="lazy" decoding="async">
                        <div class="abs m-3 top-0 end-0 p-2 rounded-2 mb-3">03</div>
                        <div>
                            <h4>{{ __('Dịch vụ khoa học toàn diện') }}</h4>
                            <p class="mb-0">{{ __('Cung cấp trọn gói từ nghiên cứu lý thuyết, chuyển giao công nghệ đến hỗ trợ triển khai thực tế.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 wow fadeInUp">
                    <div class="relative h-100 bg-color-2 text-light padding30 rounded-1">
                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="w-50px mb-3" style="height: auto;" alt="GREECO Icon" loading="lazy" decoding="async">
                        <div class="abs m-3 top-0 end-0 p-2 rounded-2 mb-3">04</div>
                        <div>
                            <h4>{{ __('Bảo chứng chất lượng khoa học') }}</h4>
                            <p class="mb-0">{{ __('Mọi sản phẩm tư vấn của GREECO đều dựa trên nền tảng nghiên cứu thực chứng và số liệu chính xác.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 wow fadeInUp">
                    <div class="relative h-100 bg-color-2 text-light padding30 rounded-1">
                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="w-50px mb-3" style="height: auto;" alt="GREECO Icon" loading="lazy" decoding="async">
                        <div class="abs m-3 top-0 end-0 p-2 rounded-2 mb-3">05</div>
                        <div>
                            <h4>{{ __('Mô hình phát triển bền vững') }}</h4>
                            <p class="mb-0">{{ __('Thúc đẩy tăng trưởng xanh thông qua các mô hình thực tiễn giúp bảo vệ và phục hồi tài nguyên thiên nhiên.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 wow fadeInUp">
                    <div class="relative h-100 bg-color-2 text-light padding30 rounded-1">
                        <img src="{{ setting('logo_icon') ? asset('storage/' . setting('logo_icon')) : asset('assets/images/logo-icon.webp') }}" width="166" height="166" class="w-50px mb-3" style="height: auto;" alt="GREECO Icon" loading="lazy" decoding="async">
                        <div class="abs m-3 top-0 end-0 p-2 rounded-2 mb-3">06</div>
                        <div>
                            <h4>{{ __('Cam kết chất lượng') }}</h4>
                            <p class="mb-0">{{ __('Sự tin cậy và phát triển bền vững của đối tác là ưu tiên hàng đầu của chúng tôi. Những dự án thành công là minh chứng rõ nét cho năng lực và chất lượng dịch vụ của Viện.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="jarallax text-light relative">
        <img src="{{ asset('assets/images/background/4.webp') }}" width="1024" height="1024" class="jarallax-img" alt="{{ __('Đánh giá đối tác GREECO') }}"
            loading="lazy" decoding="async">
        <div class="de-overlay"></div>
        <div class="container relative z-2">
            <div class="row justify-content-center">
                <div class="col-lg-10 text-center">
                    <div class="owl-single-dots owl-carousel owl-theme">
                        <div class="item">
                            <i class="icofont-quote-left fs-40 mb-4 wow fadeInUp id-color-2"></i>
                            <h3 class="mb-4 wow fadeInUp fs-32">{{ setting('testimonial_content', __('Chúng tôi đánh giá rất cao sự chuyên nghiệp và kiến thức chuyên sâu của Viện GREECO trong việc tư vấn lộ trình Net Zero và ESG. Giải pháp của Viện rất thiết thực, hiệu quả và dễ dàng tích hợp vào hệ thống của chúng tôi.')) }}</h3>
                            <span>{{ setting('testimonial_author', __('ThS. Lê Hoàng Nam')) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="container">
            <div class="row g-4 align-items-center justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="subtitle wow fadeInUp">{{ __('Dự án & Công trình') }}</div>
                    <h2 class="text-uppercase mb-4 wow fadeInUp" data-wow-delay=".2s">{{ __('Nghiên cứu &') }} <span
                            class="id-color-2">{{ __('Dự án Mới') }}</span></h2>
                </div>
            </div>

            <div class="row g-4">
                @if($featuredProjects->isNotEmpty())
                    @foreach($featuredProjects as $project)
                        <div class="col-lg-6">
                            <div class="hover project-card-custom rounded-1 overflow-hidden relative text-light wow fadeInRight"
                                data-wow-delay="{{ ($loop->index % 2) * 0.3 }}s">
                                <a href="{{ website_route('slug.show', $project->slug) }}" class="abs w-100 h-100 z-5" aria-label="{{ $project->title }}"></a>
                                <img src="{{ $project->thumbnail ? asset('storage/' . $project->thumbnail) : asset('assets/images/projects/' . (($loop->index % 2) + 1) . '.jpg') }}"
                                     width="1024" height="1024" class="hover-scale-1-1 w-100" style="height: auto;" alt="{{ $project->title }}" loading="lazy" decoding="async">
                                <div class="abs z-2 bottom-0 w-100">
                                    <div class="bg-blur d-flex m-4 p-3 px-4 rounded-1 justify-content-between align-items-center">
                                        <div class="d-flex">
                                            <div class="me-5">
                                                {{ __('Dự án') }}
                                                <h5>{{ $project->title }}</h5>
                                            </div>
                                            <div>
                                                {{ __('Địa điểm') }}
                                                <h5>{{ $project->location ?: 'GREECO' }}</h5>
                                            </div>
                                        </div>

                                        <div class="w-40px">
                                            <img src="{{ asset('assets/images/misc/right-arrow.webp') }}" width="512" height="258" class="w-100" style="height: auto;" alt="arrow" loading="lazy" decoding="async">
                                        </div>
                                    </div>
                                </div>
                                <div class="gradient-trans-color-bottom abs w-100 h-40 bottom-0"></div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <!-- Fallback static projects -->
                    <div class="col-lg-6">
                        <div class="hover project-card-custom rounded-1 overflow-hidden relative text-light wow fadeInRight" data-wow-delay=".3s">
                            <a href="{{ website_route('projects.index') }}" class="abs w-100 h-100 z-5" aria-label="{{ __('Ứng dụng Kinh tế Tuần hoàn') }}"></a>
                            <img src="{{ asset('assets/images/projects/1.jpg') }}" width="1024" height="1024" class="hover-scale-1-1 w-100"
                                style="height: auto;" loading="lazy" decoding="async"
                                alt="{{ __('Ứng dụng Kinh tế Tuần hoàn') }}">
                            <div class="abs z-2 bottom-0 w-100">
                                <div class="bg-blur d-flex m-4 p-3 px-4 rounded-1 justify-content-between align-items-center">
                                    <div class="d-flex">
                                        <div class="me-5">
                                            {{ __('Dự án') }}
                                            <h5>{{ __('Ứng dụng Kinh tế Tuần hoàn') }}</h5>
                                        </div>
                                        <div>
                                            {{ __('Địa điểm') }}
                                            <h5>{{ __('Dự án Cát Lái, TP. HCM') }}</h5>
                                        </div>
                                    </div>
                                    <div class="w-40px">
                                        <img src="{{ asset('assets/images/misc/right-arrow.webp') }}" width="512" height="258" class="w-100" style="height: auto;" alt="arrow" loading="lazy" decoding="async">
                                    </div>
                                </div>
                            </div>
                            <div class="gradient-trans-color-bottom abs w-100 h-40 bottom-0"></div>
                        </div>
                    </div>
                @endif

                <div class="col-lg-12 text-center">
                    <a class="btn-main wow fadeInUp" href="{{ website_route('projects.index') }}">{{ __('Xem tất cả dự án') }}</a>
                </div>

            </div>
        </div>
    </section>

    @if($teamMembers->isNotEmpty())
        <section class="bg-light">
            <div class="container">
                <div class="row g-4 mb-3 justify-content-center">
                    <div class="col-lg-6 text-center">
                        <div class="subtitle wow fadeInUp">{{ __('Hội đồng khoa học') }}</div>
                        <h2 class="text-uppercase wow fadeInUp" data-wow-delay=".2s">
                            {{ __('Ban lãnh đạo &') }} <span class="id-color-2">{{ __('Chuyên gia') }}</span>
                        </h2>
                    </div>
                </div>

                <div class="row g-4">
                    @foreach($teamMembers as $member)
                        <div class="col-xl-3 col-lg-4 col-md-6 wow fadeInUp" data-wow-delay="{{ ($loop->index % 4) * 0.1 }}s">
                            <div class="relative team-member-card">
                                <div class="abs bottom-0 w-100">
                                    <div class="d-flex justify-content-between align-items-center rounded-1 m-4 bg-white p-4">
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
                <div class="text-center mt-5">
                    <a class="btn-main wow fadeInUp" href="{{ website_route('team') }}">{{ __('Xem tất cả') }}</a>
                </div>
            </div>
        </section>
    @endif

    <!-- Dynamic Partners Logos Marquee -->
    @if($partners->isNotEmpty())
        <section class="py-5 bg-white border-top border-bottom partners-marquee-section">
            <div class="container-fluid px-0">
                <div class="text-center mb-4 wow fadeInUp px-3">
                    <div class="subtitle">{{ __('Đối tác của Greeco') }}</div>
                    <h4 class="text-uppercase id-color-2 wow fadeInUp" data-wow-delay=".2s">{{ __('Đối tác & Khách hàng đồng hành') }}</h4>
                </div>
                <div class="partners-track-wrapper">
                    {{-- Render 3 lần để tạo vòng lặp liền mạch dù ít hay nhiều partners --}}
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
        </section>
    @endif

    </div>
@endsection
