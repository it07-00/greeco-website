@extends('eduquiz.layout', ['title' => 'Điều chỉnh phòng thi · '.$room->title, 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <a class="back" href="{{ route('eduquiz.staff.rooms.show', $room) }}">← Quay lại phòng thi</a>
        <h1>Điều chỉnh thông tin phòng thi</h1>
        <div class="record-meta-row" style="margin-top: 8px;">
            <span class="meta-chip">PIN {{ $room->pin }}</span>
            <span class="meta-chip">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm bài' }}</span>
            <span class="meta-chip">{{ count($room->questions) }} câu hỏi</span>
            <span class="meta-chip">{{ $participantsCount }} học viên đã tham gia</span>
        </div>
    </div>
    <span class="status-badge {{ $room->finished_at ? 'is-ended' : '' }}">{{ $room->finished_at ? 'Đã kết thúc' : ($room->status === 'lobby' ? 'Phòng chờ' : 'Đang diễn ra') }}</span>
</header>

@if ($room->finished_at)
    <p class="notice">Phiên thi đã kết thúc. Bạn vẫn có thể cập nhật tên phòng, khóa đào tạo, tên và logo doanh nghiệp để đồng bộ báo cáo.</p>
@elseif (! $canEditStructure)
    <p class="notice">Phòng thi đã có học viên tham gia hoặc đã bắt đầu. Bạn vẫn có thể chỉnh sửa tên phòng, khóa đào tạo, doanh nghiệp, logo, yêu cầu mã mời{{ $room->mode === 'self' ? ', thời lượng và số lượt cho các lượt mới' : '' }}. Hình thức thi, bộ câu hỏi và mã PIN đã được khóa để bảo toàn bài làm.</p>
@endif

<form class="card stack" method="post" action="{{ route('eduquiz.staff.rooms.update', $room) }}" enctype="multipart/form-data" @if($canEditStructure) data-room-form @endif>
    @csrf

    <h2>Thông tin hiển thị</h2>
    <div class="field-grid">
        <label>Tên phòng thi
            <input type="text" name="title" value="{{ old('title', $room->title) }}" maxlength="255" required>
        </label>
        <label>Khóa đào tạo (tìm chọn hoặc nhập tên khóa mới)
            <input type="text" name="course_name" list="eduquiz-course-list" value="{{ old('course_name', $room->course_title) }}" placeholder="Để trống nếu không gắn khóa đào tạo..." maxlength="255" autocomplete="off">
            <datalist id="eduquiz-course-list">
                @foreach ($courses as $course)
                    <option value="{{ $course->title }}"></option>
                @endforeach
            </datalist>
        </label>
    </div>

    <fieldset class="stack">
        <legend>Tổ chức riêng cho doanh nghiệp (tùy chọn)</legend>
        <p class="muted small">Tên và logo doanh nghiệp hiển thị ở trang tham gia, màn hình phòng thi và báo cáo kết quả.</p>
        <div class="field-grid">
            <label>Tên công ty / doanh nghiệp
                <input type="text" name="company_name" value="{{ old('company_name', $room->company_name) }}" placeholder="Nhập tên đơn vị tham gia đào tạo..." maxlength="150">
            </label>
            <label>Logo công ty (PNG, JPG, WEBP · tối đa 2MB)
                <input type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
            </label>
        </div>
        @if ($room->company_logo)
            <div class="room-logo-preview">
                <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                <label class="checkbox">
                    <input type="checkbox" name="remove_company_logo" value="1" @checked(old('remove_company_logo'))>
                    <span>Xóa logo công ty hiện tại</span>
                </label>
            </div>
        @endif
    </fieldset>

    @if (! $room->finished_at)
        <fieldset class="stack">
            <legend>Cấu hình phiên thi & quyền truy cập</legend>
            @if ($canEditStructure)
                <div class="field-grid">
                    <label>Bộ đề câu hỏi
                        <select name="quiz_id">
                            @if (! $quizzes->contains('id', $room->quiz_id))
                                <option value="{{ $room->quiz_id }}" @selected(old('quiz_id', $room->quiz_id) == $room->quiz_id)>Bộ đề hiện tại ({{ count($room->questions) }} câu · đã lưu bản chụp)</option>
                            @endif
                            @foreach ($quizzes as $quiz)
                                <option value="{{ $quiz->id }}" @selected(old('quiz_id', $room->quiz_id) == $quiz->id)>{{ $quiz->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Hình thức
                        <select name="mode">
                            <option value="live" @selected(old('mode', $room->mode) === 'live')>Trực tiếp</option>
                            <option value="self" @selected(old('mode', $room->mode) === 'self')>Tự làm bài</option>
                        </select>
                    </label>
                </div>
                <div class="field-grid" data-self-settings>
                    <label>Thời lượng tự làm (phút)
                        <input type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', $room->duration_seconds > 0 ? (int) round($room->duration_seconds / 60) : 15) }}">
                    </label>
                    <label>Giới hạn số lượt tự làm
                        <input type="number" min="1" max="10" name="attempt_limit" value="{{ old('attempt_limit', max(1, (int) $room->attempt_limit)) }}">
                    </label>
                </div>
                @if ($sourceQuiz && $sourceQuiz->questions_count > 0)
                    <label class="checkbox">
                        <input type="checkbox" name="refresh_questions" value="1" @checked(old('refresh_questions'))>
                        <span>Đồng bộ lại danh sách câu hỏi mới nhất từ bộ đề đang chọn ({{ $sourceQuiz->questions_count }} câu hiện có)</span>
                    </label>
                @endif
                <label class="checkbox">
                    <input type="checkbox" name="regenerate_pin" value="1" @checked(old('regenerate_pin'))>
                    <span>Tạo mã PIN 8 số mới (mã QR và liên kết cũ sẽ không còn hiệu lực)</span>
                </label>
            @elseif ($room->mode === 'self')
                <div class="field-grid">
                    <label>Thời lượng tự làm (phút · áp dụng cho lượt mới)
                        <input type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', max(1, (int) round($room->duration_seconds / 60))) }}" required>
                    </label>
                    <label>Giới hạn số lượt tự làm (tối thiểu {{ max(1, $maxAttempt) }})
                        <input type="number" min="{{ max(1, $maxAttempt) }}" max="10" name="attempt_limit" value="{{ old('attempt_limit', $room->attempt_limit) }}" required>
                    </label>
                </div>
            @endif

            <input type="hidden" name="requires_invite_present" value="1">
            <label class="checkbox">
                <input type="checkbox" name="requires_invite" value="1" @checked(old('requires_invite', $room->requires_invite))>
                <span>Yêu cầu mã mời cá nhân cho học viên mới tham gia phiên này</span>
            </label>
        </fieldset>
    @endif

    <div class="actions">
        <button class="button primary" type="submit">Lưu thay đổi</button>
        <a class="button quiet" href="{{ route('eduquiz.staff.rooms.show', $room) }}">Hủy</a>
    </div>
</form>
@endsection
