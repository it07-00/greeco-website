@extends('eduquiz.layout', ['title' => 'Khóa đào tạo', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <p class="eyebrow">NỘI DUNG ĐÀO TẠO</p>
        <h1>Khóa đào tạo</h1>
        <p class="muted">Hiện có <strong>{{ $courses->total() }}</strong> khóa đào tạo{{ request('q') ? ' phù hợp từ khóa' : '' }}. Có thể tìm kiếm hoặc nhập thêm khóa đào tạo mới cho EduQuiz.</p>
    </div>
</header>

<form class="card stack" method="post" action="{{ route('eduquiz.staff.courses.store') }}">
    @csrf
    <h2>Thêm khóa đào tạo mới</h2>
    <div class="field-grid">
        <label>Tên khóa đào tạo
            <input type="text" name="title" value="{{ old('title') }}" placeholder="VD: Đào tạo kiểm kê khí nhà kính ISO 14064" maxlength="255" required>
        </label>
        <label>Mô tả ngắn (tùy chọn)
            <input type="text" name="description" value="{{ old('description') }}" placeholder="Ghi chú phạm vi hoặc đối tượng đào tạo..." maxlength="1000">
        </label>
    </div>
    <div class="actions">
        <button class="button primary" type="submit">+ Thêm khóa đào tạo</button>
    </div>
</form>

<section class="card">
    <div class="toolbar-row">
        <form class="toolbar-search" method="get">
            <label>Tìm kiếm khóa đào tạo
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nhập tên khóa đào tạo cần tìm..." maxlength="150">
            </label>
            <button class="button quiet" type="submit">Tìm kiếm</button>
            @if (request('q'))
                <a class="button quiet" href="{{ route('eduquiz.staff.courses') }}">Xóa lọc</a>
            @endif
        </form>
    </div>

    <ul class="record-list">
        @forelse ($courses as $course)
            <li class="course-item">
                <div class="course-item-row">
                    <div>
                        <strong>{{ $course->title }}</strong>
                        @unless ($course->is_active)
                            <span class="company-pill">Nội bộ EduQuiz</span>
                        @endunless
                        @if ($course->description)
                            <br><span class="muted small">{{ Str::limit($course->description, 140) }}</span>
                        @endif
                    </div>
                    <div class="actions">
                        <a class="button quiet sm" href="{{ route('eduquiz.staff.quizzes', ['course' => $course->id]) }}">{{ $course->quiz_count }} bộ đề</a>
                        <a class="button primary sm" href="{{ route('eduquiz.staff.quizzes.edit', ['course' => $course->id]) }}">+ Tạo bộ đề</a>
                        @unless ($course->is_active)
                            <form method="post" action="{{ route('eduquiz.staff.courses.delete', $course) }}"
                                data-confirm="Xóa khóa đào tạo nội bộ &quot;{{ $course->title }}&quot;? Các bộ đề và phòng thi đã tạo vẫn được giữ.">
                                @csrf
                                @method('DELETE')
                                <button class="button danger sm" type="submit">Xóa</button>
                            </form>
                        @endunless
                    </div>
                </div>
                @unless ($course->is_active)
                    <details class="course-edit-details">
                        <summary class="small">Chỉnh sửa khóa đào tạo nội bộ</summary>
                        <form class="stack" style="margin-top: 10px;" method="post" action="{{ route('eduquiz.staff.courses.update', $course) }}">
                            @csrf
                            <div class="field-grid">
                                <label>Tên khóa đào tạo
                                    <input type="text" name="title" value="{{ $course->title }}" maxlength="255" required>
                                </label>
                                <label>Mô tả ngắn (tùy chọn)
                                    <input type="text" name="description" value="{{ $course->description }}" maxlength="1000">
                                </label>
                            </div>
                            <div class="actions">
                                <button class="button primary sm" type="submit">Lưu khóa đào tạo</button>
                            </div>
                        </form>
                    </details>
                @endunless
            </li>
        @empty
            <li class="empty-state">Chưa có khóa đào tạo phù hợp. Hãy nhập khóa đào tạo mới ở phía trên.</li>
        @endforelse
    </ul>
    @include('eduquiz.admin.pagination', ['page' => $courses])
</section>
@endsection
