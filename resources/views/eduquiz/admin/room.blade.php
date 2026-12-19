@extends('eduquiz.layout', ['title' => $room->title, 'staff' => true])

@section('content')
<section class="card arena-shell" data-quiz="host" data-state="{{ route('eduquiz.staff.rooms.state', $room) }}"
    data-control="{{ route('eduquiz.staff.rooms.control', $room) }}">
    <header class="arena-head">
        <div class="arena-head-top">
            <div class="arena-head-brand">
                @if ($room->company_logo)
                    <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                @endif
            </div>
            <div class="actions arena-head-right">
                <span class="pin-badge">PIN {{ $room->pin }}</span>
                <button class="button quiet sm" type="button" data-fullscreen-toggle>Trình chiếu</button>
                <a class="button quiet sm" href="{{ route('eduquiz.staff.rooms.edit', $room) }}">Chỉnh sửa thông tin</a>
                <form method="post" action="{{ route('eduquiz.staff.rooms.copy', $room) }}">
                    @csrf
                    <button class="button quiet sm" type="submit">Nhân bản phòng</button>
                </form>
                <p class="status-badge" data-phase>Đang kết nối</p>
            </div>
        </div>
        <div class="arena-head-title">
            <h1>{{ $room->title }}</h1>
            <p class="arena-subtitle">
                @if ($room->company_name)<strong>{{ $room->company_name }}</strong> · @endif
                {{ $room->course_title ?? 'Màn hình điều khiển của giảng viên' }}
            </p>
        </div>
    </header>
    <div class="room-config-bar">
        <span><strong>{{ count($room->questions) }}</strong> câu hỏi</span>
        <span>Hình thức: <strong>{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm bài' }}</strong></span>
        @if ($room->mode === 'self')
            <span>Thời lượng: <strong>{{ max(1, (int) round($room->duration_seconds / 60)) }} phút</strong></span>
            <span>Giới hạn: <strong>{{ $room->attempt_limit }} lượt</strong></span>
        @endif
        <span>Truy cập: <strong>{{ $room->requires_invite ? 'Yêu cầu mã mời' : 'Mở tự do theo PIN' }}</strong></span>
    </div>
    <nav class="view-switch" aria-label="Màn hình phòng thi">
        <span aria-current="page">Màn hình giảng viên</span>
        <a href="{{ $joinUrl }}" target="_blank" rel="noopener">Điện thoại học viên ↗</a>
    </nav>
    <div class="arena-meta" data-meta hidden>
        <span data-count></span>
        <span data-timer></span>
    </div>
    <p class="quiz-feedback" data-feedback role="status"></p>
    <div data-board><div class="arena placeholder"><h2>Đang kết nối</h2><p>Đang tải nội dung phòng thi…</p></div></div>
    <div class="actions control-bar" data-actions></div>
    <section class="chart-panel" data-participants hidden aria-label="Danh sách học viên đã tham gia"></section>
    <section class="chart-panel" data-chart hidden aria-label="Tỷ lệ lựa chọn đáp án"></section>
    <section class="chart-panel" data-leaders hidden aria-label="Bảng xếp hạng"></section>
    <section class="chart-panel" data-analytics hidden aria-label="Phổ điểm và tỉ lệ đúng từng câu"></section>
    <noscript><p class="notice error">Bật JavaScript để điều khiển phòng thi.</p></noscript>
</section>

<div class="field-grid room-details">
    <section class="card">
        <div class="card-header">
            <h2>Mời học viên tham gia</h2>
            <span class="status-badge">{{ $room->requires_invite ? 'Yêu cầu mã mời' : 'Mở tự do theo PIN' }}</span>
        </div>
        <div class="join-info">
            <img class="qr" src="{{ route('eduquiz.staff.rooms.qr', $room) }}" width="148" height="148" alt="Mã QR tham gia phòng {{ $room->pin }}">
            <div class="stack" style="gap: 8px;">
                <p class="pin">{{ $room->pin }}</p>
                <p class="muted small">Học viên quét mã QR hoặc mở liên kết bên dưới để vào làm bài.</p>
                <a href="{{ $joinUrl }}" class="break-link small">{{ $joinUrl }}</a>
                <div class="actions">
                    <button type="button" class="button primary sm" data-copy="{{ $joinUrl }}">Sao chép liên kết</button>
                    <button type="button" class="button quiet sm" data-copy="{{ $room->pin }}">Sao chép PIN</button>
                </div>
            </div>
        </div>
        @if ($room->requires_invite && !$room->finished_at)
            <form class="stack invite" method="post" action="{{ route('eduquiz.staff.rooms.invite', $room) }}">
                @csrf
                <label>Email hoặc số điện thoại được mời
                    <input name="contact" placeholder="hocvien@example.com hoặc 09xx..." maxlength="254" value="{{ old('contact') }}" required>
                </label>
                <div class="actions">
                    <button class="button primary">Tạo mã mời cá nhân</button>
                </div>
            </form>
            @if ($code = session('invite_code'))
                <p class="notice break-link" style="margin-top: 12px; margin-bottom: 0;">Gửi riêng cho học viên mã <strong>{{ $code }}</strong>. Mã hiển thị một lần.</p>
            @endif
        @endif
        @if ($invitations->isNotEmpty())
            <div class="invite">
                <h3>Danh sách mã mời đã cấp ({{ $invitations->count() }})</h3>
                <ul class="record-list invite-list">
                    @foreach ($invitations as $inv)
                        <li>
                            <div>
                                <strong>{{ $inv->contact }}</strong>
                                <br>
                                <span class="muted small">
                                    {{ $inv->used_at ? 'Đã sử dụng · '.\Carbon\Carbon::parse($inv->used_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') : 'Chưa sử dụng' }}
                                </span>
                            </div>
                            <div class="actions">
                                @if ($inv->used_at)
                                    <span class="status-badge">Đã dùng</span>
                                @else
                                    <form method="post" action="{{ route('eduquiz.staff.rooms.invite.delete', [$room, $inv->id]) }}"
                                        data-confirm="Thu hồi mã mời của {{ $inv->contact }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger-outline sm" type="submit">Thu hồi</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
    <section class="card stack">
        <div class="card-header" style="margin-bottom: 0;">
            <h2>Quản lý & Báo cáo phiên thi</h2>
            <span class="pin-badge">{{ $participantsCount }} học viên</span>
        </div>
        <p class="muted">Điều chỉnh thông tin hiển thị, theo dõi lượt tham gia, đáp án từng câu, phổ điểm và xuất báo cáo Excel / PDF riêng cho phiên này.</p>
        <div class="actions">
            <a class="button primary sm" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">Xem kết quả & thống kê</a>
            <a class="button quiet sm" href="{{ route('eduquiz.staff.feedbacks', ['session' => $room->id]) }}">Xem đánh giá bài giảng</a>
            <a class="button quiet sm" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx', 'session' => $room->id]) }}">Xuất Excel</a>
            <a class="button quiet sm" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf', 'session' => $room->id]) }}">Xuất PDF</a>
            <a class="button quiet sm" href="{{ route('eduquiz.staff.rooms.edit', $room) }}">Điều chỉnh phòng</a>
        </div>
        @if (!\App\Services\EduQuiz\Access::instructor(auth()->user()) && $room->finished_at && !$room->anonymized_at)
            <form method="post" class="invite" action="{{ route('eduquiz.staff.rooms.anonymize', $room) }}"
                data-confirm="Xóa họ tên, thông tin liên hệ, chức vụ, công ty, mã mời và quyền truy cập của học viên trong phiên này? Điểm và đáp án sẽ được giữ ở dạng ẩn danh.">
                @csrf
                <button class="button danger-outline sm" type="submit">Ẩn danh học viên</button>
            </form>
        @elseif ($room->anonymized_at)
            <p class="muted small">Thông tin định danh học viên đã được ẩn danh.</p>
        @endif
    </section>
</div>

<details class="card">
    <summary>Xem trước bộ câu hỏi trong phòng ({{ count($room->questions) }} câu)</summary>
    <ol class="room-question-preview">
        @foreach ($room->questions as $idx => $q)
            <li>
                <div class="room-preview-head">
                    <strong>Câu {{ $idx + 1 }}: {{ $q['prompt'] }}</strong>
                    <span class="muted small">{{ $q['seconds'] ?? 30 }} giây</span>
                </div>
                <ul class="room-preview-options">
                    @foreach ($q['options'] as $optIdx => $opt)
                        <li class="{{ !empty($opt['correct']) ? 'is-correct' : '' }}">
                            <span>{{ 'ABCDEF'[$optIdx] ?? ($optIdx + 1) }}. {{ preg_replace('/^[A-Fa-f]\s*[.):-]\s+/u', '', (string) $opt['text']) }}</span>
                            @if (!empty($opt['correct']))
                                <span class="review-tag right">Đúng</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if (!empty($q['explanation']))
                    <p class="muted small">Giải thích: {{ $q['explanation'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</details>
@endsection
