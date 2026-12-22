@extends('eduquiz.layout', ['title' => $quiz ? 'Sửa bộ đề' : 'Tạo bộ đề', 'staff' => true])

@section('content')
<header class="mb-3">
    <a class="btn btn-sm btn-light border mb-2" href="{{ route('eduquiz.staff.quizzes') }}">← Bộ đề thi</a>
    <h1 class="h4 fw-bold mb-0">{{ $quiz ? 'Sửa bộ đề' : 'Tạo bộ đề' }}</h1>
</header>

<form class="card shadow-sm border rounded-3" method="post" action="{{ route('eduquiz.staff.quizzes.save', $quiz) }}">
    @csrf
    <div class="card-body p-3 p-md-4 d-flex flex-column gap-3">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label fw-bold mb-1">Tên bộ đề</label>
                <input class="form-control" name="title" value="{{ old('title', $quiz?->title) }}" maxlength="255" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label fw-bold mb-1">Khóa đào tạo (tìm chọn hoặc nhập tên khóa mới)</label>
                <input class="form-control" type="text" name="course_name" list="eduquiz-course-list" value="{{ old('course_name', $selectedCourseTitle) }}" placeholder="Gõ để tìm khóa có sẵn hoặc nhập tên khóa mới..." maxlength="255" autocomplete="off">
                <datalist id="eduquiz-course-list">
                    @foreach ($courses as $course)
                        <option value="{{ $course->title }}"></option>
                    @endforeach
                </datalist>
            </div>
        </div>

        @php
            $questionList = $questions->keyBy('id');
            $selectedIds = array_map('intval', old('questions', $quiz?->questions->modelKeys() ?? []));
        @endphp

        <section data-quiz-builder class="d-flex flex-column gap-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                <div>
                    <h2 class="h6 fw-bold mb-1">Chọn câu hỏi từ ngân hàng</h2>
                    <p class="text-muted small mb-0">Đánh dấu các câu hỏi cần dùng rồi bấm Thêm vào đề, sau đó sắp xếp thứ tự bên dưới.</p>
                </div>
                <span class="badge bg-light text-dark border py-2 px-3" data-selected-total>{{ count($selectedIds) }} câu trong đề</span>
            </div>

            @if ($questions->isEmpty())
                <div class="alert alert-light border mb-0">
                    Chưa có câu hỏi nào trong ngân hàng. <a href="{{ route('eduquiz.staff.questions.edit') }}">Tạo câu hỏi trước</a>.
                </div>
            @else
                <div class="p-3 bg-light border rounded-3">
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-12 col-md-5">
                            <input class="form-control form-control-sm" type="search" data-picker-search placeholder="Tìm nhanh câu hỏi trong ngân hàng..." aria-label="Tìm nhanh câu hỏi trong ngân hàng">
                        </div>
                        <div class="col-12 col-md-7 d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                            <label class="form-check m-0 d-inline-flex align-items-center gap-2 me-auto me-md-2">
                                <input class="form-check-input m-0" type="checkbox" data-picker-all>
                                <span class="form-check-label small fw-bold">Chọn tất cả đang hiện</span>
                            </label>
                            <button type="button" class="btn btn-sm btn-success" data-add-selected disabled>+ Thêm câu đã chọn</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-add-all-questions>+ Thêm tất cả</button>
                        </div>
                    </div>
                    <div class="picker-list list-group bg-white border rounded-3" data-picker-list>
                        @foreach ($questions as $question)
                            @php
                                $inQuiz = in_array($question->id, $selectedIds, true);
                            @endphp
                            <label class="list-group-item list-group-item-action d-flex align-items-start gap-2 py-2 px-3 m-0 picker-item {{ $inQuiz ? 'is-added bg-light text-muted' : '' }}" data-picker-item data-prompt="{{ mb_strtolower($question->prompt) }}">
                                <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" value="{{ $question->id }}" data-picker-check @disabled($inQuiz)>
                                <span class="picker-item-text small flex-grow-1 text-break">{{ Str::limit($question->prompt, 180) }}</span>
                                <span class="badge bg-success flex-shrink-0" data-picker-badge @unless($inQuiz) hidden @endunless>Đã có trong đề</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                <h3 class="h6 fw-bold mb-0">Thứ tự câu hỏi trong bộ đề</h3>
                <button type="button" class="btn btn-sm btn-outline-danger" data-clear-questions>Xóa hết câu trong đề</button>
            </div>
            <p class="small text-muted mb-0" data-builder-feedback role="status"></p>
            <ol class="list-group builder-list ps-0 mb-0" data-question-list>
                @foreach ($selectedIds as $id)
                    @if ($item = $questionList->get($id))
                        <li class="list-group-item p-2 px-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2" data-question-id="{{ $item->id }}">
                            <input type="hidden" name="questions[]" value="{{ $item->id }}">
                            <span class="small fw-bold text-break flex-grow-1">{{ Str::limit($item->prompt, 180) }}</span>
                            <div class="d-flex gap-1 align-self-end align-self-sm-center flex-shrink-0">
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-order="up">Lên</button>
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-order="down">Xuống</button>
                                <button class="btn btn-sm btn-outline-danger" type="button" data-order="remove">Bỏ</button>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ol>
        </section>

        <div class="d-flex flex-wrap gap-2 pt-2 border-top">
            <button class="btn btn-success px-4" type="submit">Lưu bộ đề</button>
            <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.quizzes') }}">Hủy</a>
        </div>
    </div>
</form>
@endsection
