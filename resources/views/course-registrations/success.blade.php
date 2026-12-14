@php
    $seoTitle = __('Đăng ký thành công - GREECO');
    $seoDescription = __('GREECO đã nhận được thông tin đăng ký khóa học.');
    $canonical = website_route('course-registration.success', $registration);
    $indexable = false;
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
                <h1 class="h2 fw-bold text-dark mt-4">{{ __('Đăng ký thành công') }}</h1>
                <p class="text-secondary">
                    {{ __('GREECO đã nhận được đăng ký của') }} <strong>{{ $registration->company_name ?: $registration->contact_name }}</strong>
                    {{ __('cho khóa học') }} <strong>{{ $registration->course->title }}</strong>.
                </p>

                <p class="small text-secondary mb-2">{{ __('Mã đăng ký của bạn') }}</p>
                <div class="registration-code mb-4">{{ $registration->code }}</div>

                <p class="text-secondary">
                    {{ __('Ban tổ chức sẽ liên hệ qua số điện thoại') }}
                    <strong>{{ $registration->contact_phone }}</strong>
                    {{ __('hoặc email') }} <strong>{{ $registration->contact_email }}</strong> {{ __('để xác nhận.') }}
                </p>

                <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center mt-4">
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
