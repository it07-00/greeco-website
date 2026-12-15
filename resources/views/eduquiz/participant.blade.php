@extends('eduquiz.layout', ['title' => $room->title])

@section('content')
<section class="card arena-shell" data-quiz="learner" data-state="{{ route('eduquiz.state', $room->pin) }}"
    data-answer="{{ route('eduquiz.answer', $room->pin) }}" data-submit="{{ route('eduquiz.submit', $room->pin) }}"
    data-retry="{{ route('eduquiz.retry', $room->pin) }}">
    <header class="arena-head">
        <div class="arena-head-top">
            <div class="arena-head-brand">
                @if ($room->company_logo)
                    <img class="room-company-logo" src="{{ route('eduquiz.logo', $room->pin) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                @endif
            </div>
            <div class="arena-head-right">
                <span class="pin-badge">PIN {{ $room->pin }}</span>
                <p class="status-badge" data-phase>Đang kết nối</p>
            </div>
        </div>
        <div class="arena-head-title">
            <h1>{{ $room->title }}</h1>
            @if ($room->course_title || $room->company_name)
                <p class="arena-subtitle">
                    @if ($room->company_name)<strong>{{ $room->company_name }}</strong>@endif
                    @if ($room->company_name && $room->course_title) · @endif
                    @if ($room->course_title){{ $room->course_title }}@endif
                </p>
            @endif
        </div>
    </header>
    <div class="arena-meta" data-meta hidden>
        <span data-count></span>
        <div class="arena-meta-right">
            <span class="quiz-save-pill" data-save-status hidden></span>
            <span data-timer></span>
        </div>
    </div>
    <p class="quiz-feedback" data-feedback role="status"></p>
    <div data-board><div class="arena placeholder"><h2>Đang kết nối</h2><p>Đang tải nội dung phòng thi…</p></div></div>
    <div class="actions control-bar" data-actions></div>
    <noscript><p class="notice error">Bật JavaScript để tham gia trắc nghiệm.</p></noscript>
</section>
@endsection
