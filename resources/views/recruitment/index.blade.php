@extends('layouts.app')

@section('seo')
    <x-seo
        :title="__('Tuyển dụng') . ' - ' . __('Cơ hội nghề nghiệp') . ' | GREECO'"
        :description="__('Gia nhập Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO) — Học hỏi mỗi ngày, kiến tạo sự nghiệp xanh bền vững cùng đội ngũ chuyên gia đầu ngành.')"
        :canonical="website_route('recruitment.index')"
    />
@endsection

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/recruitment.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    @php
        $breadcrumbs = [
            ['name' => __('Trang chủ'), 'url' => website_route('home')],
            ['name' => __('Tuyển dụng'), 'url' => website_route('recruitment.index')],
        ];

        $evpCards = [
            [
                'image' => asset('assets/images/gallery/1.webp'),
                'badge' => __('Học hỏi thực tế'),
                'desc' => __('Trực tiếp tham gia các dự án kiểm kê khí nhà kính, tư vấn ESG và chuyển đổi xanh cho doanh nghiệp, khu công nghiệp trên toàn quốc.'),
            ],
            [
                'image' => asset('assets/images/gallery/2.webp'),
                'badge' => __('Phát triển chuyên môn'),
                'desc' => __('Được đồng hành, dẫn dắt bởi Hội đồng Giáo sư, Tiến sĩ và tài trợ đào tạo các chứng chỉ quốc tế như ISO 14064, GRI, CBAM.'),
            ],
            [
                'image' => asset('assets/images/gallery/3.webp'),
                'badge' => __('Môi trường chuyên nghiệp'),
                'desc' => __('Văn hóa nghiên cứu - ứng dụng cởi mở, tôn trọng sáng kiến cá nhân, đề cao giá trị thực chất và đạo đức nghề nghiệp.'),
            ],
            [
                'image' => asset('assets/images/gallery/4.webp'),
                'badge' => __('Mở rộng cơ hội nghề nghiệp'),
                'desc' => __('Lộ trình thăng tiến minh bạch cùng mạng lưới đối tác rộng khắp gồm hiệp hội ngành hàng, viện trường và các tập đoàn đa quốc gia.'),
            ],
        ];
    @endphp

    <x-ww-page-banner
        :title="__('Tuyển dụng')"
        :subtitle="__('Gia nhập đội ngũ GREECO — Đồng hành cùng doanh nghiệp trên hành trình chuyển đổi xanh và phát triển bền vững.')"
        :image="asset('assets/images/services/4.webp')"
        :breadcrumbs="$breadcrumbs"
    />

    {{-- 1. Culture / EVP Section --}}
    <section class="ww-careers-evp">
        <div class="container">
            <div class="ww-careers-evp-header">
                <h2 class="ww-careers-section-title">
                    {{ __('Gia nhập GREECO – Học hỏi mỗi ngày, phát triển sự nghiệp bền vững.') }}
                </h2>
                <p class="ww-careers-section-lead">
                    {{ __('Tại Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO), mỗi thành viên không chỉ thực hiện công việc chuyên môn mà còn trực tiếp đóng góp vào các giải pháp Net Zero, kinh tế tuần hoàn và phát triển bền vững cho cộng đồng doanh nghiệp Việt Nam.') }}
                </p>
            </div>

            <div class="row g-4">
                @foreach ($evpCards as $card)
                    <div class="col-12 col-sm-6 col-lg-3">
                        <article class="ww-evp-card h-100">
                            <div class="ww-evp-card-media">
                                <img
                                    src="{{ $card['image'] }}"
                                    alt="{{ $card['badge'] }}"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="ww-evp-card-badge">
                                    <span>{{ $card['badge'] }}</span>
                                </div>
                            </div>
                            <p class="ww-evp-card-desc">{{ $card['desc'] }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2. Highlight Quote Banner --}}
    <section class="ww-careers-quote-section">
        <div class="container">
            <div class="ww-careers-quote-box">
                <span class="ww-careers-quote-mark ww-careers-quote-mark--open" aria-hidden="true">&ldquo;</span>
                <div class="ww-careers-quote-content">
                    <p>
                        {{ __('Chúng tôi tin rằng con người là nền tảng cốt lõi cho mọi bước tiến của kinh tế xanh. GREECO luôn tìm kiếm những đồng đội giàu nhiệt huyết, tư duy chuẩn mực và khao khát tạo ra giá trị tích cực cho môi trường và xã hội.') }}
                    </p>
                    <p class="mb-0">
                        {{ __('Dù bạn là chuyên gia giàu kinh nghiệm hay tài năng trẻ đầy triển vọng, GREECO luôn rộng mở chào đón bạn cùng kiến tạo tương lai bền vững.') }}
                    </p>
                </div>
                <span class="ww-careers-quote-mark ww-careers-quote-mark--close" aria-hidden="true">&rdquo;</span>
            </div>
        </div>
    </section>

    {{-- 3. Job Listings Table (Danh sách tuyển dụng) --}}
    <section class="ww-careers-list-section" id="danh-sach-tuyen-dung">
        <div class="container">
            <div class="text-center mb-4 mb-lg-5">
                <h2 class="ww-careers-list-heading">{{ __('Danh sách tuyển dụng') }}</h2>
            </div>

            @if ($jobs->isNotEmpty())
                <div class="ww-jobs-table-wrap">
                    <table class="ww-jobs-table">
                        <thead>
                            <tr>
                                <th class="ww-col-stt">{{ __('STT') }}</th>
                                <th class="ww-col-title">{{ __('Vị trí tuyển dụng') }}</th>
                                <th class="ww-col-status">{{ __('Trạng thái') }}</th>
                                <th class="ww-col-qty">{{ __('Số lượng') }}</th>
                                <th class="ww-col-deadline">{{ __('Ngày hết hạn') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jobs as $index => $job)
                                @php
                                    $isOpen = $job->isOpen();
                                    $stt = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                                    $jobUrl = website_route('recruitment.show', ['jobPosting' => $job->slug]);
                                @endphp
                                <tr>
                                    <td class="ww-col-stt" data-label="{{ __('STT') }}">
                                        <span class="ww-job-stt">{{ $stt }}</span>
                                    </td>
                                    <td class="ww-col-title" data-label="{{ __('Vị trí tuyển dụng') }}">
                                        <a href="{{ $jobUrl }}" class="ww-job-title-link">
                                            {{ $job->displayTitle() }}
                                        </a>
                                        @if ($job->department)
                                            <div class="ww-job-dept-sub">{{ $job->department }}</div>
                                        @endif
                                    </td>
                                    <td class="ww-col-status" data-label="{{ __('Trạng thái') }}">
                                        @if ($isOpen)
                                            <span class="ww-job-status-pill ww-job-status-pill--open">
                                                {{ __('Đang tuyển') }}
                                            </span>
                                        @else
                                            <span class="ww-job-status-pill ww-job-status-pill--closed">
                                                {{ __('Hết hạn') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="ww-col-qty" data-label="{{ __('Số lượng') }}">
                                        <span class="ww-job-qty">{{ $job->quantity ?: '--' }}</span>
                                    </td>
                                    <td class="ww-col-deadline" data-label="{{ __('Ngày hết hạn') }}">
                                        <span class="ww-job-deadline">
                                            {{ $job->deadline ? $job->deadline->format('d.m.Y') : __('Liên tục') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="ww-jobs-empty">
                    <div class="ww-jobs-empty-icon" aria-hidden="true">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>
                    <h3>{{ __('Hiện chưa có vị trí tuyển dụng mở') }}</h3>
                    <p>
                        {{ __('Bạn vẫn có thể gửi hồ sơ năng lực về email tuyển dụng của GREECO — chúng tôi sẽ chủ động liên hệ ngay khi có vị trí phù hợp.') }}
                    </p>
                    <a href="mailto:{{ setting('email', 'info@greeco.vn') }}" class="ww-jobs-empty-cta">
                        <i class="fa-solid fa-envelope me-2" aria-hidden="true"></i>{{ setting('email', 'info@greeco.vn') }}
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
