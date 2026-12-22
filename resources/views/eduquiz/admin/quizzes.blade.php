@extends('eduquiz.layout', ['title' => 'Bộ đề thi', 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Bộ đề thi</h1>
        <p class="text-muted small mb-0">Hiện có <strong>{{ $quizzes->total() }}</strong> bộ đề{{ request('course') ? ' trong khóa đang lọc' : '' }}.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if ($quizzes->total())
            <form method="post" action="{{ route('eduquiz.staff.quizzes.delete-all') }}" class="m-0"
                data-confirm="Bạn có chắc muốn xóa tất cả bộ đề trong phạm vi quản lý, kể cả ngoài khóa đang lọc? Ngân hàng câu hỏi, các phiên thi đã tạo và kết quả vẫn được giữ.">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa tất cả bộ đề</button>
            </form>
        @endif
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.guide') }}">Quy trình</a>
        <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.quizzes.edit', ['course' => request('course')]) }}">+ Tạo bộ đề</a>
    </div>
</header>

<section class="card shadow-sm border rounded-3" data-bulk-scope="bộ đề">
    <div class="card-body p-3">
        <form method="get" class="row g-2 align-items-end mb-3">
            @if (request('course'))
                <input type="hidden" name="course" value="{{ request('course') }}">
            @endif
            <div class="col-12 col-md-8">
                <label class="form-label small fw-bold mb-1">Tìm kiếm bộ đề</label>
                <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Nhập tên bộ đề cần tìm..." maxlength="150">
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button class="btn btn-success flex-grow-1" type="submit">Tìm kiếm</button>
                @if (request('q') || request('course'))
                    <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.quizzes') }}">Hiện tất cả</a>
                @endif
            </div>
        </form>

        @if ($quizzes->isNotEmpty())
            <div class="p-2 px-3 mb-3 bg-light border rounded-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2 bulk-bar" data-bulk-bar>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <label class="form-check m-0 d-inline-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" data-bulk-all>
                        <span class="form-check-label small fw-bold">Chọn tất cả trang này ({{ $quizzes->count() }})</span>
                    </label>
                    <span class="badge bg-primary" data-bulk-count>Đã chọn 0</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk-clear hidden>Bỏ chọn</button>
                    @if (! empty($courses) && $courses->isNotEmpty())
                        <form class="d-flex gap-1 flex-grow-1 flex-sm-grow-0 m-0" method="post" action="{{ route('eduquiz.staff.quizzes.bulk-course') }}" data-bulk-extra-form>
                            @csrf
                            <div data-bulk-extra-inputs></div>
                            <select class="form-select form-select-sm" name="course_id" required aria-label="Chọn khóa đào tạo để gán" style="max-width: 220px;">
                                <option value="">Chọn khóa đào tạo…</option>
                                <option value="none">— Gỡ liên kết khóa đào tạo —</option>
                                @foreach ($courses as $courseItem)
                                    <option value="{{ $courseItem->id }}">{{ $courseItem->title }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap" data-bulk-extra-submit disabled>Gán khóa học</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('eduquiz.staff.quizzes.bulk-delete') }}" class="m-0" data-bulk-form
                        data-confirm-template="Xóa {count} bộ đề đã chọn? Ngân hàng câu hỏi, các phiên thi đã tạo và kết quả vẫn được giữ.">
                        @csrf
                        @method('DELETE')
                        <div data-bulk-inputs></div>
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-submit disabled>Xóa đã chọn</button>
                    </form>
                </div>
            </div>
        @endif

        <ul class="list-group">
            @forelse ($quizzes as $quiz)
                <li class="list-group-item p-3" data-bulk-row>
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-2 min-w-0">
                            <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" value="{{ $quiz->id }}" data-bulk-item aria-label="Chọn bộ đề {{ $quiz->title }}">
                            <div class="min-w-0">
                                <a class="d-block fw-bold text-dark text-decoration-none mb-2 text-break" href="{{ route('eduquiz.staff.quizzes.edit', $quiz) }}">{{ $quiz->title }}</a>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <span class="badge bg-light text-dark border">{{ $quiz->questions_count }} câu hỏi</span>
                                    @if ($quiz->course)
                                        <span class="badge bg-success-soft text-success border text-wrap text-start">{{ $quiz->course->title }}</span>
                                    @else
                                        <span class="badge bg-white text-secondary border">Chưa gán khóa đào tạo</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                            @if ($quiz->questions_count > 0)
                                <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.rooms', ['quiz' => $quiz->id]) }}">Mở phòng thi</a>
                            @endif
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.quizzes.edit', $quiz) }}">Chỉnh sửa</a>
                            <form method="post" action="{{ route('eduquiz.staff.quizzes.copy', $quiz) }}" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary" type="submit">Nhân bản</button>
                            </form>
                            <form method="post" action="{{ route('eduquiz.staff.quizzes.delete', $quiz) }}" class="m-0"
                                data-confirm="Xóa bộ đề này? Ngân hàng câu hỏi, các phiên thi đã tạo và kết quả vẫn được giữ.">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa bộ đề</button>
                            </form>
                        </div>
                    </div>
                </li>
            @empty
                <li class="list-group-item p-4 text-center text-muted">
                    Chưa có bộ đề nào. Hãy tạo bộ đề từ ngân hàng câu hỏi.
                </li>
            @endforelse
        </ul>
        @include('eduquiz.admin.pagination', ['page' => $quizzes])
    </div>
</section>
@endsection
