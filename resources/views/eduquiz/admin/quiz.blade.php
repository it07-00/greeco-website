@extends('eduquiz.layout', ['title' => $quiz ? 'Sửa bộ đề' : 'Tạo bộ đề', 'staff' => true])

@section('content')
<header class="section-head">
    <div><a class="back" href="{{ route('eduquiz.staff.quizzes') }}">← Bộ đề thi</a><h1>{{ $quiz ? 'Sửa bộ đề' : 'Tạo bộ đề' }}</h1></div>
</header>
<form class="card stack" method="post" action="{{ route('eduquiz.staff.quizzes.save', $quiz) }}">
    @csrf
    <div class="field-grid">
        <label>Tên bộ đề<input name="title" value="{{ old('title', $quiz?->title) }}" maxlength="255" required></label>
        <label>Khóa đào tạo (tìm chọn hoặc nhập tên khóa mới)
            <input type="text" name="course_name" list="eduquiz-course-list" value="{{ old('course_name', $selectedCourseTitle) }}" placeholder="Gõ để tìm khóa có sẵn hoặc nhập tên khóa mới..." maxlength="255" autocomplete="off">
            <datalist id="eduquiz-course-list">
                @foreach ($courses as $course)
                    <option value="{{ $course->title }}"></option>
                @endforeach
            </datalist>
        </label>
    </div>

    @php
        $questionList = $questions->keyBy('id');
        $selectedIds = array_map('intval', old('questions', $quiz?->questions->modelKeys() ?? []));
    @endphp

    <section data-quiz-builder class="stack">
        <div class="card-header" style="margin-bottom: 0;">
            <div>
                <h2>Chọn câu hỏi từ ngân hàng</h2>
                <p class="muted small">Đánh dấu các câu hỏi cần dùng rồi bấm Thêm vào đề, sau đó sắp xếp thứ tự bên dưới.</p>
            </div>
            <span class="pin-badge" data-selected-total>{{ count($selectedIds) }} câu trong đề</span>
        </div>

        @if ($questions->isEmpty())
            <p class="empty-state-inline">Chưa có câu hỏi nào trong ngân hàng. <a href="{{ route('eduquiz.staff.questions.edit') }}">Tạo câu hỏi trước</a>.</p>
        @else
            <div class="picker-panel">
                <div class="picker-toolbar">
                    <input type="search" data-picker-search placeholder="Tìm nhanh câu hỏi trong ngân hàng..." aria-label="Tìm nhanh câu hỏi trong ngân hàng">
                    <label class="checkbox bulk-select-all">
                        <input type="checkbox" data-picker-all>
                        <span>Chọn tất cả đang hiện</span>
                    </label>
                    <button type="button" class="button primary sm" data-add-selected disabled>+ Thêm câu đã chọn</button>
                    <button type="button" class="button quiet sm" data-add-all-questions>+ Thêm tất cả</button>
                </div>
                <div class="picker-list" data-picker-list>
                    @foreach ($questions as $question)
                        @php
                            $inQuiz = in_array($question->id, $selectedIds, true);
                        @endphp
                        <label class="picker-item {{ $inQuiz ? 'is-added' : '' }}" data-picker-item data-prompt="{{ mb_strtolower($question->prompt) }}">
                            <input type="checkbox" value="{{ $question->id }}" data-picker-check @disabled($inQuiz)>
                            <span class="picker-item-text">{{ Str::limit($question->prompt, 180) }}</span>
                            <span class="picker-item-badge" data-picker-badge @unless($inQuiz) hidden @endunless>Đã có trong đề</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card-header" style="margin-bottom: 0; padding-top: 6px;">
            <h3>Thứ tự câu hỏi trong bộ đề</h3>
            <button type="button" class="button danger-outline sm" data-clear-questions>Xóa hết câu trong đề</button>
        </div>
        <p class="small muted" data-builder-feedback role="status"></p>
        <ol class="builder-list" data-question-list>
            @foreach ($selectedIds as $id)
                @if ($item = $questionList->get($id))
                    <li data-question-id="{{ $item->id }}">
                        <input type="hidden" name="questions[]" value="{{ $item->id }}">
                        <span>{{ Str::limit($item->prompt, 180) }}</span>
                        <div class="actions">
                            <button class="button quiet sm" type="button" data-order="up">Lên</button>
                            <button class="button quiet sm" type="button" data-order="down">Xuống</button>
                            <button class="button danger-outline sm" type="button" data-order="remove">Bỏ</button>
                        </div>
                    </li>
                @endif
            @endforeach
        </ol>
    </section>

    <div class="actions">
        <button class="button primary" type="submit">Lưu bộ đề</button>
        <a class="button quiet" href="{{ route('eduquiz.staff.quizzes') }}">Hủy</a>
    </div>
</form>
@endsection
