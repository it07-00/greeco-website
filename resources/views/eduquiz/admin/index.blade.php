@extends('eduquiz.layout', ['title' => 'Quản lý trắc nghiệm', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <p class="eyebrow">KHU VỰC GIẢNG VIÊN</p>
        <h1>Quản lý trắc nghiệm</h1>
        <p class="muted">Soạn câu hỏi, tổ chức phòng thi và theo dõi phổ điểm, tỉ lệ đúng từng câu.</p>
    </div>
    <div class="actions">
        <a class="button quiet" href="{{ route('eduquiz.staff.questions.edit') }}">+ Thêm câu hỏi</a>
        <a class="button primary" href="{{ route('eduquiz.staff.rooms') }}">+ Tạo phiên thi</a>
    </div>
</header>
<div class="metrics">
    @foreach ($counts as $label => $number)
        <div class="card metric metric-accent">
            <span class="muted">{{ $label }}</span>
            <strong>{{ $number }}</strong>
        </div>
    @endforeach
</div>
<div class="quick-grid">
    <a class="quick-card" href="{{ route('eduquiz.staff.questions') }}">
        <strong>Ngân hàng câu hỏi</strong>
        <span class="muted small">Soạn mới, nhập Excel/CSV, nhân bản hoặc xóa hàng loạt.</span>
    </a>
    <a class="quick-card" href="{{ route('eduquiz.staff.quizzes') }}">
        <strong>Bộ đề thi</strong>
        <span class="muted small">Sắp xếp câu hỏi và gán bộ đề vào khóa đào tạo.</span>
    </a>
    <a class="quick-card" href="{{ route('eduquiz.staff.rooms') }}">
        <strong>Phòng thi & Logo đối tác</strong>
        <span class="muted small">Mở phòng Live/Tự làm, gắn logo công ty, cấp PIN & QR.</span>
    </a>
    <a class="quick-card" href="{{ route('eduquiz.staff.results') }}">
        <strong>Kết quả & Phổ điểm</strong>
        <span class="muted small">Xem điểm cao nhất, phổ điểm, tỉ lệ đúng từng câu và xuất báo cáo.</span>
    </a>
</div>
<section class="card">
    <div class="card-header">
        <h2>Phiên thi gần đây</h2>
        <a class="small" href="{{ route('eduquiz.staff.rooms') }}">Xem tất cả →</a>
    </div>
    <ul class="record-list">
        @forelse ($rooms as $room)
            <li>
                <div class="room-list-info">
                    @if ($room->company_logo)
                        <img class="room-list-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                    @endif
                    <div>
                        <a href="{{ route('eduquiz.staff.rooms.show', $room) }}">{{ $room->title }}</a>
                        @if ($room->company_name)
                            <span class="company-pill">{{ $room->company_name }}</span>
                        @endif
                        <br><span class="muted small">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm' }} · {{ $room->finished_at ? 'Đã kết thúc' : 'Đang mở' }}</span>
                    </div>
                </div>
                <span class="status-badge">PIN {{ $room->pin }}</span>
            </li>
        @empty
            <li class="empty-state">Chưa có phiên thi. Hãy bắt đầu từ <a href="{{ route('eduquiz.staff.questions') }}">ngân hàng câu hỏi</a>.</li>
        @endforelse
    </ul>
</section>
@endsection
