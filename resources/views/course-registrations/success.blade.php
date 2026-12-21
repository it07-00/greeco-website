@php
    $seoTitle = __('Đăng ký thành công - GREECO');
    $seoDescription = __('GREECO đã nhận được thông tin đăng ký khóa học.');
    $canonical = website_route('course-registration.success', $registration);
    $indexable = false;
    $isCompany = $registration->registration_type !== 'individual';
    $hasFinalizedAttendees = $registration->relationLoaded('attendees') && $registration->attendees->isNotEmpty();
@endphp

@extends('layouts.app')

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/course-registrations.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    <section class="registration-success-page">
        <div class="container">
            <div class="registration-success-card">
                <span class="success-icon">
                    <i class="fa-solid fa-check"></i>
                </span>
                <h1 class="h2 fw-bold text-dark mt-3">{{ __('Đăng ký thành công') }}</h1>
                <p class="text-secondary mb-3">
                    {{ __('GREECO đã nhận được đăng ký của') }} <strong>{{ $registration->company_name ?: $registration->contact_name }}</strong>
                    {{ __('cho khóa học') }} <strong>{{ $registration->course->title }}</strong>.
                </p>

                <p class="small text-secondary mb-2">{{ __('Mã đăng ký của bạn') }}</p>
                <div class="registration-code-wrap mb-4">
                    <div class="registration-code" id="registration-code-text">{{ $registration->code }}</div>
                    <button type="button" class="registration-copy-code-btn d-print-none" id="copy-reg-code-btn" data-code="{{ $registration->code }}">
                        <i class="fa-regular fa-copy me-1"></i>
                        <span>{{ __('Sao chép mã') }}</span>
                    </button>
                </div>

                <div class="registration-receipt-box text-start mb-4">
                    <div class="receipt-box-title">{{ __('Tóm tắt thông tin đăng ký') }}</div>
                    <div class="receipt-grid">
                        <div>
                            <span class="receipt-label">{{ __('Khóa học') }}</span>
                            <strong class="receipt-value">{{ $registration->course->title }}</strong>
                        </div>
                        <div>
                            <span class="receipt-label">{{ __('Hình thức đăng ký') }}</span>
                            <strong class="receipt-value">{{ $isCompany ? __('Doanh nghiệp') : __('Cá nhân') }}</strong>
                        </div>
                        @if ($registration->company_name)
                            <div>
                                <span class="receipt-label">{{ __('Đơn vị / Doanh nghiệp') }}</span>
                                <strong class="receipt-value">{{ $registration->company_name }}{{ $registration->tax_code ? ' (MST: ' . $registration->tax_code . ')' : '' }}</strong>
                            </div>
                        @endif
                        <div>
                            <span class="receipt-label">{{ $isCompany ? __('Người đại diện liên hệ') : __('Người tham dự') }}</span>
                            <strong class="receipt-value">
                                {{ $registration->contact_name }}{{ $registration->contact_job_title ? ' (' . $registration->contact_job_title . ')' : '' }}
                            </strong>
                        </div>
                        <div>
                            <span class="receipt-label">{{ __('Liên hệ') }}</span>
                            <strong class="receipt-value">{{ $registration->contact_phone }} · {{ $registration->contact_email }}</strong>
                        </div>
                        <div>
                            <span class="receipt-label">{{ $isCompany && ! $hasFinalizedAttendees ? __('Số lượng học viên dự kiến') : __('Số người tham dự') }}</span>
                            <strong class="receipt-value">{{ $registration->attendee_count }} {{ __('người') }}</strong>
                        </div>
                    </div>

                    @if ($isCompany && ! $hasFinalizedAttendees)
                        <div class="company-roster-note mt-3">
                            <i class="fa-solid fa-circle-info text-success mt-1"></i>
                            <span>{{ __('GREECO sẽ liên hệ với người đại diện để gửi báo giá chi tiết và thống nhất danh sách học viên tham dự chính thức.') }}</span>
                        </div>
                    @elseif ($hasFinalizedAttendees && $isCompany)
                        <div class="receipt-attendees mt-3 pt-3 border-top">
                            <div class="receipt-label mb-2">{{ __('Danh sách học viên chính thức') }}</div>
                            <ol class="mb-0 ps-3 small">
                                @foreach ($registration->attendees as $attendee)
                                    <li class="mb-1">
                                        <strong>{{ $attendee->full_name }}</strong>
                                        @if ($attendee->job_title)
                                            <span>({{ $attendee->job_title }})</span>
                                        @endif
                                        <span class="text-secondary">· {{ $attendee->email }} · {{ $attendee->phone }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                </div>

                <p class="text-secondary small">
                    {{ __('Ban tổ chức sẽ liên hệ qua số điện thoại') }}
                    <strong>{{ $registration->contact_phone }}</strong>
                    {{ __('hoặc email') }} <strong>{{ $registration->contact_email }}</strong> {{ __('để xác nhận.') }}
                </p>

                <div class="d-flex flex-column flex-sm-row flex-wrap gap-2 justify-content-center mt-4 d-print-none">
                    <button type="button" class="btn btn-outline-dark px-3" onclick="window.print()">
                        <i class="fa-solid fa-print me-1"></i>{{ __('In / Lưu phiếu xác nhận') }}
                    </button>
                    <a href="{{ website_route('slug.show', $registration->course->slug) }}" class="btn btn-success px-4">
                        {{ __('Xem lại khóa học') }}
                    </a>
                    <a href="{{ website_route('services.dao-tao') }}" class="btn btn-outline-success px-4">
                        {{ __('Xem các khóa học khác') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const copyBtn = document.getElementById('copy-reg-code-btn');
            if (!copyBtn) return;
            const labelSpan = copyBtn.querySelector('span');
            const originalText = labelSpan ? labelSpan.textContent : '';

            copyBtn.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(this.dataset.code || '');
                    if (labelSpan) labelSpan.textContent = @json(__('Đã sao chép!'));
                    setTimeout(function () {
                        if (labelSpan) labelSpan.textContent = originalText;
                    }, 2200);
                } catch (e) {}
            });
        });
    </script>
@endpush
