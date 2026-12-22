@extends('eduquiz.layout', ['title' => 'Khóa đào tạo', 'staff' => true])

@section('content')
<header class="mb-3">
    <h1 class="h4 fw-bold mb-1">Khóa đào tạo</h1>
    <p class="text-muted small mb-0">Hiện có <strong>{{ $courses->total() }}</strong> khóa đào tạo{{ request('q') ? ' phù hợp từ khóa' : '' }}. Có thể tìm kiếm hoặc nhập thêm khóa đào tạo mới cho EduQuiz.</p>
</header>

<form class="card shadow-sm border rounded-3 mb-3" method="post" action="{{ route('eduquiz.staff.courses.store') }}">
    @csrf
    <div class="card-body p-3">
        <h2 class="h6 fw-bold mb-2">Thêm khóa đào tạo mới</h2>
        <div class="row g-2 mb-3">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-bold mb-1">Tên khóa đào tạo</label>
                <input class="form-control" type="text" name="title" value="{{ old('title') }}" placeholder="VD: Đào tạo kiểm kê khí nhà kính ISO 14064" maxlength="255" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-bold mb-1">Mô tả ngắn (tùy chọn)</label>
                <input class="form-control" type="text" name="description" value="{{ old('description') }}" placeholder="Ghi chú phạm vi hoặc đối tượng đào tạo..." maxlength="1000">
            </div>
        </div>
        <button class="btn btn-sm btn-success" type="submit">+ Thêm khóa đào tạo</button>
    </div>
</form>

<section class="card shadow-sm border rounded-3">
    <div class="card-body p-3">
        <form method="get" class="row g-2 align-items-end mb-3">
            <div class="col-12 col-md-8">
                <label class="form-label small fw-bold mb-1">Tìm kiếm khóa đào tạo</label>
                <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Nhập tên khóa đào tạo cần tìm..." maxlength="150">
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button class="btn btn-success flex-grow-1" type="submit">Tìm kiếm</button>
                @if (request('q'))
                    <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.courses') }}">Xóa lọc</a>
                @endif
            </div>
        </form>

        <ul class="list-group">
            @forelse ($courses as $course)
                <li class="list-group-item p-3">
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                        <div class="min-w-0">
                            <div class="mb-2 text-break"><strong>{{ $course->title }}</strong></div>
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <span class="badge bg-light text-dark border">{{ $course->quiz_count }} bộ đề</span>
                                @if ($course->is_active)
                                    <span class="badge bg-success-soft text-success border">Khóa học công khai GREECO</span>
                                @else
                                    <span class="badge bg-light text-secondary border">Nội bộ EduQuiz</span>
                                @endif
                                @if ($course->description)
                                    <span class="text-muted small">{{ Str::limit($course->description, 120) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.quizzes', ['course' => $course->id]) }}">{{ $course->quiz_count }} bộ đề</a>
                            <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.quizzes.edit', ['course' => $course->id]) }}">+ Tạo bộ đề</a>
                            @unless ($course->is_active)
                                <form method="post" action="{{ route('eduquiz.staff.courses.delete', $course) }}" class="m-0"
                                    data-confirm="Xóa khóa đào tạo nội bộ &quot;{{ $course->title }}&quot;? Các bộ đề và phòng thi đã tạo vẫn được giữ.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                </form>
                            @endunless
                        </div>
                    </div>

                    @unless ($course->is_active)
                        <details class="mt-2 p-2 px-3 bg-light border rounded-3">
                            <summary class="small fw-bold">Chỉnh sửa khóa đào tạo nội bộ</summary>
                            <form class="mt-2" method="post" action="{{ route('eduquiz.staff.courses.update', $course) }}">
                                @csrf
                                <div class="row g-2 mb-2">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-bold mb-1">Tên khóa đào tạo</label>
                                        <input class="form-control form-control-sm" type="text" name="title" value="{{ $course->title }}" maxlength="255" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-bold mb-1">Mô tả ngắn (tùy chọn)</label>
                                        <input class="form-control form-control-sm" type="text" name="description" value="{{ $course->description }}" maxlength="1000">
                                    </div>
                                </div>
                                <button class="btn btn-sm btn-success" type="submit">Lưu khóa đào tạo</button>
                            </form>
                        </details>
                    @endunless
                </li>
            @empty
                <li class="list-group-item p-4 text-center text-muted">
                    Chưa có khóa đào tạo phù hợp. Hãy nhập khóa đào tạo mới ở phía trên.
                </li>
            @endforelse
        </ul>
        @include('eduquiz.admin.pagination', ['page' => $courses])
    </div>
</section>
@endsection
