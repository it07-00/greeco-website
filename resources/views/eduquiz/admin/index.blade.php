@extends('eduquiz.layout', ['title' => 'Quản lý trắc nghiệm', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <h1>Tổng quan quản lý trắc nghiệm</h1>
        <p class="muted">Quản lý ngân hàng câu hỏi, bộ đề, phòng kiểm tra trực tuyến và báo cáo kết quả đào tạo.</p>
    </div>
    <div class="actions">
        <a class="button quiet" href="{{ route('eduquiz.staff.questions.edit') }}">+ Thêm câu hỏi</a>
        <a class="button quiet" href="{{ route('eduquiz.staff.quizzes.edit') }}">+ Tạo bộ đề</a>
        <a class="button primary" href="{{ route('eduquiz.staff.rooms') }}">+ Tạo phiên thi</a>
    </div>
</header>

<div class="metrics four">
    @foreach ($stats as $stat)
        <a class="card metric metric-link" href="{{ $stat['href'] }}">
            <span class="metric-label">{{ $stat['label'] }}</span>
            <strong>{{ $stat['value'] }}</strong>
            <span class="metric-sub">{{ $stat['sub'] }}</span>
        </a>
    @endforeach
</div>

<div class="quick-grid">
    <a class="quick-card" href="{{ route('eduquiz.staff.questions') }}">
        <div class="quick-card-head">
            <span class="quick-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h10"/></svg>
            </span>
            <strong>Ngân hàng câu hỏi</strong>
        </div>
        <span class="quick-desc">Soạn mới, nhập hàng loạt từ Excel/CSV, gắn bộ đề hoặc nhân bản nhanh.</span>
    </a>
    <a class="quick-card" href="{{ route('eduquiz.staff.quizzes') }}">
        <div class="quick-card-head">
            <span class="quick-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
            </span>
            <strong>Bộ đề & Khóa đào tạo</strong>
        </div>
        <span class="quick-desc">Tổ chức bộ câu hỏi theo chủ đề, sắp xếp thứ tự và gán vào khóa học.</span>
    </a>
    <a class="quick-card" href="{{ route('eduquiz.staff.rooms') }}">
        <div class="quick-card-head">
            <span class="quick-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/></svg>
            </span>
            <strong>Phòng thi & Đồng thương hiệu</strong>
        </div>
        <span class="quick-desc">Mở phiên Trực tiếp hoặc Tự làm, gắn logo đối tác, cấp mã PIN & QR.</span>
    </a>
    <a class="quick-card" href="{{ route('eduquiz.staff.results') }}">
        <div class="quick-card-head">
            <span class="quick-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg>
            </span>
            <strong>Kết quả & Phổ điểm</strong>
        </div>
        <span class="quick-desc">Phân tích phổ điểm, tỉ lệ đúng từng câu và xuất báo cáo Excel / PDF.</span>
    </a>
</div>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Phiên thi gần đây</h2>
            <p class="muted small">Truy cập nhanh màn hình điều khiển, sao chép liên kết học viên hoặc xem báo cáo.</p>
        </div>
        <a class="button quiet sm" href="{{ route('eduquiz.staff.rooms') }}">Xem tất cả phiên →</a>
    </div>
    <ul class="record-list">
        @forelse ($rooms as $room)
            <li>
                <div class="record-main">
                    <div class="room-list-info">
                        @if ($room->company_logo)
                            <img class="room-list-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                        @endif
                        <div class="record-body">
                            <a class="record-title" href="{{ route('eduquiz.staff.rooms.show', $room) }}">{{ $room->title }}</a>
                            <div class="record-meta-row">
                                <span class="meta-chip">PIN {{ $room->pin }}</span>
                                <span class="meta-chip">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm' }}</span>
                                <span class="meta-chip">{{ count($room->questions) }} câu</span>
                                <span class="meta-chip">{{ $room->participants_count ?? 0 }} học viên</span>
                                @if ($room->company_name)
                                    <span class="quiz-pill"><span>{{ $room->company_name }}</span></span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="actions record-actions">
                    <span class="status-badge {{ $room->finished_at ? 'is-ended' : '' }}">{{ $room->finished_at ? 'Đã kết thúc' : 'Đang mở' }}</span>
                    <button type="button" class="button quiet sm" data-copy="{{ route('eduquiz.room', $room->pin) }}">Sao chép link</button>
                    <a class="button quiet sm" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">Kết quả</a>
                    <a class="button primary sm" href="{{ route('eduquiz.staff.rooms.show', $room) }}">Mở phòng</a>
                </div>
            </li>
        @empty
            <li class="empty-state">Chưa có phiên thi nào. Hãy bắt đầu từ <a href="{{ route('eduquiz.staff.questions') }}">ngân hàng câu hỏi</a>.</li>
        @endforelse
    </ul>
</section>
@endsection
