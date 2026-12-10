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
    <style>
        .qa-portal-page {
            background: #f4f8f7;
            color: #000000;
        }

        .qa-card {
            background: #ffffff;
            border: 1px solid #dfe9e6;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(9, 32, 28, 0.06);
            padding: 28px;
        }

        .qa-card,
        .qa-card .form-label,
        .qa-card .form-control,
        .qa-card .form-select,
        .qa-card p {
            color: #000000 !important;
        }

        .qa-card .form-control::placeholder {
            color: #6b7280;
            opacity: 1;
        }

        .qa-card .form-control:focus,
        .qa-card .form-select:focus {
            border-color: #008f79;
            box-shadow: 0 0 0 3px rgba(0, 143, 121, 0.14);
        }

        .qa-kcn-banner {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border-radius: 9999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46 !important;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .qa-section-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 9999px;
            background: #e6f4f1;
            color: #006c5c !important;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 10px;
        }

        .qa-submit-btn {
            background: #1f8a45;
            border-color: #1f8a45;
            color: #ffffff !important;
            font-weight: 700;
            padding: 12px 22px;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .qa-submit-btn:hover {
            background: #176b35;
            border-color: #176b35;
        }

        .qa-success-box {
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 20px;
        }

        .qa-success-code {
            display: inline-block;
            background: #ffffff;
            border: 1px dashed #059669;
            border-radius: 8px;
            padding: 4px 12px;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: #065f46 !important;
        }

        .qa-item-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 14px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .qa-item-header {
            width: 100%;
            background: #ffffff;
            border: none;
            padding: 18px 20px;
            text-align: left;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .qa-item-header:hover {
            background: #f8fafc;
        }

        .qa-item-title {
            font-size: 1.02rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.45;
            margin: 6px 0 0;
        }

        .qa-item-chevron {
            color: #008f79;
            margin-top: 6px;
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }

        .qa-item-header[aria-expanded="true"] .qa-item-chevron {
            transform: rotate(180deg);
        }

        .qa-topic-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 9999px;
            background: #e6f4f1;
            color: #006c5c;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .qa-kcn-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 9999px;
            background: #f1f5f9;
            color: #334155;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .qa-item-body {
            padding: 0 20px 20px;
            border-top: 1px solid #f1f5f9;
        }

        .qa-question-box {
            padding: 14px 0 12px;
            color: #1e293b;
            font-size: 0.94rem;
            line-height: 1.65;
            white-space: pre-line;
        }

        .qa-answer-box {
            background: #f0fdfa;
            border-left: 4px solid #008f79;
            border-radius: 0 12px 12px 0;
            padding: 16px 18px;
        }

        .qa-answer-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #006c5c;
            margin-bottom: 8px;
        }

        .qa-answer-content {
            color: #0f172a;
            font-size: 0.94rem;
            line-height: 1.7;
        }

        .qa-answer-content p:last-child {
            margin-bottom: 0;
        }

        @media (min-width: 992px) {
            .qa-form-sticky {
                position: sticky;
                top: 100px;
            }
        }

        @media (max-width: 767px) {
            .qa-card {
                padding: 18px 14px;
                border-radius: 12px;
            }

            .qa-item-header {
                padding: 14px;
            }

            .qa-item-body {
                padding: 0 14px 16px;
            }
        }
    </style>
@endpush

@section('content')
    <x-schema.breadcrumb :items="$breadcrumbs" />

    <div class="no-bottom no-top qa-portal-page" id="content">
        <div id="top"></div>

        <section id="subheader" class="relative">
            <div class="container relative z-index-1000">
                <div class="row">
                    <div class="col-lg-8">
                        <ul class="crumb">
                            <li><a href="{{ website_route('home') }}">{{ __('Trang chủ') }}</a></li>
                            <li class="active">{{ __('Hỏi đáp Chuyên gia') }}</li>
                        </ul>
                        <h1 class="text-uppercase">{{ __('Cổng Hỏi đáp Doanh nghiệp & KCN') }}</h1>
                        <p class="col-lg-11 lead">
                            {{ __('Gửi câu hỏi trực tiếp tới Hội đồng Chuyên gia Viện GREECO về kiểm kê khí nhà kính, ESG, tín chỉ carbon, EPR và pháp lý môi trường.') }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5">
            <div class="container">
                <div class="row g-4 align-items-start">
                    <!-- Left / Top on mobile: Ask a Question Form -->
                    <div class="col-lg-5" id="qa-form-card">
                        <div class="qa-card qa-form-sticky">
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
                                        placeholder="{{ __('VD: KCN VSIP 1, KCN Amata, KCN Cát Lái...') }}"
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

                    <!-- Right / Below on mobile: Public Answered Q&A List -->
                    <div class="col-lg-7">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <span class="qa-section-badge mb-1">
                                    <i class="fa-solid fa-book-open"></i> {{ __('Thư viện giải đáp') }}
                                </span>
                                <h2 class="h4 fw-bold text-dark mb-0">
                                    {{ __('Câu hỏi đã được Chuyên gia GREECO giải đáp') }}
                                    @if ($totalAnswered > 0)
                                        <span class="text-success">({{ $totalAnswered }})</span>
                                    @endif
                                </h2>
                            </div>
                        </div>

                        <!-- Filter & Search Bar -->
                        <div class="posts-filter-bar mb-4">
                            <div class="posts-category-chips">
                                <a
                                    href="{{ website_route('qa.index', array_filter(['search' => $search ?: null, 'kcn' => $prefilledKcn ?: null])) }}"
                                    class="posts-cat-chip {{ $activeTopic === '' ? 'is-active' : '' }}"
                                >
                                    {{ __('Tất cả') }}
                                </a>
                                @foreach ($topics as $key => $label)
                                    <a
                                        href="{{ website_route('qa.index', array_filter(['topic' => $key, 'search' => $search ?: null, 'kcn' => $prefilledKcn ?: null])) }}"
                                        class="posts-cat-chip {{ $activeTopic === $key ? 'is-active' : '' }}"
                                    >
                                        {{ __($label) }}
                                    </a>
                                @endforeach
                            </div>

                            <form method="GET" action="{{ website_route('qa.index') }}" class="posts-search-form">
                                @if (app()->getLocale() === 'en')
                                    <input type="hidden" name="lang" value="en">
                                @endif
                                @if ($activeTopic !== '')
                                    <input type="hidden" name="topic" value="{{ $activeTopic }}">
                                @endif
                                @if ($prefilledKcn !== '')
                                    <input type="hidden" name="kcn" value="{{ $prefilledKcn }}">
                                @endif
                                <input
                                    type="search"
                                    name="search"
                                    value="{{ $search }}"
                                    placeholder="{{ __('Tìm câu hỏi đã giải đáp...') }}"
                                    class="posts-search-input"
                                >
                                <button type="submit" class="posts-search-btn" aria-label="{{ __('Tìm kiếm') }}">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </button>
                            </form>
                        </div>

                        @if ($questions->isNotEmpty())
                            <div id="qa-public-accordion">
                                @foreach ($questions as $index => $item)
                                    @php
                                        $collapseId = 'qa-collapse-' . $item->id;
                                        $isOpen = $index === 0;
                                    @endphp
                                    <article class="qa-item-card">
                                        <button
                                            type="button"
                                            class="qa-item-header"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#{{ $collapseId }}"
                                            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                                            aria-controls="{{ $collapseId }}"
                                        >
                                            <div>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <span class="qa-topic-pill">{{ __($item->topic_label) }}</span>
                                                    @if ($item->industrial_park)
                                                        <span class="qa-kcn-pill">
                                                            <i class="fa-solid fa-industry"></i> {{ $item->industrial_park }}
                                                        </span>
                                                    @endif
                                                    @if ($item->is_featured)
                                                        <span class="badge bg-warning text-dark">{{ __('Nổi bật') }}</span>
                                                    @endif
                                                </div>
                                                <h3 class="qa-item-title">{{ $item->title }}</h3>
                                            </div>
                                            <i class="fa-solid fa-chevron-down qa-item-chevron" aria-hidden="true"></i>
                                        </button>

                                        <div
                                            id="{{ $collapseId }}"
                                            class="collapse {{ $isOpen ? 'show' : '' }}"
                                            data-bs-parent="#qa-public-accordion"
                                        >
                                            <div class="qa-item-body">
                                                <div class="qa-question-box">
                                                    <strong class="d-block small text-muted mb-1">{{ __('Câu hỏi từ doanh nghiệp:') }}</strong>
                                                    {{ $item->question }}
                                                </div>

                                                <div class="qa-answer-box">
                                                    <div class="qa-answer-label">
                                                        <span>
                                                            <i class="fa-solid fa-user-tie me-1"></i>
                                                            {{ $item->answered_by ?: __('Hội đồng Chuyên gia GREECO') }}
                                                        </span>
                                                        @if ($item->answered_at)
                                                            <span class="text-muted fw-normal">
                                                                {{ $item->answered_at->format('d/m/Y') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="qa-answer-content">
                                                        {!! nl2br(e($item->answer)) !!}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            @if ($questions->hasPages())
                                <div class="mt-4 d-flex justify-content-center">
                                    {{ $questions->links('pagination::bootstrap-5') }}
                                </div>
                            @endif
                        @else
                            <div class="qa-card text-center py-5">
                                <i class="fa-regular fa-comments text-success mb-3" style="font-size: 2.5rem;"></i>
                                <h3 class="h5 fw-bold text-dark mb-2">{{ __('Chưa có câu hỏi công khai nào phù hợp') }}</h3>
                                <p class="small mb-3 mx-auto" style="max-width: 460px;">
                                    {{ __('Hãy gửi câu hỏi của doanh nghiệp bạn ở biểu mẫu bên cạnh — Hội đồng Chuyên gia GREECO sẽ trực tiếp giải đáp và chia sẻ các nội dung hữu ích tại đây.') }}
                                </p>
                                @if ($activeTopic !== '' || $search !== '')
                                    <a href="{{ website_route('qa.index') }}" class="btn btn-outline-success btn-sm rounded-pill px-4">
                                        {{ __('Xem tất cả chủ đề') }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        <!-- Engagement CTA Banner: guide KCN visitors deeper into GREECO website -->
                        <div class="qa-card mt-4" style="background: linear-gradient(135deg, #0f2c28 0%, #17443d 100%); border: none;">
                            <div class="row align-items-center g-3">
                                <div class="col-md-8">
                                    <h3 class="h5 fw-bold text-white mb-1">{{ __('Cần đào tạo In-house hoặc tư vấn chuyên sâu cho KCN?') }}</h3>
                                    <p class="small mb-0" style="color: rgba(255,255,255,0.85) !important;">
                                        {{ __('Khám phá các chương trình đào tạo ISO, Kiểm kê Khí nhà kính, ESG và hệ thống văn bản pháp luật mới nhất tại Viện GREECO.') }}
                                    </p>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <a href="{{ website_route('services.dao-tao') }}" class="btn btn-light fw-bold text-success rounded-pill px-4 py-2">
                                        {{ __('Xem khóa học') }} <i class="fa-solid fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
