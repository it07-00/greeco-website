@php
    $seoTitle = __('Đăng ký khóa học') . ' ' . $course->title . ' ' . __('- Viện nghiên cứu và phát triển kinh tế xanh - Greeco');
    $seoDescription = __('Đăng ký tham gia khóa học') . ' ' . $course->title . ' ' . __('tại Viện nghiên cứu và phát triển kinh tế xanh - Greeco.');
    $canonical = website_route('course-registration.create', $course);
    $indexable = false;
    $oldAttendees = old('attendees', []);
    $initialAttendees = is_array($oldAttendees)
        ? array_values(array_map(fn ($attendee) => is_array($attendee) ? array_map('form_text', $attendee) : [], $oldAttendees))
        : [];
    $initialCount = max(1, min(20, (int) form_text(old('attendee_count', count($initialAttendees)))));
    $initialType = old('registration_type', 'company') === 'individual' ? 'individual' : 'company';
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
                        <a href="{{ website_route('slug.show', $course->slug) }}" class="registration-back-link">
                            <i class="fa-solid fa-arrow-left mt-1"></i>
                            {{ __('Quay lại thông tin khóa học') }}
                        </a>
                        <div class="registration-eyebrow">{{ __('Thông tin đăng ký') }}</div>
                        <h1 class="registration-card-title">{{ __('Đăng ký') }} {{ $course->title }}</h1>
                        <p class="registration-card-intro mb-0">
                            {{ __('Hoàn tất thông tin doanh nghiệp và người tham dự. GREECO sẽ liên hệ để xác nhận lịch học, địa điểm và học phí. Các trường có dấu') }} <span class="required-mark">*</span> {{ __('là bắt buộc.') }}
                        </p>

                        @if ($errors->any())
                            <div class="alert alert-danger mt-4" role="alert">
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
                                            <span class="registration-type-desc">{{ __('Đăng ký theo tổ chức, xuất hóa đơn VAT') }}</span>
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
                                            <span class="registration-type-desc">{{ __('Đăng ký tự do, không cần thông tin công ty') }}</span>
                                        </span>
                                    </span>
                                </label>
                            </div>

                            <div id="company-info-section" class="{{ $initialType === 'individual' ? 'd-none' : '' }}">
                                <h2 class="registration-section-title">{{ __('Thông tin doanh nghiệp') }}</h2>

                                <div class="mb-3">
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

                                <div class="mb-3">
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

                            <div class="row g-3 mb-2">
                                <div class="col-md-6">
                                    <label for="attendee_count" class="form-label fw-semibold">
                                        {{ __('Số người tham dự') }} <span class="required-mark">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        class="form-control @error('attendee_count') is-invalid @enderror"
                                        id="attendee_count"
                                        name="attendee_count"
                                        value="{{ $initialCount }}"
                                        placeholder="{{ __('VD: 1 - 20') }}"
                                        min="1"
                                        max="20"
                                        step="1"
                                        inputmode="numeric"
                                        required
                                    >
                                    @error('attendee_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <h2 class="registration-section-title">{{ __('Thông tin người tham dự') }}</h2>
                            <p class="text-secondary small">
                                {{ __('Người đầu tiên sẽ được sử dụng làm người liên hệ chính cho đăng ký này.') }}
                            </p>

                            <div id="attendees-container"></div>

                            <h2 class="registration-section-title">{{ __('Hóa đơn và nội dung cần tư vấn') }}</h2>

                            <div class="mb-3" id="invoice-email-group">
                                <label for="invoice_email" class="form-label fw-semibold">
                                    {{ __('Email nhận hóa đơn') }} <span class="required-mark {{ $initialType === 'individual' ? 'd-none' : '' }}" id="invoice-email-required-mark">*</span>
                                </label>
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
                                @error('invoice_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="consultation_question" class="form-label fw-semibold">
                                    {{ __('Câu hỏi cần giảng viên tư vấn và giải đáp') }}
                                </label>
                                <textarea
                                    class="form-control @error('consultation_question') is-invalid @enderror"
                                    id="consultation_question"
                                    name="consultation_question"
                                    rows="4"
                                    placeholder="{{ __('VD: Doanh nghiệp muốn tư vấn lộ trình kiểm kê khí nhà kính theo ISO 14064-1...') }}"
                                    maxlength="5000"
                                >{{ form_text(old('consultation_question')) }}</textarea>
                                @error('consultation_question')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-check my-4">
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
                                    {{ __('Tôi đồng ý cung cấp thông tin để GREECO liên hệ và xử lý đăng ký khóa học.') }}
                                </label>
                                @error('consent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <button type="submit" class="btn btn-success registration-submit w-100">
                                <i class="fa-solid fa-paper-plane me-2"></i>{{ __('Gửi đăng ký khóa học') }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="course-summary-card" data-pin-panel>
                        <img
                            src="{{ $course->image ? asset('storage/' . $course->image) : asset('assets/images/services/iso-9001-course.png') }}"
                            alt="{{ $course->title }}"
                            class="course-summary-image rounded-3 mb-3"
                            data-scale-reveal
                        >
                        <h2 class="h5 fw-bold text-dark">{{ $course->title }}</h2>
                        @if ($course->description)
                            <p class="text-secondary small">{{ \Illuminate\Support\Str::limit(strip_tags($course->description), 180) }}</p>
                        @endif
                        <div class="d-flex justify-content-between border-top pt-3 mt-3">
                            <span class="text-secondary">{{ __('Học phí') }}</span>
                            <strong class="text-success">{{ $course->price ?: __('Liên hệ') }}</strong>
                        </div>

                        <div class="registration-guide">
                            <div class="registration-guide-item">
                                <span class="registration-guide-number">1</span>
                                <div>
                                    <strong>{{ __('Gửi thông tin') }}</strong>
                                    <span class="registration-guide-text">{{ __('Điền doanh nghiệp và danh sách người tham dự.') }}</span>
                                </div>
                            </div>
                            <div class="registration-guide-item">
                                <span class="registration-guide-number">2</span>
                                <div>
                                    <strong>{{ __('GREECO xác nhận') }}</strong>
                                    <span class="registration-guide-text">{{ __('Nhân viên phụ trách liên hệ qua email hoặc điện thoại.') }}</span>
                                </div>
                            </div>
                            <div class="registration-guide-item">
                                <span class="registration-guide-number">3</span>
                                <div>
                                    <strong>{{ __('Nhận thông tin lớp') }}</strong>
                                    <span class="registration-guide-text">{{ __('Lịch học, địa điểm và hướng dẫn được gửi sau xác nhận.') }}</span>
                                </div>
                            </div>
                        </div>

                        <a href="{{ website_route('slug.show', $course->slug) }}" class="btn btn-outline-success w-100 mt-4">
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
            const attendeeCount = document.getElementById('attendee_count');
            const attendeesContainer = document.getElementById('attendees-container');
            const initialAttendees = @json($initialAttendees);
            const attendeeLabels = {{ \Illuminate\Support\Js::from([
                'attendee' => __('Người tham dự'),
                'primary' => __('Liên hệ chính'),
                'name' => __('Họ và tên'),
                'job' => __('Chức vụ'),
                'phone' => __('Số điện thoại'),
                'namePlaceholder' => __('VD: Nguyễn Văn A'),
                'jobPlaceholder' => __('VD: Trưởng phòng HSE / ESG'),
                'emailPlaceholder' => __('VD: nguyenvana@congty.vn'),
                'phonePlaceholder' => __('VD: 0909 123 456'),
            ]) }};

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function currentAttendees() {
                return Array.from(attendeesContainer.querySelectorAll('.attendee-card')).map(function (card) {
                    return {
                        full_name: card.querySelector('[data-field="full_name"]').value,
                        job_title: card.querySelector('[data-field="job_title"]').value,
                        email: card.querySelector('[data-field="email"]').value,
                        phone: card.querySelector('[data-field="phone"]').value,
                    };
                });
            }

            function renderAttendees(count, values) {
                attendeesContainer.innerHTML = '';

                for (let index = 0; index < count; index++) {
                    const attendee = values[index] || {};
                    const card = document.createElement('div');
                    card.className = 'attendee-card';
                    card.innerHTML = `
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="attendee-number">${index + 1}</span>
                            <strong class="text-dark">${escapeHtml(attendeeLabels.attendee)} ${index + 1}${index === 0 ? ' · ' + escapeHtml(attendeeLabels.primary) : ''}</strong>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">${escapeHtml(attendeeLabels.name)} <span class="required-mark">*</span></label>
                                <input type="text" class="form-control" name="attendees[${index}][full_name]"
                                    data-field="full_name" value="${escapeHtml(attendee.full_name)}" placeholder="${escapeHtml(attendeeLabels.namePlaceholder)}" maxlength="191" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">${escapeHtml(attendeeLabels.job)}</label>
                                <input type="text" class="form-control" name="attendees[${index}][job_title]"
                                    data-field="job_title" value="${escapeHtml(attendee.job_title)}" placeholder="${escapeHtml(attendeeLabels.jobPlaceholder)}" maxlength="191">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email <span class="required-mark">*</span></label>
                                <input type="email" class="form-control" name="attendees[${index}][email]"
                                    data-field="email" value="${escapeHtml(attendee.email)}" placeholder="${escapeHtml(attendeeLabels.emailPlaceholder)}" maxlength="191" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">${escapeHtml(attendeeLabels.phone)} <span class="required-mark">*</span></label>
                                <input type="tel" class="form-control" name="attendees[${index}][phone]"
                                    data-field="phone" value="${escapeHtml(attendee.phone)}" placeholder="${escapeHtml(attendeeLabels.phonePlaceholder)}" maxlength="50" required>
                            </div>
                        </div>
                    `;
                    attendeesContainer.appendChild(card);
                }
            }

            function clampAttendeeCount(rawValue) {
                const parsed = parseInt(rawValue, 10);
                if (Number.isNaN(parsed) || parsed < 1) {
                    return 1;
                }
                if (parsed > 20) {
                    return 20;
                }
                return parsed;
            }

            const registrationTypeInputs = document.querySelectorAll('input[name="registration_type"]');
            const companyInfoSection = document.getElementById('company-info-section');
            const invoiceRequiredMark = document.getElementById('invoice-email-required-mark');
            const companyRequiredFields = document.querySelectorAll('[data-company-required]');

            function syncRegistrationType() {
                const selected = document.querySelector('input[name="registration_type"]:checked');
                const isCompany = !selected || selected.value === 'company';

                if (companyInfoSection) {
                    companyInfoSection.classList.toggle('d-none', !isCompany);
                }
                if (invoiceRequiredMark) {
                    invoiceRequiredMark.classList.toggle('d-none', !isCompany);
                }
                companyRequiredFields.forEach(function (field) {
                    field.required = isCompany;
                });
            }

            registrationTypeInputs.forEach(function (radio) {
                radio.addEventListener('change', syncRegistrationType);
            });
            syncRegistrationType();

            renderAttendees(clampAttendeeCount(attendeeCount.value), initialAttendees);

            attendeeCount.addEventListener('input', function () {
                const trimmed = this.value.trim();
                if (trimmed === '') {
                    return;
                }
                const parsed = parseInt(trimmed, 10);
                if (!Number.isNaN(parsed) && parsed >= 1 && parsed <= 20) {
                    renderAttendees(parsed, currentAttendees());
                }
            });

            attendeeCount.addEventListener('change', function () {
                const clamped = clampAttendeeCount(this.value);
                this.value = clamped;
                renderAttendees(clamped, currentAttendees());
            });
        });
    </script>
@endpush
