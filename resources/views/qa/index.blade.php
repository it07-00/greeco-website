@php
    $seoTitle = __('Hỏi đáp Chuyên gia - Viện Nghiên cứu và Phát triển Kinh tế Xanh - GREECO');
    $seoDescription = __('Cổng tiếp nhận câu hỏi và giải đáp chuyên môn từ Hội đồng Chuyên gia Viện GREECO dành cho doanh nghiệp, khu công nghiệp về kiểm kê khí nhà kính, ESG, tín chỉ carbon, EPR và pháp lý môi trường.');
    $canonical = website_route('qa.index');
    $breadcrumbs = [
        ['name' => __('Trang chủ'), 'url' => website_route('home')],
        ['name' => __('Hỏi đáp'), 'url' => $canonical],
    ];
    $submitted = session('qa_submitted');
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/qa.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />

    <div class="no-bottom no-top qa-portal-page" id="content">
        <div id="top"></div>

        <x-greeco-page-banner
            :title="__('Cổng Hỏi đáp Doanh nghiệp & KCN')"
            :subtitle="__('Gửi câu hỏi trực tiếp tới Hội đồng Chuyên gia Viện GREECO về kiểm kê khí nhà kính, ESG, tín chỉ carbon, EPR và pháp lý môi trường.')"
            :image="asset('assets/images/services/5.webp')"
            :breadcrumbs="$breadcrumbs"
        />

        <section class="greeco-service-grid-section">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8 col-xl-7" id="qa-form-card">
                        <div class="qa-card">
                            <span class="qa-section-badge">
                                <i class="fa-solid fa-comments"></i> {{ __('Gửi câu hỏi mới') }}
                            </span>
                            <h2 class="h4 fw-bold text-dark mb-2">{{ __('Đặt câu hỏi cho Chuyên gia GREECO') }}</h2>
                            <p class="small mb-3" style="line-height: 1.6;">
                                {{ __('Thông tin liên hệ của doanh nghiệp được bảo mật. Đội ngũ chuyên gia GREECO sẽ phản hồi trực tiếp và cập nhật giải đáp cho các câu hỏi tiêu biểu.') }}
                            </p>

                            @if ($prefilledKcn !== '')
                                <div class="qa-kcn-banner">
                                    <i class="fa-solid fa-industry"></i>
                                    <span>{{ __('Khu công nghiệp:') }} {{ $prefilledKcn }}</span>
                                </div>
                            @endif

                            @if (is_array($submitted))
                                <div class="qa-success-box" role="alert">
                                    <div class="fw-bold text-success mb-1">
                                        <i class="fa-solid fa-circle-check me-1"></i> {{ __('Gửi câu hỏi thành công!') }}
                                    </div>
                                    <p class="small mb-2">
                                        {{ __('Cảm ơn') }} <strong>{{ $submitted['sender_name'] }}</strong> ({{ $submitted['company_name'] }}). {{ __('Chuyên gia GREECO đã tiếp nhận câu hỏi của bạn và sẽ phản hồi trong thời gian sớm nhất.') }}
                                    </p>
                                    <div class="small">
                                        {{ __('Mã theo dõi:') }}
                                        <span class="qa-success-code ms-1">{{ $submitted['code'] }}</span>
                                    </div>
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger mb-3" role="alert">
                                    <div class="fw-bold mb-1">{{ __('Vui lòng kiểm tra lại thông tin:') }}</div>
                                    <ul class="mb-0 ps-3 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ website_route('qa.store') }}" novalidate>
                                @csrf
                                <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="d-none">

                                <div class="mb-3">
                                    <label for="qa_sender_name" class="form-label fw-semibold">
                                        {{ __('Họ và tên') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="qa_sender_name"
                                        name="sender_name"
                                        value="{{ old('sender_name') }}"
                                        placeholder="{{ __('VD: Nguyễn Văn A') }}"
                                        class="form-control @error('sender_name') is-invalid @enderror"
                                        maxlength="191"
                                        required
                                    >
                                    @error('sender_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="mb-3">
                                    <label for="qa_company_name" class="form-label fw-semibold">
                                        {{ __('Tên doanh nghiệp / Tổ chức') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="qa_company_name"
                                        name="company_name"
                                        value="{{ old('company_name') }}"
                                        placeholder="{{ __('VD: Công ty TNHH Kinh tế Xanh Việt Nam') }}"
                                        class="form-control @error('company_name') is-invalid @enderror"
                                        maxlength="191"
                                        required
                                    >
                                    @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="mb-3">
                                    <label for="qa_industrial_park" class="form-label fw-semibold">
                                        {{ __('Khu công nghiệp (KCN) / Cụm CN') }}
                                    </label>
                                    <input
                                        type="text"
                                        id="qa_industrial_park"
                                        name="industrial_park"
                                        value="{{ old('industrial_park', $prefilledKcn) }}"
                                        placeholder="{{ __('Nhập tên Khu công nghiệp / Cụm công nghiệp...') }}"
                                        class="form-control @error('industrial_park') is-invalid @enderror"
                                        maxlength="191"
                                    >
                                    @error('industrial_park')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label for="qa_phone" class="form-label fw-semibold">
                                            {{ __('Số điện thoại / Zalo') }} <span class="text-danger">*</span>
                                        </label>
                                        <input
                                            type="tel"
                                            id="qa_phone"
                                            name="phone"
                                            value="{{ old('phone') }}"
                                            placeholder="{{ __('VD: 0909 123 456') }}"
                                            class="form-control @error('phone') is-invalid @enderror"
                                            maxlength="50"
                                            required
                                        >
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-6">
                                        <label for="qa_email" class="form-label fw-semibold">
                                            {{ __('Email nhận phản hồi') }}
                                        </label>
                                        <input
                                            type="email"
                                            id="qa_email"
                                            name="email"
                                            value="{{ old('email') }}"
                                            placeholder="{{ __('VD: nguyenvana@congty.vn') }}"
                                            class="form-control @error('email') is-invalid @enderror"
                                            maxlength="191"
                                        >
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="qa_topic" class="form-label fw-semibold">
                                        {{ __('Chủ đề câu hỏi') }} <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        id="qa_topic"
                                        name="topic"
                                        class="form-select @error('topic') is-invalid @enderror"
                                        required
                                    >
                                        @foreach ($topics as $key => $label)
                                            <option value="{{ $key }}" @selected(old('topic', $activeTopic ?: 'ghg_inventory') === $key)>
                                                {{ __($label) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('topic')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="mb-3">
                                    <label for="qa_title" class="form-label fw-semibold">
                                        {{ __('Tiêu đề câu hỏi') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="qa_title"
                                        name="title"
                                        value="{{ old('title') }}"
                                        placeholder="{{ __('VD: Doanh nghiệp có bắt buộc kiểm kê khí nhà kính trong năm 2026 không?') }}"
                                        class="form-control @error('title') is-invalid @enderror"
                                        maxlength="255"
                                        required
                                    >
                                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="mb-3">
                                    <label for="qa_question" class="form-label fw-semibold">
                                        {{ __('Nội dung câu hỏi chi tiết') }} <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        id="qa_question"
                                        name="question"
                                        rows="4"
                                        placeholder="{{ __('Mô tả cụ thể tình huống, lĩnh vực sản xuất hoặc vướng mắc pháp lý của doanh nghiệp để chuyên gia tư vấn chính xác nhất...') }}"
                                        class="form-control @error('question') is-invalid @enderror"
                                        maxlength="5000"
                                        required
                                    >{{ old('question') }}</textarea>
                                    @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <button type="submit" class="btn qa-submit-btn w-100">
                                    <i class="fa-solid fa-paper-plane me-2"></i>{{ __('Gửi câu hỏi ngay') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
