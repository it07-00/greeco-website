@extends('eduquiz.layout', ['title' => 'Cài đặt', 'staff' => true])

@section('content')
<header class="mb-3">
    <h1 class="h4 fw-bold mb-1">Cài đặt hệ thống EduQuiz</h1>
    <p class="text-muted small mb-0">Quản lý thời hạn lưu giữ dữ liệu cá nhân, mẫu thỏa thuận học viên và danh sách tài khoản giảng viên.</p>
</header>

<form class="card shadow-sm border rounded-3 mb-3" method="post" action="{{ route('eduquiz.staff.settings.save') }}">
    @csrf
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-1">Lưu giữ & Thỏa thuận chia sẻ dữ liệu cá nhân</h2>
        <p class="text-muted small mb-0">Khi hết hạn lưu giữ, hệ thống tự động ẩn danh tên, liên hệ, chức vụ và mã mời; điểm số và đáp án vẫn được giữ phục vụ thống kê.</p>
    </div>
    <div class="card-body p-3 d-flex flex-column gap-3">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-bold mb-1">Số ngày lưu giữ kể từ khi phiên kết thúc</label>
                <input class="form-control" name="retention_days" type="number" min="1" max="3650" value="{{ old('retention_days', $retentionDays) }}" required>
            </div>
            <div class="col-12 col-md-6">
                <div class="p-2 px-3 bg-light border rounded-3 h-100 d-flex flex-column justify-content-center">
                    <strong class="small d-block mb-1">Biến tự động trong nội dung tùy chỉnh</strong>
                    <p class="small text-muted mb-0"><code>{retention_days}</code>: số ngày lưu giữ · <code>{company_name}</code>: tên doanh nghiệp đối tác của phiên thi.</p>
                </div>
            </div>
        </div>

        <div>
            <label class="form-label small fw-bold mb-1">Nội dung thỏa thuận tùy chỉnh (để trống để sử dụng mẫu mặc định của GREECO)</label>
            <textarea class="form-control" name="privacy_agreement" rows="6" maxlength="5000" placeholder="Để trống để sử dụng nội dung thỏa thuận mặc định chuẩn của GREECO...">{{ old('privacy_agreement', $privacyAgreement) }}</textarea>
        </div>

        @php
            $defaultLines = array_values(array_filter(
                array_map('trim', preg_split('/\R+/u', (string) $defaultAgreement) ?: []),
                fn ($line) => $line !== ''
            ));
        @endphp
        <details class="p-2 px-3 bg-light border rounded-3">
            <summary class="small fw-bold">Xem trước mẫu thỏa thuận mặc định hiện tại</summary>
            <div class="agreement-body bg-white border rounded-3 p-2 px-3 mt-2 small">
                @foreach ($defaultLines as $line)
                    @if (preg_match('/^(\d+)\.\s*([^:]+:)\s*(.+)$/u', $line, $m))
                        <div class="d-flex align-items-start gap-2 py-1 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <span class="badge bg-success flex-shrink-0 mt-1">{{ $m[1] }}</span>
                            <p class="mb-0"><strong>{{ $m[2] }}</strong> {{ $m[3] }}</p>
                        </div>
                    @else
                        <p class="mb-1">{{ $line }}</p>
                    @endif
                @endforeach
            </div>
        </details>

        <div>
            <button class="btn btn-success px-4" type="submit">Lưu cài đặt</button>
        </div>
    </div>
</form>

<section class="card shadow-sm border rounded-3">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-1">Tài khoản giảng viên ({{ $instructors->count() }})</h2>
        <p class="text-muted small mb-0">Giảng viên đăng nhập qua <a href="{{ route('filament.instructor.auth.login') }}">cổng giảng viên</a> và chỉ quản lý câu hỏi, bộ đề, phòng thi do mình tạo.</p>
    </div>
    <div class="card-body p-3">
        <form class="mb-3 pb-3 border-bottom" method="post" action="{{ route('eduquiz.staff.instructors.store') }}">
            @csrf
            <div class="row g-2 mb-2">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Họ và tên giảng viên</label>
                    <input class="form-control" type="text" name="name" value="{{ old('name') }}" placeholder="Nguyễn Văn B" maxlength="255" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Email đăng nhập</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="giangvien@greeco.vn" maxlength="255" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Mật khẩu (tối thiểu 12 ký tự)</label>
                    <input class="form-control" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                </div>
            </div>
            <button class="btn btn-sm btn-success" type="submit">+ Tạo tài khoản giảng viên</button>
        </form>

        <ul class="list-group">
            @forelse ($instructors as $user)
                <li class="list-group-item p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <strong class="d-block mb-1">{{ $user->name }}</strong>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-light text-dark border text-break">{{ $user->email }}</span>
                            <span class="badge bg-light text-dark border">{{ $user->questions_count ?? 0 }} câu hỏi</span>
                            <span class="badge bg-light text-dark border">{{ $user->quizzes_count ?? 0 }} bộ đề</span>
                            <span class="badge bg-light text-dark border">{{ $user->rooms_count ?? 0 }} phòng thi</span>
                        </div>
                    </div>
                    <form method="post" action="{{ route('eduquiz.staff.instructors.delete', $user->id) }}" class="m-0 flex-shrink-0"
                        data-confirm="Xóa tài khoản giảng viên {{ $user->name }}? Chỉ xóa được nếu giảng viên chưa có câu hỏi, bộ đề hoặc phòng thi.">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger w-100" type="submit">Xóa tài khoản</button>
                    </form>
                </li>
            @empty
                <li class="list-group-item p-4 text-center text-muted">Chưa có tài khoản giảng viên nào.</li>
            @endforelse
        </ul>
    </div>
</section>
@endsection
