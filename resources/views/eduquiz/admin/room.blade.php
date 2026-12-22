@extends('eduquiz.layout', ['title' => $room->title, 'staff' => true])

@section('content')
<section class="card shadow-sm border rounded-3 mb-3 arena-shell" data-quiz="host" data-state="{{ route('eduquiz.staff.rooms.state', $room) }}"
    data-control="{{ route('eduquiz.staff.rooms.control', $room) }}">
    <div class="card-body p-3 p-md-4">
        <header class="pb-3 mb-3 border-bottom">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div>
                    @if ($room->company_logo)
                        <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                    @endif
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <span class="badge bg-light text-dark border py-2 px-2">PIN {{ $room->pin }}</span>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-fullscreen-toggle>Trình chiếu</button>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.rooms.edit', $room) }}">Chỉnh sửa thông tin</a>
                    <form method="post" action="{{ route('eduquiz.staff.rooms.copy', $room) }}" class="m-0">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Nhân bản phòng</button>
                    </form>
                    <span class="badge bg-success py-2 px-2" data-phase>Đang kết nối</span>
                </div>
            </div>
            <h1 class="h5 fw-bold mb-1">{{ $room->title }}</h1>
            <p class="text-muted small mb-0">
                @if ($room->company_name)<strong>{{ $room->company_name }}</strong> · @endif
                {{ $room->course_title ?? 'Màn hình điều khiển của giảng viên' }}
            </p>
        </header>

        <div class="d-flex flex-wrap gap-2 gap-sm-3 p-2 px-3 mb-3 bg-light border rounded-3 small">
            <span><strong>{{ count($room->questions) }}</strong> câu hỏi</span>
            <span>Hình thức: <strong>{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm bài' }}</strong></span>
            @if ($room->mode === 'self')
                <span>Thời lượng: <strong>{{ max(1, (int) round($room->duration_seconds / 60)) }} phút</strong></span>
                <span>Giới hạn: <strong>{{ $room->attempt_limit }} lượt</strong></span>
            @endif
            <span>Truy cập: <strong>{{ $room->requires_invite ? 'Yêu cầu mã mời' : 'Mở tự do theo PIN' }}</strong></span>
        </div>

        <nav class="nav nav-pills nav-fill bg-light border rounded-3 p-1 mb-3" aria-label="Màn hình phòng thi">
            <span class="nav-link active bg-success text-white fw-bold" aria-current="page">Màn hình giảng viên</span>
            <a class="nav-link text-dark fw-bold" href="{{ $joinUrl }}" target="_blank" rel="noopener">Điện thoại học viên ↗</a>
        </nav>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 px-3 mb-3 bg-light border rounded-3 small fw-bold" data-meta hidden>
            <span data-count></span>
            <span class="badge bg-white text-dark border py-2 px-3" data-timer></span>
        </div>

        <p class="quiz-feedback mb-2" data-feedback role="status"></p>

        <div data-board>
            <div class="p-4 bg-light border rounded-3 text-center arena placeholder">
                <h2 class="h5 fw-bold mb-1">Đang kết nối</h2>
                <p class="text-muted small mb-0">Đang tải nội dung phòng thi…</p>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mt-3 control-bar" data-actions></div>

        <section class="chart-panel p-3 mt-3 bg-light border rounded-3" data-participants hidden aria-label="Danh sách học viên đã tham gia"></section>
        <section class="chart-panel p-3 mt-3 bg-light border rounded-3" data-chart hidden aria-label="Tỷ lệ lựa chọn đáp án"></section>
        <section class="chart-panel p-3 mt-3 bg-light border rounded-3" data-leaders hidden aria-label="Bảng xếp hạng"></section>
        <section class="chart-panel p-3 mt-3 bg-light border rounded-3" data-analytics hidden aria-label="Phổ điểm và tỉ lệ đúng từng câu"></section>
        <noscript><div class="alert alert-danger mt-2 mb-0">Bật JavaScript để điều khiển phòng thi.</div></noscript>
    </div>
</section>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-7">
        <section class="card shadow-sm border rounded-3 h-100">
            <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h6 fw-bold mb-0">Mời học viên tham gia</h2>
                <span class="badge bg-success">{{ $room->requires_invite ? 'Yêu cầu mã mời' : 'Mở tự do theo PIN' }}</span>
            </div>
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-sm-row align-items-center gap-3 p-3 bg-light border rounded-3">
                    <img class="bg-white p-2 border rounded-3 flex-shrink-0" src="{{ route('eduquiz.staff.rooms.qr', $room) }}" width="148" height="148" alt="Mã QR tham gia phòng {{ $room->pin }}">
                    <div class="min-w-0 text-center text-sm-start flex-grow-1">
                        <p class="fs-3 fw-bold mb-1 pin">{{ $room->pin }}</p>
                        <p class="text-muted small mb-1">Học viên quét mã QR hoặc mở liên kết bên dưới để vào làm bài.</p>
                        <a href="{{ $joinUrl }}" class="d-block small text-break mb-2">{{ $joinUrl }}</a>
                        <div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2">
                            <button type="button" class="btn btn-sm btn-success" data-copy="{{ $joinUrl }}">Sao chép liên kết</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="{{ $room->pin }}">Sao chép PIN</button>
                        </div>
                    </div>
                </div>

                @if ($room->requires_invite && !$room->finished_at)
                    <form class="mt-3 pt-3 border-top" method="post" action="{{ route('eduquiz.staff.rooms.invite', $room) }}">
                        @csrf
                        <label class="form-label small fw-bold mb-1">Email hoặc số điện thoại được mời</label>
                        <div class="row g-2">
                            <div class="col-12 col-sm-8">
                                <input class="form-control" name="contact" placeholder="hocvien@example.com hoặc 09xx..." maxlength="254" value="{{ old('contact') }}" required>
                            </div>
                            <div class="col-12 col-sm-4">
                                <button class="btn btn-success w-100" type="submit">Tạo mã mời cá nhân</button>
                            </div>
                        </div>
                    </form>
                    @if ($code = session('invite_code'))
                        <div class="alert alert-success py-2 px-3 mt-2 mb-0 small text-break">
                            Gửi riêng cho học viên mã <strong>{{ $code }}</strong>. Mã hiển thị một lần.
                        </div>
                    @endif
                @endif

                @if ($invitations->isNotEmpty())
                    <div class="mt-3 pt-3 border-top">
                        <h3 class="h6 fw-bold mb-2">Danh sách mã mời đã cấp ({{ $invitations->count() }})</h3>
                        <ul class="list-group">
                            @foreach ($invitations as $inv)
                                <li class="list-group-item py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <strong class="small text-break">{{ $inv->contact }}</strong>
                                        <div class="text-muted small">
                                            {{ $inv->used_at ? 'Đã sử dụng · '.\Carbon\Carbon::parse($inv->used_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : 'Chưa sử dụng' }}
                                        </div>
                                    </div>
                                    <div>
                                        @if ($inv->used_at)
                                            <span class="badge bg-success">Đã dùng</span>
                                        @else
                                            <form method="post" action="{{ route('eduquiz.staff.rooms.invite.delete', [$room, $inv->id]) }}" class="m-0"
                                                data-confirm="Thu hồi mã mời của {{ $inv->contact }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Thu hồi</button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-12 col-lg-5">
        <section class="card shadow-sm border rounded-3 h-100">
            <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h6 fw-bold mb-0">Quản lý & Báo cáo phiên thi</h2>
                <span class="badge bg-light text-dark border">{{ $participantsCount }} học viên</span>
            </div>
            <div class="card-body p-3 d-flex flex-column gap-3">
                <p class="text-muted small mb-0">Điều chỉnh thông tin hiển thị, theo dõi lượt tham gia, đáp án từng câu, phổ điểm và xuất báo cáo Excel / PDF riêng cho phiên này.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">Xem kết quả & thống kê</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.feedbacks', ['session' => $room->id]) }}">Xem đánh giá bài giảng</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx', 'session' => $room->id]) }}">Xuất Excel</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf', 'session' => $room->id]) }}">Xuất PDF</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.rooms.edit', $room) }}">Điều chỉnh phòng</a>
                </div>
                @if (!\App\Services\EduQuiz\Access::instructor(auth()->user()) && $room->finished_at && !$room->anonymized_at)
                    <form method="post" class="pt-3 border-top m-0" action="{{ route('eduquiz.staff.rooms.anonymize', $room) }}"
                        data-confirm="Xóa họ tên, thông tin liên hệ, chức vụ, công ty, mã mời và quyền truy cập của học viên trong phiên này? Điểm và đáp án sẽ được giữ ở dạng ẩn danh.">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger" type="submit">Ẩn danh học viên</button>
                    </form>
                @elseif ($room->anonymized_at)
                    <p class="text-muted small mb-0">Thông tin định danh học viên đã được ẩn danh.</p>
                @endif
            </div>
        </section>
    </div>
</div>

<details class="card shadow-sm border rounded-3">
    <summary class="card-header bg-white py-3 fw-bold">Xem trước bộ câu hỏi trong phòng ({{ count($room->questions) }} câu)</summary>
    <div class="card-body p-3">
        <ol class="list-group ps-0 mb-0">
            @foreach ($room->questions as $idx => $q)
                <li class="list-group-item p-3">
                    <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-2">
                        <strong class="text-break">Câu {{ $idx + 1 }}: {{ $q['prompt'] }}</strong>
                        <span class="badge bg-light text-dark border">{{ $q['seconds'] ?? 30 }} giây</span>
                    </div>
                    <ul class="list-group mb-2">
                        @foreach ($q['options'] as $optIdx => $opt)
                            <li class="list-group-item py-2 d-flex align-items-center justify-content-between gap-2 {{ !empty($opt['correct']) ? 'list-group-item-success' : '' }}">
                                <span class="small text-break">{{ 'ABCDEF'[$optIdx] ?? ($optIdx + 1) }}. {{ preg_replace('/^[A-Fa-f]\s*[.):-]\s+/u', '', (string) $opt['text']) }}</span>
                                @if (!empty($opt['correct']))
                                    <span class="badge bg-success">Đúng</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if (!empty($q['explanation']))
                        <p class="text-muted small mb-0">Giải thích: {{ $q['explanation'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</details>
@endsection
