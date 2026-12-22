@extends('eduquiz.layout', ['title' => $room->title, 'fullStage' => true])

@section('content')
<section class="container-fluid px-2 px-sm-3 px-lg-4 flex-grow-1 d-flex flex-column gap-2 arena-shell arena-stage"
    data-quiz="learner" data-state="{{ route('eduquiz.state', $room->pin) }}"
    data-answer="{{ route('eduquiz.answer', $room->pin) }}" data-submit="{{ route('eduquiz.submit', $room->pin) }}"
    data-retry="{{ route('eduquiz.retry', $room->pin) }}" data-feedback-url="{{ route('eduquiz.feedback', $room->pin) }}"
    data-qr-zalo="{{ versioned_asset('assets/eduquiz/qr-zalo.jpg') }}"
    data-qr-facebook="{{ versioned_asset('assets/eduquiz/qr-facebook.jpg') }}">

    <header class="card shadow-sm border rounded-3 stage-topbar">
        <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                @if ($room->company_logo)
                    <img class="stage-company-logo" src="{{ route('eduquiz.logo', $room->pin) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                @endif
                <div class="min-w-0">
                    <h1 class="h6 fw-bold mb-0 stage-room-title">{{ $room->title }}</h1>
                    @if ($room->course_title || $room->company_name)
                        <p class="text-muted small mb-0 text-truncate">
                            @if ($room->company_name)<strong>{{ $room->company_name }}</strong>@endif
                            @if ($room->company_name && $room->course_title) · @endif
                            @if ($room->course_title){{ $room->course_title }}@endif
                        </p>
                    @endif
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 stage-topbar-meta">
                <span class="badge bg-success-soft text-success border" data-save-status hidden></span>
                <span class="stage-timer badge bg-white text-dark border" data-timer></span>
                <span class="badge bg-light text-dark border">PIN {{ $room->pin }}</span>
                <span class="badge bg-success" data-phase>Đang kết nối</span>
            </div>
        </div>
    </header>

    <p class="quiz-feedback mb-0" data-feedback role="status"></p>

    <div class="stage-board flex-grow-1 d-flex flex-column" data-board>
        <div class="card shadow-sm border rounded-3 my-auto mx-auto w-100 arena placeholder" style="max-width: 720px;">
            <div class="card-body p-4 text-center">
                <h2 class="h4 fw-bold mb-2">Đang kết nối</h2>
                <p class="text-muted mb-0">Đang tải nội dung phòng thi…</p>
            </div>
        </div>
    </div>

    <footer class="stage-dock">
        <div class="d-flex align-items-center gap-2 flex-grow-1 stage-progress" data-stage-progress hidden>
            <span class="small fw-bold text-nowrap" data-stage-progress-text>0/0</span>
            <div class="progress flex-grow-1" style="height: 8px;" aria-hidden="true">
                <div class="progress-bar bg-success" data-stage-progress-bar style="width: 0%;"></div>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 stage-controls" data-actions></div>
    </footer>

    <div class="feedback-modal-backdrop" data-feedback-modal hidden>
        <div class="feedback-modal card shadow border-0" role="dialog" aria-modal="true" aria-labelledby="feedback-modal-title">
            <div class="card-body p-3 p-sm-4 position-relative">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-feedback-close aria-label="Đóng"></button>
                <div class="text-center mb-3">
                    <h2 class="h5 fw-bold mb-1" id="feedback-modal-title">Đánh giá bài giảng</h2>
                    <p class="text-muted small mb-0">Cảm ơn bạn đã hoàn thành bài kiểm tra! Chia sẻ nhanh cảm nhận của bạn để giúp GREECO nâng cao chất lượng đào tạo.</p>
                </div>
                <form class="d-flex flex-column gap-3" data-feedback-form novalidate>
                    <div class="p-3 bg-light border rounded-3 text-center">
                        <div class="small fw-bold mb-2">Mức độ hài lòng của bạn về bài giảng <span class="text-danger">*</span></div>
                        <div class="d-inline-flex align-items-center gap-1" data-feedback-stars role="radiogroup" aria-label="Đánh giá từ 1 đến 5 sao">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" class="feedback-star" data-star="{{ $i }}" role="radio" aria-checked="false" aria-label="{{ $i }} sao">
                                    <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                </button>
                            @endfor
                        </div>
                        <p class="small fw-bold text-muted mb-0 mt-1" data-feedback-rating-label>Chọn số sao đánh giá</p>
                    </div>

                    <div>
                        <label class="form-label small fw-bold mb-1" for="feedback-comment">
                            Nhận xét / Góp ý thêm <span class="text-muted fw-normal">(không bắt buộc)</span>
                        </label>
                        <textarea id="feedback-comment" class="form-control" name="comment" rows="3" maxlength="2000" data-feedback-comment placeholder="Nội dung hữu ích nhất với bạn, hoặc góp ý để buổi học sau tốt hơn..."></textarea>
                    </div>

                    <div class="alert alert-danger py-2 px-3 small mb-0" data-feedback-error role="alert" hidden></div>

                    <div class="row g-2">
                        <div class="col-5">
                            <button type="button" class="btn btn-outline-secondary w-100" data-feedback-close>Để sau</button>
                        </div>
                        <div class="col-7">
                            <button type="submit" class="btn btn-success w-100 fw-bold" data-feedback-submit>Gửi đánh giá</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <noscript><div class="alert alert-danger mt-2">Bật JavaScript để tham gia trắc nghiệm.</div></noscript>
</section>
@endsection
