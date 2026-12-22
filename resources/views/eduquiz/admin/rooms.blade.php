@extends('eduquiz.layout', ['title' => 'Phòng thi', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <h1>Phòng thi</h1>
        <p class="muted">Tạo phiên trực tiếp hoặc cấp liên kết tự làm, điều chỉnh thông tin phòng thi và gắn logo công ty đối tác.</p>
    </div>
    @if ($rooms->total())
        <form method="post" action="{{ route('eduquiz.staff.rooms.delete-all') }}"
            data-confirm="Bạn có chắc muốn xóa tất cả phòng thi trong phạm vi quản lý, kể cả phòng đang mở? PIN và liên kết sẽ hết hiệu lực; bài làm và điểm vẫn xem được trong báo cáo.">
            @csrf
            @method('DELETE')
            <button class="button danger-outline" type="submit">Xóa tất cả phòng thi</button>
        </form>
    @endif
</header>

<details class="card" @if ($rooms->isEmpty() || $selectedQuizId || $errors->any() || old('quiz_id')) open @endif>
    <summary>+ Tạo phiên thi mới</summary>
    <form class="stack" style="margin-top: 4px;" method="post" action="{{ route('eduquiz.staff.rooms.create') }}" enctype="multipart/form-data" data-room-form>
        @csrf
        <div class="field-grid three">
            <label>Bộ đề <span class="req-mark" aria-hidden="true">*</span>
                <select name="quiz_id" required>
                    <option value="">Chọn bộ đề</option>
                    @foreach ($quizzes as $quiz)
                        <option value="{{ $quiz->id }}" @selected(old('quiz_id', $selectedQuizId) == $quiz->id)>{{ $quiz->title }}</option>
                    @endforeach
                </select>
            </label>
            <label>Hình thức
                <select name="mode">
                    <option value="live" @selected(old('mode') === 'live')>Trực tiếp (Giảng viên điều khiển)</option>
                    <option value="self" @selected(old('mode') === 'self')>Tự làm bài (Cấp link cho học viên)</option>
                </select>
            </label>
            <label>Tên phòng thi (tùy chọn)
                <input type="text" name="title" value="{{ old('title') }}" placeholder="Để trống để lấy theo tên bộ đề..." maxlength="255">
            </label>
        </div>
        <div class="field-grid" data-self-settings>
            <label>Thời lượng tự làm (phút)<input type="number" min="1" max="240" name="duration_minutes" value="{{ old('duration_minutes', 15) }}"></label>
            <label>Giới hạn số lượt tự làm<input type="number" min="1" max="10" name="attempt_limit" value="{{ old('attempt_limit', 1) }}"></label>
        </div>
        <div class="field-grid">
            <label>Khóa đào tạo (tùy chọn · tìm chọn hoặc nhập mới)
                <input type="text" name="course_name" list="eduquiz-room-course-list" value="{{ old('course_name') }}" placeholder="Để trống để lấy theo khóa của bộ đề..." maxlength="255" autocomplete="off">
                <datalist id="eduquiz-room-course-list">
                    @foreach ($courses as $course)
                        <option value="{{ $course->title }}"></option>
                    @endforeach
                </datalist>
            </label>
            <label>Tên công ty / doanh nghiệp đối tác (tùy chọn)
                <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="Nhập tên đơn vị tham gia đào tạo..." maxlength="150">
            </label>
        </div>
        <div class="field-grid">
            <label>Logo công ty đối tác (PNG, JPG, WEBP · tối đa 2MB)
                <input type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
            </label>
            <label class="checkbox" style="align-self: end;">
                <input type="checkbox" name="requires_invite" value="1" @checked(old('requires_invite'))>
                <span>Yêu cầu mã mời cá nhân cho phiên này</span>
            </label>
        </div>
        <div class="actions">
            @if ($quizzes->isNotEmpty())
                <button class="button primary" type="submit">Tạo phiên thi</button>
            @else
                <a class="button primary" href="{{ route('eduquiz.staff.quizzes') }}">Chuẩn bị bộ đề có câu hỏi</a>
            @endif
        </div>
    </form>
</details>

<section class="card" data-bulk-scope="phòng thi">
    <div class="card-header">
        <h2>Các phiên đã tạo ({{ $rooms->total() }})</h2>
    </div>

    <div class="toolbar-row">
        <form class="toolbar-search" method="get">
            <label class="toolbar-search-input">Tìm phòng thi
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Tên phòng, mã PIN, công ty hoặc khóa..." maxlength="150">
            </label>
            <label class="toolbar-select-compact">Hình thức
                <select name="mode">
                    <option value="">Tất cả</option>
                    <option value="live" @selected(request('mode') === 'live')>Trực tiếp</option>
                    <option value="self" @selected(request('mode') === 'self')>Tự làm</option>
                </select>
            </label>
            <label class="toolbar-select-compact">Trạng thái
                <select name="status">
                    <option value="">Tất cả</option>
                    <option value="open" @selected(request('status') === 'open')>Đang mở</option>
                    <option value="finished" @selected(request('status') === 'finished')>Đã kết thúc</option>
                </select>
            </label>
            <div class="toolbar-actions">
                <button class="button primary" type="submit">Lọc</button>
                @if (request()->hasAny(['q', 'mode', 'status']) && (request('q') || request('mode') || request('status')))
                    <a class="button quiet" href="{{ route('eduquiz.staff.rooms') }}">Xóa lọc</a>
                @endif
            </div>
        </form>
    </div>

    @if ($rooms->isNotEmpty())
        <div class="bulk-bar" data-bulk-bar>
            <div class="bulk-bar-left">
                <label class="checkbox bulk-select-all">
                    <input type="checkbox" data-bulk-all>
                    <span>Chọn tất cả trang này ({{ $rooms->count() }})</span>
                </label>
                <span class="bulk-count-pill" data-bulk-count>Đã chọn 0</span>
            </div>
            <div class="bulk-bar-right">
                <button type="button" class="button quiet sm" data-bulk-clear hidden>Bỏ chọn</button>
                <form method="post" action="{{ route('eduquiz.staff.rooms.bulk-finish') }}" data-bulk-extra-form
                    data-confirm-title="Kết thúc phiên thi hàng loạt"
                    data-confirm-button="Kết thúc đã chọn"
                    data-confirm-template="Kết thúc {count} phiên thi đã chọn và chốt điểm các bài đang làm?">
                    @csrf
                    <div data-bulk-extra-inputs></div>
                    <button type="submit" class="button quiet sm" data-bulk-extra-submit disabled>Kết thúc phiên đã chọn</button>
                </form>
                <form method="post" action="{{ route('eduquiz.staff.rooms.bulk-delete') }}" data-bulk-form
                    data-confirm-template="Xóa {count} phòng thi đã chọn? PIN và liên kết sẽ hết hiệu lực; bài làm và điểm vẫn xem được trong báo cáo.">
                    @csrf
                    @method('DELETE')
                    <div data-bulk-inputs></div>
                    <button type="submit" class="button danger sm" data-bulk-submit disabled>Xóa đã chọn</button>
                </form>
            </div>
        </div>
    @endif

    <ul class="record-list">
        @forelse ($rooms as $room)
            <li data-bulk-row>
                <div class="record-main">
                    <input type="checkbox" class="record-check" value="{{ $room->id }}" data-bulk-item aria-label="Chọn phòng {{ $room->title }}">
                    <div class="room-list-info">
                        @if ($room->company_logo)
                            <img class="room-list-logo" src="{{ route('eduquiz.staff.rooms.logo', $room) }}" alt="Logo {{ $room->company_name ?: 'doanh nghiệp' }}">
                        @endif
                        <div class="record-body">
                            <a class="record-title" href="{{ route('eduquiz.staff.rooms.show', $room) }}">{{ $room->title }}</a>
                            <div class="record-meta-row">
                                <span class="review-status {{ $room->finished_at ? 'muted' : 'high' }}">{{ $room->finished_at ? 'Đã kết thúc' : 'Đang mở' }}</span>
                                <span class="meta-chip">PIN {{ $room->pin }}</span>
                                <span class="meta-chip">{{ $room->mode === 'live' ? 'Trực tiếp' : 'Tự làm ('.max(1, (int) round($room->duration_seconds / 60)).'p · '.$room->attempt_limit.' lượt)' }}</span>
                                <span class="meta-chip">{{ count($room->questions) }} câu</span>
                                <span class="meta-chip">{{ $room->participants_count ?? 0 }} học viên</span>
                                @if ($room->company_name)
                                    <span class="quiz-pill" title="{{ $room->company_name }}"><span>{{ $room->company_name }}</span></span>
                                @endif
                                @if ($room->course_title)
                                    <span class="meta-chip">{{ Str::limit($room->course_title, 45) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="actions record-actions">
                    <button type="button" class="button quiet sm" data-copy="{{ route('eduquiz.room', $room->pin) }}">Sao chép link</button>
                    <a class="button quiet sm" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">Kết quả</a>
                    <a class="button quiet sm" href="{{ route('eduquiz.staff.rooms.edit', $room) }}">Chỉnh sửa</a>
                    @unless ($room->finished_at)
                        <form method="post" action="{{ route('eduquiz.staff.rooms.finish', $room) }}"
                            data-confirm="Kết thúc phiên thi này và chốt điểm cho tất cả học viên đang làm bài?">
                            @csrf
                            <button class="button quiet sm" type="submit">Kết thúc phiên</button>
                        </form>
                    @endunless
                    <form method="post" action="{{ route('eduquiz.staff.rooms.copy', $room) }}">
                        @csrf
                        <button class="button quiet sm" type="submit">Nhân bản</button>
                    </form>
                    <form method="post" action="{{ route('eduquiz.staff.rooms.delete', $room) }}"
                        data-confirm="Xóa phòng thi này? PIN và liên kết sẽ hết hiệu lực. Bài làm được chốt từ các đáp án đã lưu và vẫn xem được trong báo cáo.">
                        @csrf
                        @method('DELETE')
                        <button class="button danger-outline sm" type="submit">Xóa phòng thi</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="empty-state">Chưa có phiên thi nào phù hợp.</li>
        @endforelse
    </ul>
    @include('eduquiz.admin.pagination', ['page' => $rooms])
</section>
@endsection
