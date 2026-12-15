@extends('eduquiz.layout', ['title' => 'Cài đặt', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <h1>Cài đặt hệ thống EduQuiz</h1>
        <p class="muted">Quản lý thời hạn lưu giữ dữ liệu cá nhân, mẫu thỏa thuận học viên và danh sách tài khoản giảng viên.</p>
    </div>
</header>

<form class="card stack" method="post" action="{{ route('eduquiz.staff.settings.save') }}">
    @csrf
    <div class="card-header" style="margin-bottom: 0;">
        <div>
            <h2>Lưu giữ & Thỏa thuận chia sẻ dữ liệu cá nhân</h2>
            <p class="muted small">Khi hết hạn lưu giữ, hệ thống tự động ẩn danh tên, liên hệ, chức vụ và mã mời; điểm số và đáp án vẫn được giữ phục vụ thống kê.</p>
        </div>
    </div>

    <div class="field-grid">
        <label>Số ngày lưu giữ kể từ khi phiên kết thúc
            <input name="retention_days" type="number" min="1" max="3650" value="{{ old('retention_days', $retentionDays) }}" required>
        </label>
        <div class="settings-vars-box">
            <strong>Biến tự động trong nội dung tùy chỉnh</strong>
            <p class="small"><code>{retention_days}</code>: số ngày lưu giữ · <code>{company_name}</code>: tên doanh nghiệp đối tác của phiên thi.</p>
        </div>
    </div>

    <label>Nội dung thỏa thuận tùy chỉnh (để trống để sử dụng mẫu mặc định của GREECO)
        <textarea name="privacy_agreement" rows="6" maxlength="5000" placeholder="Để trống để sử dụng nội dung thỏa thuận mặc định chuẩn của GREECO...">{{ old('privacy_agreement', $privacyAgreement) }}</textarea>
    </label>

    @php
        $defaultLines = array_values(array_filter(
            array_map('trim', preg_split('/\R+/u', (string) $defaultAgreement) ?: []),
            fn ($line) => $line !== ''
        ));
    @endphp
    <details class="course-edit-details">
        <summary>Xem trước mẫu thỏa thuận mặc định hiện tại</summary>
        <div class="agreement-body" style="margin-top: 10px;">
            <div class="agreement-clauses">
                @foreach ($defaultLines as $line)
                    @if (preg_match('/^(\d+)\.\s*([^:]+:)\s*(.+)$/u', $line, $m))
                        <div class="agreement-item">
                            <span class="agreement-num" aria-hidden="true">{{ $m[1] }}</span>
                            <p class="agreement-text"><strong>{{ $m[2] }}</strong> {{ $m[3] }}</p>
                        </div>
                    @else
                        <p class="agreement-text">{{ $line }}</p>
                    @endif
                @endforeach
            </div>
        </div>
    </details>

    <div class="actions"><button class="button primary" type="submit">Lưu cài đặt</button></div>
</form>

<section class="card stack">
    <div class="card-header" style="margin-bottom: 0;">
        <div>
            <h2>Tài khoản giảng viên ({{ $instructors->count() }})</h2>
            <p class="muted small">Giảng viên đăng nhập qua <a href="{{ route('filament.instructor.auth.login') }}">cổng giảng viên</a> và chỉ quản lý câu hỏi, bộ đề, phòng thi do mình tạo.</p>
        </div>
    </div>

    <form class="stack" method="post" action="{{ route('eduquiz.staff.instructors.store') }}">
        @csrf
        <div class="field-grid three">
            <label>Họ và tên giảng viên
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Nguyễn Văn B" maxlength="255" required>
            </label>
            <label>Email đăng nhập
                <input type="email" name="email" value="{{ old('email') }}" placeholder="giangvien@greeco.vn" maxlength="255" required>
            </label>
            <label>Mật khẩu (tối thiểu 12 ký tự)
                <input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
            </label>
        </div>
        <div class="actions">
            <button class="button primary" type="submit">+ Tạo tài khoản giảng viên</button>
        </div>
    </form>

    <ul class="record-list">
        @forelse ($instructors as $user)
            <li>
                <div class="record-body">
                    <strong class="record-title">{{ $user->name }}</strong>
                    <div class="record-meta-row">
                        <span class="meta-chip">{{ $user->email }}</span>
                        <span class="meta-chip">{{ $user->questions_count ?? 0 }} câu hỏi</span>
                        <span class="meta-chip">{{ $user->quizzes_count ?? 0 }} bộ đề</span>
                        <span class="meta-chip">{{ $user->rooms_count ?? 0 }} phòng thi</span>
                    </div>
                </div>
                <form method="post" action="{{ route('eduquiz.staff.instructors.delete', $user->id) }}"
                    data-confirm="Xóa tài khoản giảng viên {{ $user->name }}? Chỉ xóa được nếu giảng viên chưa có câu hỏi, bộ đề hoặc phòng thi.">
                    @csrf
                    @method('DELETE')
                    <button class="button danger-outline sm" type="submit">Xóa tài khoản</button>
                </form>
            </li>
        @empty
            <li class="empty-state">Chưa có tài khoản giảng viên nào.</li>
        @endforelse
    </ul>
</section>
@endsection
