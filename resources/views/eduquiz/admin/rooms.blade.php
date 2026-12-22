@extends('eduquiz.layout', ['title' => 'Phòng thi', 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Phòng thi</h1>
        <p class="text-muted small mb-0">Tạo phiên trực tiếp hoặc cấp liên kết tự làm, điều chỉnh thông tin phòng thi và gắn logo công ty đối tác.</p>
    </div>
    @if ($rooms->total())
        <form method="post" action="{{ route('eduquiz.staff.rooms.delete-all') }}" class="m-0 flex-shrink-0"
            data-confirm="Bạn có chắc muốn xóa tất cả phòng thi trong phạm vi quản lý, kể cả phòng đang mở? PIN và liên kết sẽ hết hiệu lực; bài làm và điểm vẫn xem được trong báo cáo.">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" type="submit">Xóa tất cả phòng thi</button>
        </form>
    @endif
</header>

<details class="card shadow-sm border rounded-3 mb-3" @if ($rooms->isEmpty() || $selectedQuizId || $errors->any() || old('quiz_id')) open @endif>
    <summary class="card-header bg-white py-2 px-3 fw-bold">+ Tạo phiên thi mới</summary>
    <div class="card-body p-3">
        <form method="post" action="{{ route('eduquiz.staff.rooms.create') }}" enctype="multipart/form-data" data-room-form>
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Bộ đề <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="form-select" name="quiz_id" required>
                        <option value="">Chọn bộ đề</option>
                        @foreach ($quizzes as $quiz)
                            <option value="{{ $quiz->id }}" @selected(old('quiz_id', $selectedQuizId) == $quiz->id)>{{ $quiz->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Hình thức</label>
                    <select class="form-select" name="mode">
                        <option value="live" @selected(old('mode') === 'live')>Trực tiếp (Giảng viên điều khiển)</option>
                        <option value="self" @selected(old('mode') === 'self')>Tự làm bài (Cấp link cho học viên)</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Tên phòng thi (tùy chọn)</label>
                    <input class="form-control" type="text" name="title" value="{{ old('title') }}" placeholder="Để trống để lấy theo tên bộ đề..." maxlength="255">
                </div>
            </div>

            <div class="row g-3 mb-3" data-self-settings>
                <div class="col-12 col-sm-6">
                    <label class="form-label small fw-bold mb-1">Thời lượng tự làm (phút)</label>
                    <input class="form-control" type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', 15) }}">
                </div>
                <div class="col-12 col-sm-6">
                    <label class="form-label small fw-bold mb-1">Giới hạn số lượt tự làm</label>
                    <input class="form-control" type="number" min="1" max="10" name="attempt_limit" value="{{ old('attempt_limit', 1) }}">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Khóa đào tạo (tùy chọn · tìm chọn hoặc nhập mới)</label>
                    <input class="form-control" type="text" name="course_name" list="eduquiz-room-course-list" value="{{ old('course_name') }}" placeholder="Để trống để lấy theo khóa của bộ đề..." maxlength="255" autocomplete="off">
                    <datalist id="eduquiz-room-course-list">
                        @foreach ($courses as $course)
                            <option value="{{ $course->title }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Tên công ty / doanh nghiệp đối tác (tùy chọn)</label>
                    <input class="form-control" type="text" name="company_name" value="{{ old('company_name') }}" placeholder="Nhập tên đơn vị tham gia đào tạo..." maxlength="150">
                </div>
            </div>

            <div class="row g-3 align-items-end mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-bold mb-1">Logo công ty đối tác (PNG, JPG, WEBP · tối đa 2MB)</label>
                    <input class="form-control" type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-check m-0 py-2 d-inline-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" name="requires_invite" value="1" @checked(old('requires_invite'))>
                        <span class="form-check-label small fw-bold">Yêu cầu mã mời cá nhân cho phiên này</span>
                    </label>
                </div>
            </div>

            <div>
                @if ($quizzes->isNotEmpty())
                    <button class="btn btn-success" type="submit">Tạo phiên thi</button>
                @else
                    <a class="btn btn-success" href="{{ route('eduquiz.staff.quizzes') }}">Chuẩn bị bộ đề có câu hỏi</a>
                @endif
            </div>
        </form>
    </div>
</details>

<section class="card shadow-sm border rounded-3" data-bulk-scope="phòng thi">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Các phiên đã tạo ({{ $rooms->total() }})</h2>
    </div>
    <div class="card-body p-3">
        <form method="get" class="row g-2 align-items-end mb-3">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-bold mb-1">Tìm phòng thi</label>
                <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Tên phòng, mã PIN, công ty hoặc khóa..." maxlength="150">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Hình thức</label>
                <select class="form-select" name="mode">
                    <option value="">Tất cả</option>
                    <option value="live" @selected(request('mode') === 'live')>Trực tiếp</option>
                    <option value="self" @selected(request('mode') === 'self')>Tự làm</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Trạng thái</label>
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    <option value="open" @selected(request('status') === 'open')>Đang mở</option>
                    <option value="finished" @selected(request('status') === 'finished')>Đã kết thúc</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button class="btn btn-success flex-grow-1" type="submit">Lọc</button>
                @if (request()->hasAny(['q', 'mode', 'status']) && (request('q') || request('mode') || request('status')))
                    <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.rooms') }}">Xóa lọc</a>
                @endif
            </div>
        </form>

        @if ($rooms->isNotEmpty())
            <div class="p-2 px-3 mb-3 bg-light border rounded-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 bulk-bar" data-bulk-bar>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <label class="form-check m-0 d-inline-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" data-bulk-all>
                        <span class="form-check-label small fw-bold">Chọn tất cả trang này ({{ $rooms->count() }})</span>
                    </label>
                    <span class="badge bg-primary" data-bulk-count>Đã chọn 0</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk-clear hidden>Bỏ chọn</button>
                    <form method="post" action="{{ route('eduquiz.staff.rooms.bulk-finish') }}" class="m-0 flex-grow-1 flex-sm-grow-0" data-bulk-extra-form
                        data-confirm-title="Kết thúc phiên thi hàng loạt"
                        data-confirm-button="Kết thúc đã chọn"
                        data-confirm-template="Kết thúc {count} phiên thi đã chọn và chốt điểm các bài đang làm?">
                        @csrf
                        <div data-bulk-extra-inputs></div>
                        <button type="submit" class="btn btn-sm btn-outline-secondary w-100" data-bulk-extra-submit disabled>Kết thúc phiên đã chọn</button>
                    </form>
                    <form method="post" action="{{ route('eduquiz.staff.rooms.bulk-delete') }}" class="m-0 flex-grow-1 flex-sm-grow-0" data-bulk-form
                        data-confirm-template="Xóa {count} phòng thi đã chọn? PIN và liên kết sẽ hết hiệu lực; bài làm và điểm vẫn xem được trong báo cáo.">
                        @csrf
                        @method('DELETE')
                        <div data-bulk-inputs></div>
                        <button type="submit" class="btn btn-sm btn-danger w-100" data-bulk-submit disabled>Xóa đã chọn</button>
                    </form>
                </div>
            </div>
        @endif

        <ul class="list-group">
            @forelse ($rooms as $room)
                <li class="list-group-item p-3" data-bulk-row>
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-xl-7">
                            <div class="d-flex align-items-start gap-2">
                                <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" value="{{ $room->id }}" data-bulk-item aria-label="Chọn phòng {{ $room->title }}">
                                <div class="min-w-0 flex-grow-1">
                                    @if ($room->company_logo)
                                        <img class="room-list-logo mb-2" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                                    @endif
                                    <a class="d-block fw-bold text-dark text-decoration-none mb-2 text-break" href="{{ route('eduquiz.staff.rooms.show', $room) }}">{{ $room->title }}</a>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <span class="badge {{ $room->finished_at ? 'bg-secondary' : 'bg-success' }}">{{ $room->finished_at ? 'Đã kết thúc' : 'Đang mở' }}</span>
                                        <span class="badge bg-light text-dark border">PIN {{ $room->pin }}</span>
                                        <span class="badge bg-light text-dark border">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm ('.max(1, (int) round($room->duration_seconds / 60)).'p · '.$room->attempt_limit.' lượt)' }}</span>
                                        <span class="badge bg-light text-dark border">{{ count($room->questions) }} câu</span>
                                        <span class="badge bg-light text-dark border">{{ $room->participants_count ?? 0 }} học viên</span>
                                        @if ($room->company_name)
                                            <span class="badge bg-success-soft text-success border text-wrap text-start">{{ $room->company_name }}</span>
                                        @endif
                                        @if ($room->course_title)
                                            <span class="badge bg-light text-dark border text-wrap text-start">{{ Str::limit($room->course_title, 45) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-xl-5">
                            <div class="d-flex flex-wrap align-items-center justify-content-xl-end gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="{{ route('eduquiz.room', $room->pin) }}">Sao chép link</button>
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">Kết quả</a>
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.rooms.edit', $room) }}">Chỉnh sửa</a>
                                @unless ($room->finished_at)
                                    <form method="post" action="{{ route('eduquiz.staff.rooms.finish', $room) }}" class="m-0"
                                        data-confirm="Kết thúc phiên thi này và chốt điểm cho tất cả học viên đang làm bài?">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Kết thúc phiên</button>
                                    </form>
                                @endunless
                                <form method="post" action="{{ route('eduquiz.staff.rooms.copy', $room) }}" class="m-0">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Nhân bản</button>
                                </form>
                                <form method="post" action="{{ route('eduquiz.staff.rooms.delete', $room) }}" class="m-0"
                                    data-confirm="Xóa phòng thi này? PIN và liên kết sẽ hết hiệu lực. Bài làm được chốt từ các đáp án đã lưu và vẫn xem được trong báo cáo.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa phòng thi</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </li>
            @empty
                <li class="list-group-item p-4 text-center text-muted">
                    Chưa có phiên thi nào phù hợp.
                </li>
            @endforelse
        </ul>
        @include('eduquiz.admin.pagination', ['page' => $rooms])
    </div>
</section>
@endsection
