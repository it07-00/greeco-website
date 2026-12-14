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
            <li>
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
                </div>
            </li>
        @empty
            <li class="empty-state">Chưa có khóa đào tạo phù hợp. Hãy nhập khóa đào tạo mới ở phía trên.</li>
        @endforelse
    </ul>
    @include('eduquiz.admin.pagination', ['page' => $courses])
</section>
@endsection
