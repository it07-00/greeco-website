@extends('eduquiz.layout', ['title' => 'Ngân hàng câu hỏi', 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Ngân hàng câu hỏi</h1>
        <p class="text-muted small mb-0">Hiện có <strong>{{ $questions->total() }}</strong> câu hỏi{{ request('q') || request('quiz') ? ' phù hợp bộ lọc' : '' }}.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if ($questions->total())
            <form method="post" action="{{ route('eduquiz.staff.questions.delete-all') }}" class="m-0"
                data-confirm="Bạn có chắc muốn xóa tất cả câu hỏi trong phạm vi quản lý, kể cả ngoài kết quả tìm kiếm? Các bộ đề sẽ mất những câu đã xóa; các phiên thi đã tạo và kết quả vẫn được giữ.">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa tất cả câu hỏi</button>
            </form>
        @endif
        <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.questions.edit', request()->only('quiz')) }}">+ Thêm câu hỏi</a>
    </div>
</header>

<details class="card shadow-sm border rounded-3 mb-3">
    <summary class="card-header bg-white py-2 px-3 fw-bold">Nhập câu hỏi hàng loạt từ Excel hoặc CSV</summary>
    <div class="card-body p-3">
        <p class="text-muted small mb-2">Dùng đúng hàng tiêu đề trong tệp mẫu. Cột <code>correct</code> nhận A–F, ví dụ <code>A,C</code>. Tối đa 500 dòng mỗi lần nhập.</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('eduquiz.staff.questions.import') }}">
            @csrf
            <div class="row g-2 mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Tệp câu hỏi (.xlsx, .csv)</label>
                    <input class="form-control form-control-sm" type="file" name="file" accept=".xlsx,.csv" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Gắn vào bộ đề có sẵn (tùy chọn)</label>
                    <select class="form-select form-select-sm" name="quiz_id">
                        <option value="">Không gắn bộ đề</option>
                        @foreach ($quizzes as $quizItem)
                            <option value="{{ $quizItem->id }}" @selected(old('quiz_id', request('quiz')) == $quizItem->id)>{{ $quizItem->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Hoặc tạo bộ đề mới từ tệp này</label>
                    <input class="form-control form-control-sm" type="text" name="new_quiz_title" value="{{ old('new_quiz_title') }}" placeholder="Nhập tên bộ đề mới..." maxlength="255">
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-sm btn-success" type="submit">Nhập tệp</button>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.questions.template') }}">Tải tệp mẫu</a>
            </div>
        </form>
    </div>
</details>

<section class="card shadow-sm border rounded-3" data-bulk-scope="câu hỏi">
    <div class="card-body p-3">
        <form method="get" class="row g-2 align-items-end mb-3">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-bold mb-1">Tìm câu hỏi</label>
                <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Nhập từ khóa nội dung câu hỏi..." maxlength="150">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold mb-1">Lọc theo bộ đề thi</label>
                <select class="form-select" name="quiz">
                    <option value="">Tất cả bộ đề</option>
                    @foreach ($quizzes as $quizItem)
                        <option value="{{ $quizItem->id }}" @selected(request('quiz') == $quizItem->id)>{{ $quizItem->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button class="btn btn-success flex-grow-1" type="submit">Áp dụng</button>
                @if (request('q') || request('quiz'))
                    <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.questions') }}">Xóa lọc</a>
                @endif
            </div>
        </form>

        @if ($questions->isNotEmpty())
            <div class="p-2 px-3 mb-3 bg-light border rounded-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2 bulk-bar" data-bulk-bar>
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <label class="form-check m-0 d-inline-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" data-bulk-all>
                        <span class="form-check-label small fw-bold">Chọn tất cả trang này ({{ $questions->count() }})</span>
                    </label>
                    <span class="badge bg-primary" data-bulk-count>Đã chọn 0</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk-clear hidden>Bỏ chọn</button>
                    @if ($quizzes->isNotEmpty())
                        <form class="d-flex gap-1 flex-grow-1 flex-sm-grow-0 m-0" method="post" action="{{ route('eduquiz.staff.questions.bulk-attach') }}" data-bulk-attach-form>
                            @csrf
                            <div data-bulk-attach-inputs></div>
                            <select class="form-select form-select-sm" name="quiz_id" required aria-label="Chọn bộ đề để gắn câu hỏi" style="max-width: 210px;">
                                <option value="">Chọn bộ đề để gắn…</option>
                                @foreach ($quizzes as $quizItem)
                                    <option value="{{ $quizItem->id }}">{{ $quizItem->title }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap" data-bulk-attach-submit disabled>Gắn vào bộ đề</button>
                        </form>
                    @endif
                    <form class="d-flex gap-1 flex-grow-1 flex-sm-grow-0 m-0" method="post" action="{{ route('eduquiz.staff.questions.bulk-seconds') }}" data-bulk-extra-form>
                        @csrf
                        <div data-bulk-extra-inputs></div>
                        <select class="form-select form-select-sm" name="seconds" required aria-label="Chọn thời gian trả lời mỗi câu" style="max-width: 150px;">
                            <option value="">Đổi thời gian…</option>
                            @foreach ([10, 15, 20, 30, 45, 60, 90, 120] as $sec)
                                <option value="{{ $sec }}">{{ $sec }} giây</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap" data-bulk-extra-submit disabled>Cập nhật giờ</button>
                    </form>
                    <form method="post" action="{{ route('eduquiz.staff.questions.bulk-delete') }}" class="m-0" data-bulk-form
                        data-confirm-template="Xóa {count} câu hỏi đã chọn khỏi ngân hàng và các bộ đề? Các phiên thi đã tạo và kết quả vẫn được giữ.">
                        @csrf
                        @method('DELETE')
                        <div data-bulk-inputs></div>
                        <button type="submit" class="btn btn-sm btn-danger" data-bulk-submit disabled>Xóa đã chọn</button>
                    </form>
                </div>
            </div>
        @endif

        <ul class="list-group">
            @forelse ($questions as $question)
                <li class="list-group-item p-3" data-bulk-row>
                    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-2 min-w-0">
                            <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" value="{{ $question->id }}" data-bulk-item aria-label="Chọn câu hỏi {{ Str::limit($question->prompt, 60) }}">
                            <div class="min-w-0">
                                <a class="d-block fw-bold text-dark text-decoration-none mb-2 text-break" href="{{ route('eduquiz.staff.questions.edit', $question) }}">{{ Str::limit($question->prompt, 180) }}</a>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <span class="badge bg-light text-dark border">{{ $question->options_count }} đáp án</span>
                                    <span class="badge bg-light text-dark border">{{ $question->seconds }} giây</span>
                                    @forelse ($question->quizzes as $linkedQuiz)
                                        <a class="badge bg-success-soft text-success border text-decoration-none text-wrap text-start" href="{{ route('eduquiz.staff.quizzes.edit', $linkedQuiz) }}" title="{{ $linkedQuiz->title }}">
                                            {{ $linkedQuiz->title }}
                                        </a>
                                    @empty
                                        <span class="badge bg-white text-secondary border">Chưa gắn bộ đề</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.questions.edit', $question) }}">Chỉnh sửa</a>
                            <form method="post" action="{{ route('eduquiz.staff.questions.copy', $question) }}" class="m-0">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary" type="submit">Nhân bản</button>
                            </form>
                            <form method="post" action="{{ route('eduquiz.staff.questions.delete', $question) }}" class="m-0"
                                data-confirm="Xóa câu hỏi này khỏi ngân hàng và các bộ đề? Các phiên thi đã tạo vẫn giữ nguyên.">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa câu hỏi</button>
                            </form>
                        </div>
                    </div>
                </li>
            @empty
                <li class="list-group-item p-4 text-center text-muted">
                    Chưa có câu hỏi phù hợp. Hãy thêm câu hỏi mới hoặc nhập từ Excel/CSV.
                </li>
            @endforelse
        </ul>
        @include('eduquiz.admin.pagination', ['page' => $questions])
    </div>
</section>
@endsection
