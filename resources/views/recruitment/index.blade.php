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

    <x-greeco-page-banner
        :title="__('Tuyển dụng')"
        :subtitle="__('Gia nhập đội ngũ GREECO — Đồng hành cùng doanh nghiệp trên hành trình chuyển đổi xanh và phát triển bền vững.')"
        :image="asset('assets/images/services/4.webp')"
        :breadcrumbs="$breadcrumbs"
    />

    {{-- 1. Culture / EVP Section --}}
    <section class="greeco-careers-evp">
        <div class="container">
            <div class="greeco-careers-evp-header">
                <h2 class="greeco-careers-section-title">
                    {{ __('Gia nhập GREECO – Học hỏi mỗi ngày, phát triển sự nghiệp bền vững.') }}
                </h2>
                <p class="greeco-careers-section-lead">
                    {{ __('Tại Viện Nghiên cứu và Phát triển Kinh tế Xanh (GREECO), mỗi thành viên không chỉ thực hiện công việc chuyên môn mà còn trực tiếp đóng góp vào các giải pháp Net Zero, kinh tế tuần hoàn và phát triển bền vững cho cộng đồng doanh nghiệp Việt Nam.') }}
                </p>
            </div>

            <div class="row g-4">
                @foreach ($evpCards as $card)
                    <div class="col-12 col-sm-6 col-lg-3">
                        <article class="greeco-evp-card h-100">
                            <div class="greeco-evp-card-media">
                                <img
                                    src="{{ $card['image'] }}"
                                    alt="{{ $card['badge'] }}"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="greeco-evp-card-badge">
                                    <span>{{ $card['badge'] }}</span>
                                </div>
                            </div>
                            <p class="greeco-evp-card-desc">{{ $card['desc'] }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2. Highlight Quote Banner --}}
    <section class="greeco-careers-quote-section">
        <div class="container">
            <div class="greeco-careers-quote-box">
                <span class="greeco-careers-quote-mark greeco-careers-quote-mark--open" aria-hidden="true">&ldquo;</span>
                <div class="greeco-careers-quote-content">
                    <p>
                        {{ __('Chúng tôi tin rằng con người là nền tảng cốt lõi cho mọi bước tiến của kinh tế xanh. GREECO luôn tìm kiếm những đồng đội giàu nhiệt huyết, tư duy chuẩn mực và khao khát tạo ra giá trị tích cực cho môi trường và xã hội.') }}
                    </p>
                    <p class="mb-0">
                        {{ __('Dù bạn là chuyên gia giàu kinh nghiệm hay tài năng trẻ đầy triển vọng, GREECO luôn rộng mở chào đón bạn cùng kiến tạo tương lai bền vững.') }}
                    </p>
                </div>
                <span class="greeco-careers-quote-mark greeco-careers-quote-mark--close" aria-hidden="true">&rdquo;</span>
            </div>
        </div>
    </section>

    {{-- 3. Job Listings Table (Danh sách tuyển dụng) --}}
    <section class="greeco-careers-list-section" id="danh-sach-tuyen-dung">
        <div class="container">
            <div class="text-center mb-4 mb-lg-5">
                <h2 class="greeco-careers-list-heading">{{ __('Danh sách tuyển dụng') }}</h2>
            </div>

            @if ($jobs->isNotEmpty())
                <div class="greeco-jobs-table-wrap">
                    <table class="greeco-jobs-table">
                        <thead>
                            <tr>
                                <th class="greeco-col-stt">{{ __('STT') }}</th>
                                <th class="greeco-col-title">{{ __('Vị trí tuyển dụng') }}</th>
                                <th class="greeco-col-status">{{ __('Trạng thái') }}</th>
                                <th class="greeco-col-qty">{{ __('Số lượng') }}</th>
                                <th class="greeco-col-deadline">{{ __('Ngày hết hạn') }}</th>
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
                                    <td class="greeco-col-stt" data-label="{{ __('STT') }}">
                                        <span class="greeco-job-stt">{{ $stt }}</span>
                                    </td>
                                    <td class="greeco-col-title" data-label="{{ __('Vị trí tuyển dụng') }}">
                                        <a href="{{ $jobUrl }}" class="greeco-job-title-link">
                                            {{ $job->displayTitle() }}
                                        </a>
                                        @if ($job->department)
                                            <div class="greeco-job-dept-sub">{{ $job->department }}</div>
                                        @endif
                                    </td>
                                    <td class="greeco-col-status" data-label="{{ __('Trạng thái') }}">
                                        @if ($isOpen)
                                            <span class="greeco-job-status-pill greeco-job-status-pill--open">
                                                {{ __('Đang tuyển') }}
                                            </span>
                                        @else
                                            <span class="greeco-job-status-pill greeco-job-status-pill--closed">
                                                {{ __('Hết hạn') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="greeco-col-qty" data-label="{{ __('Số lượng') }}">
                                        <span class="greeco-job-qty">{{ $job->quantity ?: '--' }}</span>
                                    </td>
                                    <td class="greeco-col-deadline" data-label="{{ __('Ngày hết hạn') }}">
                                        <span class="greeco-job-deadline">
                                            {{ $job->deadline ? $job->deadline->format('d.m.Y') : __('Liên tục') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="greeco-jobs-empty">
                    <div class="greeco-jobs-empty-icon" aria-hidden="true">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>
                    <h3>{{ __('Hiện chưa có vị trí tuyển dụng mở') }}</h3>
                    <p>
                        {{ __('Bạn vẫn có thể gửi hồ sơ năng lực về email tuyển dụng của GREECO — chúng tôi sẽ chủ động liên hệ ngay khi có vị trí phù hợp.') }}
                    </p>
                    <a href="mailto:{{ setting('email', 'info@greeco.vn') }}" class="greeco-jobs-empty-cta">
                        <i class="fa-solid fa-envelope me-2" aria-hidden="true"></i>{{ setting('email', 'info@greeco.vn') }}
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
