@php
    $seoTitle = __('Đăng ký khóa học') . ' ' . $course->title . ' ' . __('- Viện nghiên cứu và phát triển kinh tế xanh - Greeco');
    $seoDescription = __('Đăng ký tham gia khóa học') . ' ' . $course->title . ' ' . __('tại Viện nghiên cứu và phát triển kinh tế xanh - Greeco.');
    $canonical = website_route('course-registration.create', $course);
    $indexable = false;
    $initialType = old('registration_type', 'company') === 'individual' ? 'individual' : 'company';
    $initialCount = $initialType === 'individual'
        ? 1
        : max(1, min(200, (int) form_text(old('attendee_count', 5))));
    if (! session()->hasOldInput()) {
        $initialCount = 1;
    }
    $otherCourses = $otherCourses ?? collect();
    $supportPhone = setting('phone');
    $supportEmail = setting('email');
    $hasOldInput = session()->hasOldInput();

    // Parse unit price in VND when price looks like "2.500.000đ" or "3,500,000 VNĐ"
    $rawPriceStr = trim((string) ($course->price ?? ''));
    $numericPrice = null;
    if ($rawPriceStr !== '' && preg_match('/^[\d.,\s]+(?:đ|vnđ|vnd)?$/iu', $rawPriceStr)) {
        $digitsOnly = preg_replace('/\D+/', '', $rawPriceStr);
        if ($digitsOnly !== '' && (int) $digitsOnly >= 10000) {
            $numericPrice = (int) $digitsOnly;
        }
    }
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/course-registrations.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <section class="registration-page">
        <div class="container">
            <div class="row g-4 align-items-start" data-pin-container>
                <div class="col-lg-8">
                    <div class="registration-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <a href="{{ website_route('slug.show', $course->slug) }}" class="registration-back-link mb-0">
                                <i class="fa-solid fa-arrow-left mt-1"></i>
                                {{ __('Quay lại thông tin khóa học') }}
                            </a>

                            @if ($otherCourses->isNotEmpty())
                                <details class="course-quick-switcher">
                                    <summary class="course-switcher-trigger">
                                        <i class="fa-solid fa-repeat"></i>
                                        {{ __('Đổi khóa học khác') }}
                                    </summary>
                                    <div class="course-switcher-popover">
                                        <label for="quick-switch-course" class="form-label small fw-bold mb-1">{{ __('Chọn khóa học khác:') }}</label>
                                        <select id="quick-switch-course" class="form-select form-select-sm">
                                            <option value="">{{ __('-- Chọn khóa học --') }}</option>
                                            @foreach ($otherCourses as $other)
                                                <option value="{{ website_route('course-registration.create', array_filter(['course' => $other->slug, 'source' => request('source') === 'qr' ? 'qr' : null])) }}">
                                                    {{ $other->title }}{{ $other->price ? ' (' . $other->price . ')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </details>
                            @endif
                        </div>

                        <div class="registration-eyebrow">{{ __('Thông tin đăng ký') }}</div>
                        <h1 class="registration-card-title">{{ __('Đăng ký') }} {{ $course->title }}</h1>
                        <p class="registration-card-intro mb-0">
                            {{ __('Để lại thông tin đơn vị và người đại diện liên hệ. Đội ngũ GREECO sẽ gửi báo giá, tư vấn lịch học và chốt danh sách học viên tham dự. Các trường có dấu') }} <span class="required-mark">*</span> {{ __('là bắt buộc.') }}
                        </p>

                        <ol class="registration-progress-bar" aria-label="{{ __('Tiến trình điền biểu mẫu') }}">
                            <li class="registration-progress-step is-active" data-progress-step="1">
                                <span class="step-dot">1</span>
                                <span class="step-text">{{ __('Hình thức & Đơn vị') }}</span>
                            </li>
                            <li class="registration-progress-step" data-progress-step="2">
                                <span class="step-dot">2</span>
                                <span class="step-text" id="progress-step-2-label">{{ $initialType === 'individual' ? __('Thông tin học viên') : __('Người đại diện') }}</span>
                            </li>
                            <li class="registration-progress-step" data-progress-step="3">
                                <span class="step-dot">3</span>
                                <span class="step-text">{{ __('Báo giá & Gửi') }}</span>
                            </li>
                        </ol>

                        <div id="registration-draft-banner" class="registration-draft-banner d-none" role="status">
                            <span>
                                <i class="fa-solid fa-clock-rotate-left me-1"></i>
                                {{ __('Đã khôi phục thông tin nháp bạn đang nhập trước đó.') }}
                            </span>
                            <button type="button" id="clear-registration-draft" class="btn btn-link btn-sm p-0 fw-bold text-danger text-decoration-none">
                                {{ __('Xóa bản nháp') }}
                            </button>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger mt-3" role="alert" id="registration-error-summary">
                                <div class="fw-bold mb-2">{{ __('Vui lòng kiểm tra lại thông tin:') }}</div>
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ website_route('course-registration.store', $course) }}" class="mt-4" id="course-registration-form">
                            @csrf
                            <input type="hidden" name="source" value="{{ request('source') === 'qr' ? 'qr' : 'website' }}">
                            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="d-none">

                            <h2 class="registration-section-title">{{ __('Hình thức đăng ký') }}</h2>

                            <div class="registration-type-grid" role="radiogroup" aria-label="{{ __('Hình thức đăng ký') }}">
                                <label class="registration-type-option">
                                    <input
                                        type="radio"
                                        name="registration_type"
                                        value="company"
                                        @checked($initialType === 'company')
                                    >
                                    <span class="registration-type-card">
                                        <span class="registration-type-icon"><i class="fa-solid fa-building"></i></span>
                                        <span>
                                            <span class="registration-type-title">{{ __('Doanh nghiệp') }}</span>
                                            <span class="registration-type-desc">{{ __('Cử 1 người đại diện nhận báo giá, chốt danh sách sau') }}</span>
                                        </span>
                                    </span>
                                </label>

                                <label class="registration-type-option">
                                    <input
                                        type="radio"
                                        name="registration_type"
                                        value="individual"
                                        @checked($initialType === 'individual')
                                    >
                                    <span class="registration-type-card">
                                        <span class="registration-type-icon"><i class="fa-solid fa-user"></i></span>
                                        <span>
                                            <span class="registration-type-title">{{ __('Cá nhân') }}</span>
                                            <span class="registration-type-desc">{{ __('Đăng ký tự do cho 1 học viên, không cần thông tin công ty') }}</span>
                                        </span>
                                    </span>
                                </label>
                            </div>

                            <div id="company-info-section" class="{{ $initialType === 'individual' ? 'd-none' : '' }}">
                                <h2 class="registration-section-title">{{ __('Thông tin doanh nghiệp') }}</h2>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-8">
                                        <label for="company_name" class="form-label fw-semibold">
                                            {{ __('Tên công ty') }} <span class="required-mark">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            class="form-control @error('company_name') is-invalid @enderror"
                                            id="company_name"
                                            name="company_name"
                                            value="{{ form_text(old('company_name')) }}"
                                            placeholder="{{ __('VD: Công ty TNHH Kinh tế Xanh Việt Nam') }}"
                                            maxlength="191"
                                            autocomplete="organization"
                                            data-company-required
                                            @if ($initialType === 'company') required @endif
                                        >
                                        @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-md-4">
                                        <label for="tax_code" class="form-label fw-semibold">
                                            {{ __('Mã số thuế') }} <span class="required-mark">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            class="form-control @error('tax_code') is-invalid @enderror"
                                            id="tax_code"
                                            name="tax_code"
                                            value="{{ form_text(old('tax_code')) }}"
                                            placeholder="{{ __('VD: 0312345678') }}"
                                            maxlength="50"
                                            data-company-required
                                            @if ($initialType === 'company') required @endif
                                        >
                                        @error('tax_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="company_address" class="form-label fw-semibold">
                                        {{ __('Địa chỉ') }} <span class="required-mark">*</span>
                                    </label>
                                    <textarea
                                        class="form-control @error('company_address') is-invalid @enderror"
                                        id="company_address"
                                        name="company_address"
                                        rows="2"
                                        placeholder="{{ __('VD: 150 Đường 38-CL, Phường Cát Lái, TP. HCM') }}"
                                        maxlength="1000"
                                        autocomplete="street-address"
                                        data-company-required
                                        @if ($initialType === 'company') required @endif
                                    >{{ form_text(old('company_address')) }}</textarea>
                                    @error('company_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="attendee-toolbar mb-2">
                                    <label for="attendee_count" class="form-label fw-semibold mb-1">
                                        {{ __('Số lượng học viên dự kiến') }} <span class="required-mark">*</span>
                                    </label>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <div class="attendee-stepper">
                                            <button type="button" class="attendee-stepper-btn" id="attendee-minus-btn" aria-label="{{ __('Giảm số người tham dự') }}">−</button>
                                            <input
                                                type="number"
                                                class="form-control attendee-count-input @error('attendee_count') is-invalid @enderror"
                                                id="attendee_count"
                                                name="attendee_count"
                                                value="{{ $initialCount }}"
                                                min="1"
                                                max="200"
                                                step="1"
                                                inputmode="numeric"
                                                required
                                            >
                                            <button type="button" class="attendee-stepper-btn" id="attendee-plus-btn" aria-label="{{ __('Tăng số người tham dự') }}">+</button>
                                        </div>

                                        <div class="attendee-preset-group" aria-label="{{ __('Chọn nhanh số lượng dự kiến') }}">
                                            @foreach ([1, 3, 5, 10, 15, 20] as $preset)
                                                <button type="button" class="attendee-preset-chip" data-attendee-preset="{{ $preset }}">
                                                    {{ $preset }} {{ __('người') }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                    @error('attendee_count')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                                    <div class="company-roster-note mt-2">
                                        <i class="fa-solid fa-circle-info text-success mt-1"></i>
                                        <span>{{ __('Chỉ cần nhập số lượng dự kiến để GREECO lập báo giá phù hợp. Danh sách họ tên thành phần tham dự sẽ được chốt sau khi thống nhất báo giá.') }}</span>
                                    </div>
                                </div>
                            </div>

                            <h2 class="registration-section-title" id="contact-section-heading">
                                {{ $initialType === 'individual' ? __('Thông tin người tham dự') : __('Thông tin người đại diện liên hệ') }}
                            </h2>
                            <p class="text-secondary small mb-3" id="contact-section-subtitle">
                                {{ $initialType === 'individual'
                                    ? __('GREECO sẽ liên hệ trực tiếp với bạn qua thông tin dưới đây để xác nhận lịch học.')
                                    : __('Người đại diện làm đầu mối nhận báo giá, hợp đồng và phối hợp chốt danh sách học viên cùng GREECO.') }}
                            </p>

                            <div class="attendee-card">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="contact_name" class="form-label fw-semibold">
                                            <span id="contact-name-label">{{ $initialType === 'individual' ? __('Họ và tên học viên') : __('Họ và tên người đại diện') }}</span>
                                            <span class="required-mark">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            class="form-control @error('contact_name') is-invalid @enderror"
                                            id="contact_name"
                                            name="contact_name"
                                            value="{{ form_text(old('contact_name')) }}"
                                            placeholder="{{ __('VD: Nguyễn Văn A') }}"
                                            maxlength="191"
                                            autocomplete="name"
                                            required
                                        >
                                        @error('contact_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="contact_job_title" class="form-label fw-semibold">
                                            {{ __('Chức vụ / Phòng ban') }}
                                        </label>
                                        <input
                                            type="text"
                                            class="form-control @error('contact_job_title') is-invalid @enderror"
                                            id="contact_job_title"
                                            name="contact_job_title"
                                            value="{{ form_text(old('contact_job_title')) }}"
                                            placeholder="{{ __('VD: Trưởng phòng Nhân sự / HSE / ESG') }}"
                                            maxlength="191"
                                            autocomplete="organization-title"
                                        >
                                        @error('contact_job_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="contact_email" class="form-label fw-semibold">
                                            {{ __('Email liên hệ') }} <span class="required-mark">*</span>
                                        </label>
                                        <input
                                            type="email"
                                            class="form-control @error('contact_email') is-invalid @enderror"
                                            id="contact_email"
                                            name="contact_email"
                                            value="{{ form_text(old('contact_email')) }}"
                                            placeholder="{{ __('VD: nguyenvana@congty.vn') }}"
                                            maxlength="191"
                                            autocomplete="email"
                                            required
                                        >
                                        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="contact_phone" class="form-label fw-semibold">
                                            {{ __('Số điện thoại / Zalo') }} <span class="required-mark">*</span>
                                        </label>
                                        <input
                                            type="tel"
                                            class="form-control @error('contact_phone') is-invalid @enderror"
                                            id="contact_phone"
                                            name="contact_phone"
                                            value="{{ form_text(old('contact_phone')) }}"
                                            placeholder="{{ __('VD: 0909 123 456') }}"
                                            maxlength="50"
                                            autocomplete="tel"
                                            required
                                        >
                                        @error('contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            <h2 class="registration-section-title">{{ __('Hóa đơn và nội dung cần tư vấn') }}</h2>

                            <div class="mb-3" id="invoice-email-group">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <label for="invoice_email" class="form-label fw-semibold mb-0">
                                        {{ __('Email nhận hóa đơn') }}
                                        <span class="required-mark {{ $initialType === 'individual' ? 'd-none' : '' }}" id="invoice-email-required-mark">*</span>
                                    </label>
                                    <button type="button" class="registration-inline-chip" id="copy-primary-email-btn">
                                        <i class="fa-regular fa-copy me-1"></i>{{ __('Dùng email người đại diện') }}
                                    </button>
                                </div>
                                <input
                                    type="email"
                                    class="form-control @error('invoice_email') is-invalid @enderror"
                                    id="invoice_email"
                                    name="invoice_email"
                                    value="{{ form_text(old('invoice_email')) }}"
                                    placeholder="{{ __('VD: ketoan@congty.vn') }}"
                                    maxlength="191"
                                    autocomplete="email"
                                    data-company-required
                                    @if ($initialType === 'company') required @endif
                                >
                                <div class="form-text small {{ $initialType === 'company' ? 'd-none' : '' }}" id="invoice-individual-hint">
                                    {{ __('Không bắt buộc đối với đăng ký cá nhân (chỉ điền nếu bạn cần nhận biên lai/hóa đơn qua email riêng).') }}
                                </div>
                                @error('invoice_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="consultation_question" class="form-label fw-semibold">
                                    {{ __('Câu hỏi cần giảng viên tư vấn và giải đáp') }}
                                </label>
                                <div class="consultation-quick-chips mb-2" aria-label="{{ __('Gợi ý nội dung cần tư vấn') }}">
                                    @foreach ([
                                        __('Xin báo giá ưu đãi theo số lượng dự kiến'),
                                        __('Tư vấn đào tạo In-house riêng tại doanh nghiệp'),
                                        __('Cần xuất hợp đồng & hóa đơn VAT'),
                                        __('Hỏi về lịch khai giảng & chứng nhận sau khóa học'),
                                    ] as $chipText)
                                        <button type="button" class="registration-inline-chip" data-question-chip="{{ $chipText }}">
                                            + {{ $chipText }}
                                        </button>
                                    @endforeach
                                </div>
                                <textarea
                                    class="form-control @error('consultation_question') is-invalid @enderror"
                                    id="consultation_question"
                                    name="consultation_question"
                                    rows="3"
                                    placeholder="{{ __('VD: Doanh nghiệp dự kiến cử nhóm kỹ thuật & HSE tham gia, muốn nhận báo giá và đề cương chi tiết...') }}"
                                    maxlength="5000"
                                >{{ form_text(old('consultation_question')) }}</textarea>
                                @error('consultation_question')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-check registration-consent-box my-4">
                                <input
                                    class="form-check-input @error('consent') is-invalid @enderror"
                                    type="checkbox"
                                    value="1"
                                    id="consent"
                                    name="consent"
                                    @checked(old('consent'))
                                    required
                                >
                                <label class="form-check-label" for="consent">
                                    {{ __('Tôi đồng ý cung cấp thông tin để GREECO liên hệ tư vấn báo giá và xử lý đăng ký khóa học.') }}
                                </label>
                                @error('consent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <button type="submit" class="btn btn-success registration-submit w-100" id="registration-submit-btn">
                                <span class="submit-default-label">
                                    <i class="fa-solid fa-paper-plane me-2"></i>{{ __('Gửi đăng ký khóa học') }}
                                </span>
                                <span class="submit-loading-label d-none">
                                    <i class="fa-solid fa-circle-notch fa-spin me-2"></i>{{ __('Đang gửi đăng ký...') }}
                                </span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="course-summary-card" data-pin-panel>
                        <div class="position-relative">
                            <img
                                src="{{ $course->image ? asset('storage/' . $course->image) : asset('assets/images/services/iso-9001-course.png') }}"
                                alt="{{ $course->title }}"
                                class="course-summary-image rounded-3 mb-3"
                                data-scale-reveal
                            >
                            @if ($course->category?->name || $course->tag)
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @if ($course->category?->name)
                                        <span class="summary-meta-pill">{{ $course->category->name }}</span>
                                    @endif
                                    @if ($course->tag)
                                        <span class="summary-meta-pill is-accent">{{ $course->tag }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <h2 class="h5 fw-bold text-dark">{{ $course->title }}</h2>
                        @if ($course->description)
                            <p class="text-secondary small mb-2">{{ \Illuminate\Support\Str::limit(strip_tags($course->description), 180) }}</p>
                        @endif

                        @if ($course->instructor_name)
                            <div class="summary-instructor-row">
                                <i class="fa-solid fa-chalkboard-user text-success"></i>
                                <div>
                                    <strong class="d-block small">{{ $course->instructor_name }}</strong>
                                    @if ($course->instructor_role)
                                        <span class="text-secondary" style="font-size: 0.75rem;">{{ $course->instructor_role }}</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="summary-pricing-box mt-3" data-unit-price="{{ $numericPrice ?? '' }}">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary small">{{ __('Học phí') }}</span>
                                <strong class="gc-price-accent">{{ $course->price ?: __('Liên hệ') }}</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span class="text-secondary small" id="summary-count-label">{{ $initialType === 'individual' ? __('Số lượng đăng ký') : __('Số lượng dự kiến') }}</span>
                                <strong class="small text-dark" id="summary-attendee-badge">{{ $initialCount }} {{ __('người') }}</strong>
                            </div>
                            @if ($numericPrice !== null)
                                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2" id="summary-estimated-row">
                                    <span class="small fw-semibold">{{ __('Tạm tính') }}</span>
                                    <strong class="gc-price-accent fs-6" id="summary-estimated-total">{{ number_format($numericPrice * $initialCount, 0, ',', '.') }}đ</strong>
                                </div>
                            @endif
                        </div>

                        <div class="registration-guide">
                            <div class="registration-guide-item">
                                <span class="registration-guide-number">1</span>
                                <div>
                                    <strong>{{ __('Gửi thông tin đại diện') }}</strong>
                                    <span class="registration-guide-text">{{ __('Điền thông tin đơn vị, số lượng dự kiến và 1 người liên hệ.') }}</span>
                                </div>
                            </div>
                            <div class="registration-guide-item">
                                <span class="registration-guide-number">2</span>
                                <div>
                                    <strong>{{ __('Nhận báo giá & Chốt danh sách') }}</strong>
                                    <span class="registration-guide-text">{{ __('GREECO gửi báo giá chi tiết và chốt thành phần tham dự.') }}</span>
                                </div>
                            </div>
                            <div class="registration-guide-item">
                                <span class="registration-guide-number">3</span>
                                <div>
                                    <strong>{{ __('Khai giảng & Đào tạo') }}</strong>
                                    <span class="registration-guide-text">{{ __('Nhận lịch học, tài liệu và hướng dẫn tham gia lớp học.') }}</span>
                                </div>
                            </div>
                        </div>

                        @if ($supportPhone || $supportEmail)
                            <div class="summary-support-box mt-3">
                                <div class="small fw-bold mb-1">{{ __('Cần hỗ trợ tư vấn nhanh?') }}</div>
                                @if ($supportPhone)
                                    <a href="tel:{{ preg_replace('/\s+/', '', $supportPhone) }}" class="summary-support-link">
                                        <i class="fa-solid fa-phone-volume"></i> {{ $supportPhone }}
                                    </a>
                                @endif
                                @if ($supportEmail)
                                    <a href="mailto:{{ $supportEmail }}" class="summary-support-link">
                                        <i class="fa-solid fa-envelope"></i> {{ $supportEmail }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        <a href="{{ website_route('slug.show', $course->slug) }}" class="btn btn-outline-success w-100 mt-3">
                            <i class="fa-solid fa-arrow-left me-2"></i>{{ __('Quay lại khóa học') }}
                        </a>
                    </aside>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('course-registration-form');
            const attendeeCount = document.getElementById('attendee_count');
            const minusBtn = document.getElementById('attendee-minus-btn');
            const plusBtn = document.getElementById('attendee-plus-btn');
            const summaryBadge = document.getElementById('summary-attendee-badge');
            const summaryCountLabel = document.getElementById('summary-count-label');
            const summaryEstimatedTotal = document.getElementById('summary-estimated-total');
            const pricingBox = document.querySelector('.summary-pricing-box');
            const unitPrice = pricingBox && pricingBox.dataset.unitPrice ? parseInt(pricingBox.dataset.unitPrice, 10) : null;
            const draftKey = 'greeco_course_reg_v2_' + @json($course->slug);
            const hasOldInput = @json($hasOldInput);

            const uiText = {{ \Illuminate\Support\Js::from([
                'personUnit' => __('người'),
                'repStep' => __('Người đại diện'),
                'indStep' => __('Thông tin học viên'),
                'repHeading' => __('Thông tin người đại diện liên hệ'),
                'indHeading' => __('Thông tin người tham dự'),
                'repSubtitle' => __('Người đại diện làm đầu mối nhận báo giá, hợp đồng và phối hợp chốt danh sách học viên cùng GREECO.'),
                'indSubtitle' => __('GREECO sẽ liên hệ trực tiếp với bạn qua thông tin dưới đây để xác nhận lịch học.'),
                'repNameLabel' => __('Họ và tên người đại diện'),
                'indNameLabel' => __('Họ và tên học viên'),
                'expectedCountLabel' => __('Số lượng dự kiến'),
                'indCountLabel' => __('Số lượng đăng ký'),
            ]) }};

            function clampCount(rawValue) {
                const parsed = parseInt(rawValue, 10);
                if (Number.isNaN(parsed) || parsed < 1) return 1;
                if (parsed > 200) return 200;
                return parsed;
            }

            const registrationTypeInputs = document.querySelectorAll('input[name="registration_type"]');
            const companyInfoSection = document.getElementById('company-info-section');
            const invoiceRequiredMark = document.getElementById('invoice-email-required-mark');
            const invoiceIndividualHint = document.getElementById('invoice-individual-hint');
            const companyRequiredFields = document.querySelectorAll('[data-company-required]');

            function isCompanyMode() {
                const selected = document.querySelector('input[name="registration_type"]:checked');
                return !selected || selected.value === 'company';
            }

            function effectiveCount() {
                return isCompanyMode() ? clampCount(attendeeCount ? attendeeCount.value : 1) : 1;
            }

            function syncSummaryAndControls() {
                const count = effectiveCount();
                if (minusBtn) minusBtn.disabled = count <= 1;
                if (plusBtn) plusBtn.disabled = count >= 200;

                document.querySelectorAll('[data-attendee-preset]').forEach(function (chip) {
                    chip.classList.toggle('is-active', parseInt(chip.dataset.attendeePreset, 10) === count);
                });

                if (summaryCountLabel) {
                    summaryCountLabel.textContent = isCompanyMode() ? uiText.expectedCountLabel : uiText.indCountLabel;
                }
                if (summaryBadge) {
                    summaryBadge.textContent = count + ' ' + uiText.personUnit;
                }
                if (summaryEstimatedTotal && unitPrice) {
                    summaryEstimatedTotal.textContent = (unitPrice * count).toLocaleString('vi-VN') + 'đ';
                }
            }

            function syncRegistrationType() {
                const isCompany = isCompanyMode();

                companyInfoSection?.classList.toggle('d-none', !isCompany);
                invoiceRequiredMark?.classList.toggle('d-none', !isCompany);
                invoiceIndividualHint?.classList.toggle('d-none', isCompany);

                companyRequiredFields.forEach(function (field) {
                    field.required = isCompany;
                });

                const step2Label = document.getElementById('progress-step-2-label');
                const heading = document.getElementById('contact-section-heading');
                const subtitle = document.getElementById('contact-section-subtitle');
                const nameLabel = document.getElementById('contact-name-label');

                if (step2Label) step2Label.textContent = isCompany ? uiText.repStep : uiText.indStep;
                if (heading) heading.textContent = isCompany ? uiText.repHeading : uiText.indHeading;
                if (subtitle) subtitle.textContent = isCompany ? uiText.repSubtitle : uiText.indSubtitle;
                if (nameLabel) nameLabel.textContent = isCompany ? uiText.repNameLabel : uiText.indNameLabel;

                syncSummaryAndControls();
                updateProgressSteps();
            }

            function updateProgressSteps() {
                const isCompany = isCompanyMode();
                const step1Ready = !isCompany || (
                    document.getElementById('company_name')?.value.trim() !== '' &&
                    document.getElementById('tax_code')?.value.trim() !== '' &&
                    document.getElementById('company_address')?.value.trim() !== ''
                );
                const step2Ready = (
                    document.getElementById('contact_name')?.value.trim() !== '' &&
                    document.getElementById('contact_email')?.value.trim() !== '' &&
                    document.getElementById('contact_phone')?.value.trim() !== ''
                );
                const consentChecked = document.getElementById('consent')?.checked;
                const invoiceOk = !isCompany || document.getElementById('invoice_email')?.value.trim() !== '';
                const step3Ready = Boolean(step1Ready && step2Ready && invoiceOk && consentChecked);

                const s1 = document.querySelector('[data-progress-step="1"]');
                const s2 = document.querySelector('[data-progress-step="2"]');
                const s3 = document.querySelector('[data-progress-step="3"]');

                s1?.classList.toggle('is-complete', step1Ready);
                s2?.classList.toggle('is-active', step1Ready);
                s2?.classList.toggle('is-complete', step1Ready && step2Ready);
                s3?.classList.toggle('is-active', step1Ready && step2Ready);
                s3?.classList.toggle('is-complete', step3Ready);
            }

            function saveDraft() {
                try {
                    const selected = document.querySelector('input[name="registration_type"]:checked');
                    const payload = {
                        registration_type: selected ? selected.value : 'company',
                        company_name: document.getElementById('company_name')?.value || '',
                        tax_code: document.getElementById('tax_code')?.value || '',
                        company_address: document.getElementById('company_address')?.value || '',
                        attendee_count: attendeeCount?.value || '1',
                        contact_name: document.getElementById('contact_name')?.value || '',
                        contact_job_title: document.getElementById('contact_job_title')?.value || '',
                        contact_email: document.getElementById('contact_email')?.value || '',
                        contact_phone: document.getElementById('contact_phone')?.value || '',
                        invoice_email: document.getElementById('invoice_email')?.value || '',
                        consultation_question: document.getElementById('consultation_question')?.value || '',
                    };
                    sessionStorage.setItem(draftKey, JSON.stringify(payload));
                } catch (e) {}
            }

            function tryRestoreDraft() {
                if (hasOldInput) return false;
                try {
                    const raw = sessionStorage.getItem(draftKey);
                    if (!raw) return false;
                    const draft = JSON.parse(raw);
                    if (!draft || typeof draft !== 'object') return false;

                    const hasMeaningfulContent = Boolean(
                        draft.company_name ||
                        draft.tax_code ||
                        draft.contact_name ||
                        draft.contact_email ||
                        draft.contact_phone ||
                        draft.invoice_email ||
                        draft.consultation_question
                    );
                    if (!hasMeaningfulContent) return false;

                    if (draft.registration_type === 'individual' || draft.registration_type === 'company') {
                        const radio = document.querySelector(`input[name="registration_type"][value="${draft.registration_type}"]`);
                        if (radio) radio.checked = true;
                    }

                    [
                        'company_name',
                        'tax_code',
                        'company_address',
                        'contact_name',
                        'contact_job_title',
                        'contact_email',
                        'contact_phone',
                        'invoice_email',
                        'consultation_question',
                    ].forEach(function (id) {
                        const el = document.getElementById(id);
                        if (el && typeof draft[id] === 'string') el.value = draft[id];
                    });

                    if (attendeeCount && draft.attendee_count) {
                        attendeeCount.value = clampCount(draft.attendee_count);
                    }

                    syncRegistrationType();
                    document.getElementById('registration-draft-banner')?.classList.remove('d-none');
                    return true;
                } catch (e) {
                    return false;
                }
            }

            registrationTypeInputs.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    syncRegistrationType();
                    saveDraft();
                });
            });

            if (!tryRestoreDraft()) {
                syncRegistrationType();
            }

            document.getElementById('clear-registration-draft')?.addEventListener('click', function () {
                try {
                    sessionStorage.removeItem(draftKey);
                } catch (e) {}
                form.reset();
                if (attendeeCount) attendeeCount.value = 1;
                syncRegistrationType();
                document.getElementById('registration-draft-banner')?.classList.add('d-none');
            });

            function setCompanyAttendeeCount(nextVal) {
                if (!attendeeCount) return;
                attendeeCount.value = clampCount(nextVal);
                syncSummaryAndControls();
                saveDraft();
            }

            minusBtn?.addEventListener('click', function () {
                setCompanyAttendeeCount(clampCount(attendeeCount.value) - 1);
            });

            plusBtn?.addEventListener('click', function () {
                setCompanyAttendeeCount(clampCount(attendeeCount.value) + 1);
            });

            document.querySelectorAll('[data-attendee-preset]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    setCompanyAttendeeCount(parseInt(this.dataset.attendeePreset, 10));
                });
            });

            attendeeCount?.addEventListener('input', function () {
                if (this.value.trim() === '') return;
                syncSummaryAndControls();
                saveDraft();
            });

            attendeeCount?.addEventListener('change', function () {
                setCompanyAttendeeCount(this.value);
            });

            // Copy representative email to invoice email
            document.getElementById('copy-primary-email-btn')?.addEventListener('click', function () {
                const contactEmailEl = document.getElementById('contact_email');
                const invoiceInput = document.getElementById('invoice_email');
                const val = (contactEmailEl?.value || '').trim();
                if (invoiceInput && val !== '') {
                    invoiceInput.value = val;
                    invoiceInput.classList.remove('is-invalid');
                    updateProgressSteps();
                    saveDraft();
                } else {
                    contactEmailEl?.focus();
                }
            });

            // Quick consultation question chips
            document.querySelectorAll('[data-question-chip]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const textarea = document.getElementById('consultation_question');
                    if (!textarea) return;
                    const text = this.dataset.questionChip;
                    if (!textarea.value.includes(text)) {
                        textarea.value = textarea.value.trim()
                            ? textarea.value.trim() + '\n- ' + text
                            : '- ' + text;
                        textarea.focus();
                        saveDraft();
                    }
                });
            });

            // Quick switch course dropdown
            document.getElementById('quick-switch-course')?.addEventListener('change', function () {
                if (this.value) {
                    window.location.href = this.value;
                }
            });

            form.addEventListener('input', function () {
                updateProgressSteps();
                saveDraft();
            });
            form.addEventListener('change', function () {
                updateProgressSteps();
                saveDraft();
            });

            form.addEventListener('submit', function () {
                try {
                    sessionStorage.removeItem(draftKey);
                } catch (e) {}

                const submitBtn = document.getElementById('registration-submit-btn');
                if (submitBtn && form.checkValidity()) {
                    submitBtn.disabled = true;
                    submitBtn.querySelector('.submit-default-label')?.classList.add('d-none');
                    submitBtn.querySelector('.submit-loading-label')?.classList.remove('d-none');
                }
            });

            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    </script>
@endpush
