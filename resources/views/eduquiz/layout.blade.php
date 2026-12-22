<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#eff6f2">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · GREECO EduQuiz</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ versioned_asset('assets/eduquiz/eduquiz.css') }}">
    <script defer src="{{ versioned_asset('assets/eduquiz/sweetalert2.all.min.js') }}"></script>
    <script type="module" src="{{ versioned_asset('assets/eduquiz/eduquiz.js') }}"></script>
</head>
@php
    $staff = $staff ?? false;
    $fullStage = $fullStage ?? false;
    $staffUser = $staff ? auth()->user() : null;
    $instructor = $staff && \App\Services\EduQuiz\Access::instructor($staffUser);
    $bodyClass = trim(($staff ? 'is-staff ' : '').($fullStage ? 'is-full-stage' : ''));
@endphp
<body
    @if ($bodyClass !== '') class="{{ $bodyClass }}" @endif
    @if (session('notice')) data-flash-notice="{{ session('notice') }}" @endif
    @if ($errors->any()) data-flash-error="{{ implode("\n", $errors->all()) }}" @endif
>
<header class="site-header">
    <div class="page-width header-inner">
        <a class="brand" href="{{ route($staff ? 'eduquiz.staff.index' : 'eduquiz.join') }}">
            <span class="brand-mark">
                <img src="{{ asset('assets/images/logo-greeco-stacked.png') }}" alt="Logo Viện GREECO">
            </span>
            <span class="brand-text">
                <span class="brand-title">GREECO <strong>EduQuiz</strong></span>
                <span class="brand-sub">{{ $staff ? 'Quản trị đào tạo & trắc nghiệm' : 'Nền tảng trắc nghiệm trực tuyến' }}</span>
            </span>
        </a>
        @if ($staff)
            <div class="header-actions">
                <a class="header-link" href="{{ route('eduquiz.join') }}" target="_blank" rel="noopener">Cổng học viên ↗</a>
                @unless ($instructor)
                    <a class="header-link" href="{{ route('filament.admin.pages.dashboard') }}">GREECO Admin</a>
                @endunless
                @if ($staffUser)
                    <span class="staff-user-chip">
                        <strong>{{ $staffUser->name }}</strong>
                        <span class="staff-user-role">{{ $instructor ? 'Giảng viên' : 'Quản trị' }}</span>
                    </span>
                @endif
                <form method="post" action="{{ route($instructor ? 'filament.instructor.auth.logout' : 'filament.admin.auth.logout') }}">
                    @csrf
                    <button class="button quiet sm" type="submit">Đăng xuất</button>
                </form>
            </div>
        @endif
    </div>
</header>

<main class="{{ $fullStage ? 'stage-main' : 'page-width' }} {{ $staff ? 'staff' : '' }}" id="main">
    @if ($staff)
        @php
            $navIcons = [
                'index' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>',
                'guide' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
                'questions' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h10"/></svg>',
                'quizzes' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>',
                'courses' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7l10-4 10 4-10 4Z"/><path d="M6 9v6c0 1.7 2.7 3 6 3s6-1.3 6-3V9"/></svg>',
                'rooms' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/></svg>',
                'participants' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                'results' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg>',
                'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
            ];
        @endphp
        <nav class="module-nav" aria-label="Quản lý trắc nghiệm">
            @foreach ([
                'index' => 'Tổng quan',
                'guide' => 'Quy trình',
                'questions' => 'Ngân hàng câu hỏi',
                'quizzes' => 'Bộ đề thi',
                'courses' => 'Khóa đào tạo',
                'rooms' => 'Phòng thi',
                'participants' => 'Học viên',
                'results' => 'Kết quả & thống kê',
                ...($instructor ? [] : ['settings' => 'Cài đặt']),
            ] as $item => $label)
                @php
                    $active = request()->routeIs('eduquiz.staff.'.$item, 'eduquiz.staff.'.$item.'.*')
                        || ($item === 'results' && request()->routeIs('eduquiz.staff.feedbacks'));
                @endphp
                <a href="{{ route('eduquiz.staff.'.$item) }}" @if($active) aria-current="page" @endif>{!! $navIcons[$item] ?? '' !!}<span>{{ $label }}</span></a>
            @endforeach
        </nav>
    @endif
    @if (session('notice'))
        <p class="notice" role="status">{{ session('notice') }}</p>
    @endif
    @if ($errors->any())
        <div class="notice error" role="alert">
            <strong>Vui lòng kiểm tra thông tin</strong>
            <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="page-width footer-inner">
        <span>Viện Nghiên cứu và Phát triển Kinh tế Xanh · GREECO</span>
        <span class="muted">Hệ thống đánh giá & kiểm tra đào tạo trực tuyến</span>
    </div>
</footer>
</body>
</html>
