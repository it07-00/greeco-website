@extends('eduquiz.layout', ['title' => $room->title, 'fullStage' => true])

@section('content')
<section class="arena-shell arena-stage" data-quiz="learner" data-state="{{ route('eduquiz.state', $room->pin) }}"
    data-answer="{{ route('eduquiz.answer', $room->pin) }}" data-submit="{{ route('eduquiz.submit', $room->pin) }}"
    data-retry="{{ route('eduquiz.retry', $room->pin) }}" data-feedback-url="{{ route('eduquiz.feedback', $room->pin) }}"
    data-qr-zalo="{{ versioned_asset('assets/eduquiz/qr-zalo.jpg') }}"
    data-qr-facebook="{{ versioned_asset('assets/eduquiz/qr-facebook.jpg') }}">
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
            <span class="quiz-save-pill" data-save-status hidden></span>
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

    <div class="feedback-modal-backdrop" data-feedback-modal hidden>
        <div class="feedback-modal" role="dialog" aria-modal="true" aria-labelledby="feedback-modal-title">
            <button type="button" class="feedback-modal-close" data-feedback-close aria-label="Đóng">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
            <div class="feedback-modal-head">
                <div class="feedback-modal-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <h2 id="feedback-modal-title">Đánh giá bài giảng</h2>
                <p class="muted small">Cảm ơn bạn đã hoàn thành bài kiểm tra! Chia sẻ nhanh cảm nhận của bạn để giúp GREECO nâng cao chất lượng đào tạo.</p>
            </div>
            <form class="feedback-modal-form" data-feedback-form novalidate>
                <div class="feedback-rating-group">
                    <span class="feedback-field-label">Mức độ hài lòng của bạn về bài giảng <span class="req">*</span></span>
                    <div class="feedback-stars" data-feedback-stars role="radiogroup" aria-label="Đánh giá từ 1 đến 5 sao">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" class="feedback-star" data-star="{{ $i }}" role="radio" aria-checked="false" aria-label="{{ $i }} sao">
                                <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            </button>
                        @endfor
                    </div>
                    <p class="feedback-rating-label" data-feedback-rating-label>Chọn số sao đánh giá</p>
                </div>

                <label class="feedback-comment-label">
                    <span>Nhận xét / Góp ý thêm <span class="muted small">(không bắt buộc)</span></span>
                    <textarea name="comment" rows="4" maxlength="2000" data-feedback-comment placeholder="Nội dung hữu ích nhất với bạn, hoặc góp ý để buổi học sau tốt hơn..."></textarea>
                </label>

                <p class="feedback-modal-error" data-feedback-error role="alert" hidden></p>

                <div class="feedback-modal-actions">
                    <button type="button" class="button quiet" data-feedback-close>Để sau</button>
                    <button type="submit" class="button primary" data-feedback-submit>Gửi đánh giá</button>
                </div>
            </form>
        </div>
    </div>

    <noscript><p class="notice error">Bật JavaScript để tham gia trắc nghiệm.</p></noscript>
</section>
@endsection
