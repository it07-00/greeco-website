@extends('layouts.app')

@section('seo')
    <x-seo
        :title="$job->displayTitle() . ' - ' . __('Tuyển dụng') . ' | GREECO'"
        :description="\Illuminate\Support\Str::limit(strip_tags((string) $job->description), 160)"
        :canonical="website_route('recruitment.show', ['jobPosting' => $job->slug])"
    />
@endsection

@push('styles')
    <link href="{{ versioned_asset('assets/css/pages/recruitment.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('content')
    @php
        $contactEmail = setting('email', 'info@greeco.vn');
        $contactPhone = setting('phone', '09369 96390');
        $contactAddress = setting('address', __('150 Đường 38-CL, Phường Cát Lái, TP. HCM'));
    @endphp

    <div class="greeco-job-detail-page">
        <div class="container">
            {{-- Breadcrumb --}}
            <nav class="greeco-page-breadcrumb greeco-job-detail-breadcrumb" aria-label="{{ __('Đường dẫn') }}">
                <a href="{{ website_route('home') }}" class="greeco-crumb-home" aria-label="{{ __('Trang chủ') }}">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                </a>
                <span class="greeco-crumb-sep" aria-hidden="true">/</span>
                <a href="{{ website_route('recruitment.index') }}" class="greeco-crumb-link">{{ __('Tuyển dụng') }}</a>
                <span class="greeco-crumb-sep" aria-hidden="true">/</span>
                <span class="greeco-crumb-current">{{ $job->displayTitle() }}</span>
            </nav>

            {{-- 1. Top Job Summary Split Card --}}
            <section class="greeco-job-summary-card">
                <div class="greeco-job-summary-main">
                    <div class="greeco-job-summary-head">
                        <h1 class="greeco-job-detail-title">{{ $job->displayTitle() }}</h1>
                        @if ($job->isOpen())
                            <span class="greeco-job-status-pill greeco-job-status-pill--open">{{ __('Đang tuyển') }}</span>
                        @else
                            <span class="greeco-job-status-pill greeco-job-status-pill--closed">{{ __('Hết hạn') }}</span>
                        @endif
                    </div>

                    <div class="greeco-job-meta-grid">
                        <div class="greeco-job-meta-item">
                            <span class="greeco-job-meta-icon" aria-hidden="true"><i class="fa-solid fa-money-bill-wave"></i></span>
                            <div>
                                <div class="greeco-job-meta-label">{{ __('Mức lương') }}:</div>
                                <div class="greeco-job-meta-val">{{ $job->salary ?: '-----' }}</div>
                            </div>
                        </div>
                        <div class="greeco-job-meta-item">
                            <span class="greeco-job-meta-icon" aria-hidden="true"><i class="fa-solid fa-clock"></i></span>
                            <div>
                                <div class="greeco-job-meta-label">{{ __('Thời gian') }}:</div>
                                <div class="greeco-job-meta-val">{{ $job->work_type ?: __('Toàn thời gian cố định') }}</div>
                            </div>
                        </div>
                        <div class="greeco-job-meta-item">
                            <span class="greeco-job-meta-icon" aria-hidden="true"><i class="fa-solid fa-briefcase"></i></span>
                            <div>
                                <div class="greeco-job-meta-label">{{ __('Kinh nghiệm') }}:</div>
                                <div class="greeco-job-meta-val">{{ $job->experience ?: '-----' }}</div>
                            </div>
                        </div>
                        <div class="greeco-job-meta-item">
                            <span class="greeco-job-meta-icon" aria-hidden="true"><i class="fa-solid fa-venus-mars"></i></span>
                            <div>
                                <div class="greeco-job-meta-label">{{ __('Giới tính') }}:</div>
                                <div class="greeco-job-meta-val">{{ $job->gender ?: __('Nam/Nữ') }}</div>
                            </div>
                        </div>
                        <div class="greeco-job-meta-item">
                            <span class="greeco-job-meta-icon" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></span>
                            <div>
                                <div class="greeco-job-meta-label">{{ __('Trình độ') }}:</div>
                                <div class="greeco-job-meta-val">{{ $job->education ?: '-----' }}</div>
                            </div>
                        </div>
                        <div class="greeco-job-meta-item">
                            <span class="greeco-job-meta-icon" aria-hidden="true"><i class="fa-solid fa-building"></i></span>
                            <div>
                                <div class="greeco-job-meta-label">{{ __('Phòng ban') }}:</div>
                                <div class="greeco-job-meta-val">{{ $job->department ?: '-----' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <aside class="greeco-job-summary-side">
                    <div class="greeco-job-side-block">
                        <div class="greeco-job-side-heading">{{ __('Nộp hồ sơ trực tiếp') }}</div>
                        <p class="greeco-job-side-text">{{ $contactAddress }}</p>
                    </div>
                    <div class="greeco-job-side-block">
                        <div class="greeco-job-side-heading">{{ __('Nộp hồ sơ qua email') }}</div>
                        <a href="mailto:{{ $contactEmail }}" class="greeco-job-side-link">{{ $contactEmail }}</a>
                    </div>
                    <hr class="greeco-job-side-divider">
                    @if ($job->application_form_url)
                        <a href="{{ $job->application_form_url }}" target="_blank" rel="noopener noreferrer" class="greeco-job-side-cta">
                            <i class="fa-solid fa-cloud-arrow-down" aria-hidden="true"></i>
                            <span>{{ __('Download mẫu đơn ứng tuyển') }}</span>
                        </a>
                    @else
                        <a href="#apply-form" class="greeco-job-side-cta">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <span>{{ __('Nộp đơn ứng tuyển ngay') }}</span>
                        </a>
                    @endif
                </aside>
            </section>

            {{-- 2. Main Content + Right Sidebar --}}
            <div class="row g-4 mt-2">
                <div class="col-lg-8">
                    <div class="greeco-job-details-card">
                        @if (filled($job->description))
                            <div class="greeco-job-detail-row">
                                <div class="greeco-job-detail-row-label">{{ __('Mô tả công việc') }}</div>
                                <div class="greeco-job-detail-row-body">{!! nl2br(e($job->description)) !!}</div>
                            </div>
                        @endif

                        @if (filled($job->requirements))
                            <div class="greeco-job-detail-row">
                                <div class="greeco-job-detail-row-label">{{ __('Yêu cầu công việc') }}</div>
                                <div class="greeco-job-detail-row-body">{!! nl2br(e($job->requirements)) !!}</div>
                            </div>
                        @endif

                        @if (filled($job->benefits))
                            <div class="greeco-job-detail-row">
                                <div class="greeco-job-detail-row-label">{{ __('Quyền lợi') }}</div>
                                <div class="greeco-job-detail-row-body">{!! nl2br(e($job->benefits)) !!}</div>
                            </div>
                        @endif

                        <div class="greeco-job-detail-row">
                            <div class="greeco-job-detail-row-label">{{ __('Hạn nộp hồ sơ') }}</div>
                            <div class="greeco-job-detail-row-body fw-bold">
                                {{ $job->deadline ? $job->deadline->format('d.m.Y') : __('Liên tục cho đến khi đủ ứng viên') }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="greeco-job-sidebar-stack">
                        {{-- Contact Card --}}
                        <div class="greeco-job-sidebar-card">
                            <h3 class="greeco-job-sidebar-title">{{ __('Mọi chi tiết xin liên hệ') }}</h3>
                            <p class="greeco-job-sidebar-intro">
                                {{ __('Ứng viên có nhu cầu tìm hiểu thêm về vị trí tuyển dụng vui lòng liên hệ trực tiếp bộ phận Nhân sự GREECO:') }}
                            </p>
                            <ul class="greeco-job-sidebar-contacts">
                                <li>
                                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                                    <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                                </li>
                                <li>
                                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                    <a href="tel:{{ str_replace(' ', '', $contactPhone) }}">{{ $contactPhone }}</a>
                                </li>
                            </ul>
                        </div>

                        {{-- Other Jobs Card --}}
                        @if ($otherJobs->isNotEmpty())
                            <div class="greeco-job-sidebar-card">
                                <h3 class="greeco-job-sidebar-title">{{ __('Tuyển dụng khác') }}</h3>
                                <ul class="greeco-job-other-list">
                                    @foreach ($otherJobs as $other)
                                        <li>
                                            <a href="{{ website_route('recruitment.show', ['jobPosting' => $other->slug]) }}" class="greeco-job-other-title">
                                                {{ $other->displayTitle() }}
                                            </a>
                                            <div class="greeco-job-other-deadline">
                                                {{ __('Ngày hết hạn') }}: {{ $other->deadline ? $other->deadline->format('d.m.Y') : __('Liên tục') }}
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- 3. Inline Application Form Card --}}
            <section class="greeco-job-apply-card mt-4" id="apply-form">
                <h2 class="greeco-job-apply-title">{{ __('Nộp đơn ứng tuyển') }}</h2>

                @if (session('recruitment_success'))
                    <div class="greeco-apply-alert greeco-apply-alert--success" role="status">
                        <i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>
                        <span>{{ session('recruitment_success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="greeco-apply-alert greeco-apply-alert--error" role="alert">
                        <div class="fw-bold mb-1">
                            <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>
                            {{ __('Vui lòng kiểm tra lại thông tin hồ sơ:') }}
                        </div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    action="{{ website_route('recruitment.apply', ['jobPosting' => $job->slug]) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="greeco-apply-form"
                >
                    @csrf
                    <div class="row g-3 g-lg-4">
                        <div class="col-md-4">
                            <label for="apply_full_name" class="greeco-apply-label">
                                {{ __('Họ tên đầy đủ') }} <span class="greeco-req">*</span>
                            </label>
                            <input
                                type="text"
                                id="apply_full_name"
                                name="full_name"
                                class="greeco-apply-input @error('full_name') is-invalid @enderror"
                                value="{{ old('full_name') }}"
                                placeholder="{{ __('VD: Nguyễn Văn An') }}"
                                required
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="apply_birth_date" class="greeco-apply-label">
                                {{ __('Ngày tháng năm sinh') }} <span class="greeco-req">*</span>
                            </label>
                            <input
                                type="text"
                                id="apply_birth_date"
                                name="birth_date"
                                class="greeco-apply-input @error('birth_date') is-invalid @enderror"
                                value="{{ old('birth_date') }}"
                                placeholder="{{ __('VD: 15/08/1998') }}"
                                required
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="apply_gender" class="greeco-apply-label">
                                {{ __('Giới tính') }} <span class="greeco-req">*</span>
                            </label>
                            <select
                                id="apply_gender"
                                name="gender"
                                class="greeco-apply-input greeco-apply-select @error('gender') is-invalid @enderror"
                                required
                            >
                                <option value="">{{ __('-- Chọn giới tính --') }}</option>
                                <option value="Nam" @selected(old('gender') === 'Nam')>{{ __('Nam') }}</option>
                                <option value="Nữ" @selected(old('gender') === 'Nữ')>{{ __('Nữ') }}</option>
                                <option value="Khác" @selected(old('gender') === 'Khác')>{{ __('Khác') }}</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="apply_email" class="greeco-apply-label">
                                {{ __('Email') }} <span class="greeco-req">*</span>
                            </label>
                            <input
                                type="email"
                                id="apply_email"
                                name="email"
                                class="greeco-apply-input @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                placeholder="example@email.com"
                                required
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="apply_phone" class="greeco-apply-label">
                                {{ __('Số điện thoại') }} <span class="greeco-req">*</span>
                            </label>
                            <input
                                type="tel"
                                id="apply_phone"
                                name="phone"
                                class="greeco-apply-input @error('phone') is-invalid @enderror"
                                value="{{ old('phone') }}"
                                placeholder="09xx xxx xxx"
                                required
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="apply_address" class="greeco-apply-label">
                                {{ __('Địa chỉ') }} <span class="greeco-req">*</span>
                            </label>
                            <input
                                type="text"
                                id="apply_address"
                                name="address"
                                class="greeco-apply-input @error('address') is-invalid @enderror"
                                value="{{ old('address') }}"
                                placeholder="{{ __('Quận/Huyện, Tỉnh/Thành phố') }}"
                                required
                            >
                        </div>

                        <div class="col-12">
                            <label for="apply_cv" class="greeco-apply-label">
                                {{ __('Đính kèm CV') }} <span class="greeco-req">*</span>
                            </label>
                            <div class="greeco-apply-file-wrap">
                                <input
                                    type="file"
                                    id="apply_cv"
                                    name="cv"
                                    class="greeco-apply-file-input @error('cv') is-invalid @enderror"
                                    accept=".doc,.docx,.pdf,.jpg,.jpeg,.png"
                                    required
                                >
                            </div>
                            <div class="greeco-apply-file-hint">
                                {{ __('(Các định dạng được hỗ trợ là doc, docx, pdf, jpg, png. Kích thước tệp tối đa là 5MB.)') }}
                            </div>
                        </div>

                        <div class="col-12 pt-2">
                            <button type="submit" class="greeco-apply-submit-btn">
                                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                <span>{{ __('Gửi CV') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
