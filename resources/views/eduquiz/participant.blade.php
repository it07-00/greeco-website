@extends('eduquiz.layout', ['title' => $room->title, 'fullStage' => true])

@section('content')
<section class="arena-shell arena-stage" data-quiz="learner" data-state="{{ route('eduquiz.state', $room->pin) }}"
    data-answer="{{ route('eduquiz.answer', $room->pin) }}" data-submit="{{ route('eduquiz.submit', $room->pin) }}"
    data-retry="{{ route('eduquiz.retry', $room->pin) }}">
    <header class="stage-topbar">
        <div class="stage-topbar-left">
            @if ($room->company_logo)
                <img class="stage-company-logo" src="{{ route('eduquiz.logo', $room->pin) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
            @endif
            <div class="stage-title-wrap">
                <h1>{{ $room->title }}</h1>
                @if ($room->course_title || $room->company_name)
                    <p class="stage-subtitle">
                        @if ($room->company_name)<strong>{{ $room->company_name }}</strong>@endif
                        @if ($room->company_name && $room->course_title) · @endif
                        @if ($room->course_title){{ $room->course_title }}@endif
                    </p>
                @endif
            </div>
        </div>
        <div class="stage-topbar-right">
            <span class="stage-timer" data-timer></span>
            <span class="pin-badge">PIN {{ $room->pin }}</span>
            <p class="status-badge" data-phase>Đang kết nối</p>
        </div>
    </header>

    <p class="quiz-feedback" data-feedback role="status"></p>

    <div class="stage-board" data-board>
        <div class="arena placeholder">
            <h2>Đang kết nối</h2>
            <p>Đang tải nội dung phòng thi…</p>
        </div>
    </div>

    <footer class="stage-dock">
        <div class="stage-progress" data-stage-progress hidden>
            <span class="stage-progress-pill">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                <span data-stage-progress-text>0/0</span>
            </span>
            <div class="stage-progress-track" aria-hidden="true">
                <div class="stage-progress-bar" data-stage-progress-bar></div>
            </div>
        </div>
        <div class="actions control-bar stage-controls" data-actions></div>
    </footer>

    <noscript><p class="notice error">Bật JavaScript để tham gia trắc nghiệm.</p></noscript>
</section>
@endsection
