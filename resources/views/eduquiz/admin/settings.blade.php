@extends('eduquiz.layout', ['title' => 'Cài đặt', 'staff' => true])

@section('content')
<header class="section-head"><div><p class="eyebrow">QUẢN TRỊ EDUQUIZ</p><h1>Cài đặt</h1></div></header>
<form class="card stack" method="post" action="{{ route('eduquiz.staff.settings.save') }}">
    @csrf
    <h2>Lưu giữ & thỏa thuận chia sẻ dữ liệu cá nhân</h2>
    <label>Số ngày lưu giữ kể từ khi phiên kết thúc
        <input name="retention_days" type="number" min="1" max="3650" value="{{ old('retention_days', $retentionDays) }}" required>
    </label>
    <p class="muted small">Khi hết hạn, tác vụ định kỳ xóa tên, email, số điện thoại, chức vụ, công ty và mã mời. Điểm và đáp án được giữ ở dạng ẩn danh. Quản trị viên có thể ẩn danh sớm tại trang phiên đã kết thúc.</p>
    <label>Nội dung thỏa thuận chia sẻ dữ liệu cá nhân (để trống để dùng mẫu mặc định)
        <textarea name="privacy_agreement" rows="7" maxlength="5000" placeholder="Để trống để sử dụng nội dung thỏa thuận mặc định của GREECO...">{{ old('privacy_agreement', $privacyAgreement) }}</textarea>
    </label>
    <p class="muted small">Hỗ trợ biến tự động: <code>{retention_days}</code> (số ngày lưu giữ) và <code>{company_name}</code> (tên doanh nghiệp nếu phiên tổ chức riêng).</p>
    <details>
        <summary class="small">Xem trước nội dung mặc định hiện tại</summary>
        <div class="agreement-body" style="margin-top: 10px;">{{ $defaultAgreement }}</div>
    </details>
    <div class="actions"><button class="button primary">Lưu cài đặt</button></div>
</form>

<section class="card stack">
    <div>
        <h2>Tài khoản giảng viên</h2>
        <p class="muted">Giảng viên đăng nhập qua <a href="{{ route('filament.instructor.auth.login') }}">cổng giảng viên</a> và chỉ quản lý câu hỏi, bộ đề, phòng thi do mình tạo.</p>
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
                <div>
                    <strong>{{ $user->name }}</strong>
                    <br><span class="muted small">{{ $user->email }}</span>
                </div>
                <form method="post" action="{{ route('eduquiz.staff.instructors.delete', $user->id) }}"
                    data-confirm="Xóa tài khoản giảng viên {{ $user->name }}? Chỉ xóa được nếu giảng viên chưa có câu hỏi, bộ đề hoặc phòng thi.">
                    @csrf
                    @method('DELETE')
                    <button class="button danger sm" type="submit">Xóa tài khoản</button>
                </form>
            </li>
        @empty
            <li class="empty-state">Chưa có tài khoản giảng viên.</li>
        @endforelse
    </ul>
</section>
@endsection
