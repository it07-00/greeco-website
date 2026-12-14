@extends('eduquiz.layout', ['title' => 'Phòng thi', 'staff' => true])

@section('content')
<header class="section-head"><div><p class="eyebrow">TỔ CHỨC ĐÀO TẠO</p><h1>Phòng thi</h1><p class="muted">Tạo phiên trực tiếp hoặc cấp liên kết cho học viên tự làm.</p></div></header>
<form class="card stack" method="post" action="{{ route('eduquiz.staff.rooms.create') }}" enctype="multipart/form-data" data-room-form>
    @csrf
    <h2>Tạo phiên thi</h2>
    <div class="field-grid">
        <label>Bộ đề
            <select name="quiz_id" required>
                <option value="">Chọn bộ đề</option>
                @foreach ($quizzes as $quiz)
                    <option value="{{ $quiz->id }}" @selected(old('quiz_id') == $quiz->id)>{{ $quiz->title }}</option>
                @endforeach
            </select>
        </label>
        <label>Hình thức
            <select name="mode">
                <option value="live" @selected(old('mode') === 'live')>Trực tiếp</option>
                <option value="self" @selected(old('mode') === 'self')>Tự làm bài</option>
            </select>
        </label>
    </div>
    <div class="field-grid" data-self-settings>
        <label>Thời lượng tự làm (phút)<input type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', 15) }}"></label>
        <label>Giới hạn số lượt tự làm<input type="number" min="1" max="10" name="attempt_limit" value="{{ old('attempt_limit', 1) }}"></label>
    </div>
    <fieldset class="stack">
        <legend>Tổ chức riêng cho doanh nghiệp (tùy chọn)</legend>
        <p class="muted small">Nếu bài kiểm tra dành riêng cho một công ty, nhập tên và tải lên logo để hiển thị cùng thương hiệu GREECO.</p>
        <div class="field-grid">
            <label>Tên công ty / doanh nghiệp
                <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="VD: Công ty TNHH ABC" maxlength="150">
            </label>
            <label>Logo công ty (PNG, JPG, WEBP · tối đa 2MB)
                <input type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
            </label>
        </div>
    </fieldset>
    <label class="checkbox"><input type="checkbox" name="requires_invite" value="1" @checked(old('requires_invite'))> Yêu cầu mã mời cá nhân cho phiên này</label>
    <div class="actions">
        @if ($quizzes->isNotEmpty())
            <button class="button primary">Tạo phiên thi</button>
        @else
            <a class="button primary" href="{{ route('eduquiz.staff.quizzes') }}">Chuẩn bị bộ đề có câu hỏi</a>
        @endif
    </div>
</form>
<section class="card">
    <h2>Các phiên đã tạo</h2>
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
                        <br><span class="muted small">PIN {{ $room->pin }} · {{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm' }}</span>
                    </div>
                </div>
                <div class="actions">
                    <span class="status-badge">{{ $room->finished_at ? 'Đã kết thúc' : 'Đang mở' }}</span>
                    <form method="post" action="{{ route('eduquiz.staff.rooms.delete', $room) }}"
                        data-confirm="Xóa phòng thi này? PIN và liên kết sẽ hết hiệu lực. Bài làm được chốt từ các đáp án đã lưu và vẫn xem được trong báo cáo.">
                        @csrf
                        @method('DELETE')
                        <button class="button danger">Xóa phòng thi</button>
                    </form>
                </div>
            </li>
        @empty
            <li>Chưa có phiên thi.</li>
        @endforelse
    </ul>
    @include('eduquiz.admin.pagination', ['page' => $rooms])
</section>
@if ($rooms->total())
    <details class="card">
        <summary>Xóa tất cả phòng thi</summary>
        <p>Xóa mọi phòng thi bạn có quyền quản lý, kể cả phòng đang mở. PIN và liên kết sẽ hết hiệu lực. Các lượt đang làm sẽ được chốt từ đáp án đã lưu; bài làm và điểm vẫn xem được trong báo cáo.</p>
        <form method="post" action="{{ route('eduquiz.staff.rooms.delete-all') }}" data-confirm="Bạn có chắc muốn xóa tất cả phòng thi trong phạm vi quản lý, kể cả phòng đang mở?">
            @csrf
            @method('DELETE')
            <button class="button danger">Xác nhận xóa tất cả phòng thi</button>
        </form>
    </details>
@endif
@endsection
