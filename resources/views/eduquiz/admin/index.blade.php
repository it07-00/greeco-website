@extends('eduquiz.layout', ['title' => 'Quản lý trắc nghiệm', 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Tổng quan quản lý trắc nghiệm</h1>
        <p class="text-muted small mb-0">Quản lý ngân hàng câu hỏi, bộ đề, phòng kiểm tra trực tuyến và báo cáo kết quả đào tạo.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.questions.edit') }}">+ Thêm câu hỏi</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.quizzes.edit') }}">+ Tạo bộ đề</a>
        <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.rooms') }}">+ Tạo phiên thi</a>
    </div>
</header>

<div class="row row-cols-2 row-cols-lg-4 g-2 g-md-3 mb-3">
    @foreach ($stats as $stat)
        <div class="col">
            <a class="card h-100 shadow-sm border rounded-3 text-decoration-none text-dark metric-link" href="{{ $stat['href'] }}">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <span class="text-muted small fw-bold text-uppercase">{{ $stat['label'] }}</span>
                    <strong class="fs-3 fw-bold my-1 text-dark">{{ $stat['value'] }}</strong>
                    <span class="text-muted small">{{ $stat['sub'] }}</span>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-2 g-md-3 mb-3">
    <div class="col">
        <a class="card h-100 shadow-sm border rounded-3 text-decoration-none text-dark metric-link" href="{{ route('eduquiz.staff.questions') }}">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="quick-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h10"/></svg>
                    </span>
                    <strong class="text-dark">Ngân hàng câu hỏi</strong>
                </div>
                <p class="text-muted small mb-0">Soạn mới, nhập hàng loạt từ Excel/CSV, gắn bộ đề hoặc nhân bản nhanh.</p>
            </div>
        </a>
    </div>
    <div class="col">
        <a class="card h-100 shadow-sm border rounded-3 text-decoration-none text-dark metric-link" href="{{ route('eduquiz.staff.quizzes') }}">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="quick-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                    </span>
                    <strong class="text-dark">Bộ đề & Khóa đào tạo</strong>
                </div>
                <p class="text-muted small mb-0">Tổ chức bộ câu hỏi theo chủ đề, sắp xếp thứ tự và gán vào khóa học.</p>
            </div>
        </a>
    </div>
    <div class="col">
        <a class="card h-100 shadow-sm border rounded-3 text-decoration-none text-dark metric-link" href="{{ route('eduquiz.staff.rooms') }}">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="quick-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/></svg>
                    </span>
                    <strong class="text-dark">Phòng thi & Đồng thương hiệu</strong>
                </div>
                <p class="text-muted small mb-0">Mở phiên Trực tiếp hoặc Tự làm, gắn logo đối tác, cấp mã PIN & QR.</p>
            </div>
        </a>
    </div>
    <div class="col">
        <a class="card h-100 shadow-sm border rounded-3 text-decoration-none text-dark metric-link" href="{{ route('eduquiz.staff.results') }}">
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="quick-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg>
                    </span>
                    <strong class="text-dark">Kết quả & Phổ điểm</strong>
                </div>
                <p class="text-muted small mb-0">Phân tích phổ điểm, tỉ lệ đúng từng câu và xuất báo cáo Excel / PDF.</p>
            </div>
        </a>
    </div>
</div>

<section class="card shadow-sm border rounded-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">Phiên thi gần đây</h2>
            <p class="text-muted small mb-0">Truy cập nhanh màn hình điều khiển, sao chép liên kết học viên hoặc xem báo cáo.</p>
        </div>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.rooms') }}">Xem tất cả phiên →</a>
    </div>
    <ul class="list-group list-group-flush">
        @forelse ($rooms as $room)
            <li class="list-group-item p-3">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                    <div class="min-w-0">
                        @if ($room->company_logo)
                            <img class="room-list-logo mb-2" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                        @endif
                        <a class="d-block fw-bold text-dark text-decoration-none mb-2" href="{{ route('eduquiz.staff.rooms.show', $room) }}">{{ $room->title }}</a>
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <span class="badge {{ $room->finished_at ? 'bg-secondary' : 'bg-success' }}">{{ $room->finished_at ? 'Đã kết thúc' : 'Đang mở' }}</span>
                            <span class="badge bg-light text-dark border">PIN {{ $room->pin }}</span>
                            <span class="badge bg-light text-dark border">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm' }}</span>
                            <span class="badge bg-light text-dark border">{{ count($room->questions) }} câu</span>
                            <span class="badge bg-light text-dark border">{{ $room->participants_count ?? 0 }} học viên</span>
                            @if ($room->company_name)
                                <span class="badge bg-success-soft text-success border text-wrap text-start">{{ $room->company_name }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="{{ route('eduquiz.room', $room->pin) }}">Sao chép link</button>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">Kết quả</a>
                        <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.rooms.show', $room) }}">Mở phòng</a>
                    </div>
                </div>
            </li>
        @empty
            <li class="list-group-item p-4 text-center text-muted">
                Chưa có phiên thi nào. Hãy bắt đầu từ <a href="{{ route('eduquiz.staff.questions') }}">ngân hàng câu hỏi</a>.
            </li>
        @endforelse
    </ul>
</section>
@endsection
