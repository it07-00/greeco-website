@extends('eduquiz.layout', ['title' => 'Điều chỉnh phòng thi · '.$room->title, 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2 mb-3">
    <div>
        <a class="btn btn-sm btn-light border mb-2" href="{{ route('eduquiz.staff.rooms.show', $room) }}">← Quay lại phòng thi</a>
        <h1 class="h4 fw-bold mb-2">Điều chỉnh thông tin phòng thi</h1>
        <div class="d-flex flex-wrap gap-1">
            <span class="badge bg-light text-dark border">PIN {{ $room->pin }}</span>
            <span class="badge bg-light text-dark border">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm bài' }}</span>
            <span class="badge bg-light text-dark border">{{ count($room->questions) }} câu hỏi</span>
            <span class="badge bg-light text-dark border">{{ $participantsCount }} học viên đã tham gia</span>
        </div>
    </div>
    <span class="badge {{ $room->finished_at ? 'bg-secondary' : 'bg-success' }} py-2 px-3 align-self-start">
        {{ $room->finished_at ? 'Đã kết thúc' : ($room->status === 'lobby' ? 'Phòng chờ' : 'Đang diễn ra') }}
    </span>
</header>

@if ($room->finished_at)
    <div class="alert alert-info py-2 px-3 mb-3 small">Phiên thi đã kết thúc. Bạn vẫn có thể cập nhật tên phòng, khóa đào tạo, tên và logo doanh nghiệp để đồng bộ báo cáo.</div>
@elseif (! $canEditStructure)
    <div class="alert alert-info py-2 px-3 mb-3 small">Phòng thi đã có học viên tham gia hoặc đã bắt đầu. Bạn vẫn có thể chỉnh sửa tên phòng, khóa đào tạo, doanh nghiệp, logo, yêu cầu mã mời{{ $room->mode === 'self' ? ', thời lượng và số lượt cho các lượt mới' : '' }}. Hình thức thi, bộ câu hỏi và mã PIN đã được khóa để bảo toàn bài làm.</div>
@endif

<form class="card shadow-sm border rounded-3" method="post" action="{{ route('eduquiz.staff.rooms.update', $room) }}" enctype="multipart/form-data" @if($canEditStructure) data-room-form @endif>
    @csrf
    <div class="card-body p-3 p-md-4 d-flex flex-column gap-3">
        <div>
            <h2 class="h6 fw-bold mb-2">Thông tin hiển thị</h2>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Tên phòng thi</label>
                    <input class="form-control" type="text" name="title" value="{{ old('title', $room->title) }}" maxlength="255" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Khóa đào tạo (tìm chọn hoặc nhập tên khóa mới)</label>
                    <input class="form-control" type="text" name="course_name" list="eduquiz-course-list" value="{{ old('course_name', $room->course_title) }}" placeholder="Để trống nếu không gắn khóa đào tạo..." maxlength="255" autocomplete="off">
                    <datalist id="eduquiz-course-list">
                        @foreach ($courses as $course)
                            <option value="{{ $course->title }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
        </div>

        <div class="p-3 bg-light border rounded-3">
            <div class="fw-bold mb-1">Tổ chức riêng cho doanh nghiệp (tùy chọn)</div>
            <p class="text-muted small mb-3">Tên và logo doanh nghiệp hiển thị ở trang tham gia, màn hình phòng thi và báo cáo kết quả.</p>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Tên công ty / doanh nghiệp</label>
                    <input class="form-control" type="text" name="company_name" value="{{ old('company_name', $room->company_name) }}" placeholder="Nhập tên đơn vị tham gia đào tạo..." maxlength="150">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Logo công ty (PNG, JPG, WEBP · tối đa 2MB)</label>
                    <input class="form-control" type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                </div>
            </div>
            @if ($room->company_logo)
                <div class="mt-3 p-2 px-3 bg-white border rounded-3 d-flex flex-wrap align-items-center gap-3">
                    <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                    <label class="form-check m-0 d-inline-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" name="remove_company_logo" value="1" @checked(old('remove_company_logo'))>
                        <span class="form-check-label small fw-bold text-danger">Xóa logo công ty hiện tại</span>
                    </label>
                </div>
            @endif
        </div>

        @if (! $room->finished_at)
            <div class="p-3 bg-light border rounded-3 d-flex flex-column gap-3">
                <div class="fw-bold">Cấu hình phiên thi & quyền truy cập</div>
                @if ($canEditStructure)
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold mb-1">Bộ đề câu hỏi</label>
                            <select class="form-select" name="quiz_id">
                                @if (! $quizzes->contains('id', $room->quiz_id))
                                    <option value="{{ $room->quiz_id }}" @selected(old('quiz_id', $room->quiz_id) == $room->quiz_id)>Bộ đề hiện tại ({{ count($room->questions) }} câu · đã lưu bản chụp)</option>
                                @endif
                                @foreach ($quizzes as $quiz)
                                    <option value="{{ $quiz->id }}" @selected(old('quiz_id', $room->quiz_id) == $quiz->id)>{{ $quiz->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-bold mb-1">Hình thức</label>
                            <select class="form-select" name="mode">
                                <option value="live" @selected(old('mode', $room->mode) === 'live')>Trực tiếp</option>
                                <option value="self" @selected(old('mode', $room->mode) === 'self')>Tự làm bài</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3" data-self-settings>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold mb-1">Thời lượng tự làm (phút)</label>
                            <input class="form-control" type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', $room->duration_seconds > 0 ? (int) round($room->duration_seconds / 60) : 15) }}">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold mb-1">Giới hạn số lượt tự làm</label>
                            <input class="form-control" type="number" min="1" max="10" name="attempt_limit" value="{{ old('attempt_limit', max(1, (int) $room->attempt_limit)) }}">
                        </div>
                    </div>
                    @if ($sourceQuiz && $sourceQuiz->questions_count > 0)
                        <label class="form-check m-0 d-inline-flex align-items-start gap-2">
                            <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" name="refresh_questions" value="1" @checked(old('refresh_questions'))>
                            <span class="form-check-label small">Đồng bộ lại danh sách câu hỏi mới nhất từ bộ đề đang chọn ({{ $sourceQuiz->questions_count }} câu hiện có)</span>
                        </label>
                    @endif
                    <label class="form-check m-0 d-inline-flex align-items-start gap-2">
                        <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" name="regenerate_pin" value="1" @checked(old('regenerate_pin'))>
                        <span class="form-check-label small">Tạo mã PIN 8 số mới (mã QR và liên kết cũ sẽ không còn hiệu lực)</span>
                    </label>
                @elseif ($room->mode === 'self')
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold mb-1">Thời lượng tự làm (phút · áp dụng cho lượt mới)</label>
                            <input class="form-control" type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', max(1, (int) round($room->duration_seconds / 60))) }}" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold mb-1">Giới hạn số lượt tự làm (tối thiểu {{ max(1, $maxAttempt) }})</label>
                            <input class="form-control" type="number" min="{{ max(1, $maxAttempt) }}" max="10" name="attempt_limit" value="{{ old('attempt_limit', $room->attempt_limit) }}" required>
                        </div>
                    </div>
                @endif

                <input type="hidden" name="requires_invite_present" value="1">
                <label class="form-check m-0 d-inline-flex align-items-start gap-2">
                    <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" name="requires_invite" value="1" @checked(old('requires_invite', $room->requires_invite))>
                    <span class="form-check-label small">Yêu cầu mã mời cá nhân cho học viên mới tham gia phiên này</span>
                </label>
            </div>
        @endif

        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-success px-4" type="submit">Lưu thay đổi</button>
            <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.rooms.show', $room) }}">Hủy</a>
        </div>
    </div>
</form>
@endsection
