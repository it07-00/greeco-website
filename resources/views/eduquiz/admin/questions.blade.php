@extends('eduquiz.layout', ['title' => 'Ngân hàng câu hỏi', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <p class="eyebrow">NỘI DUNG ĐÀO TẠO</p>
        <h1>Ngân hàng câu hỏi</h1>
        <p class="muted">Hiện có <strong>{{ $questions->total() }}</strong> câu hỏi{{ request('q') || request('quiz') ? ' phù hợp bộ lọc' : '' }}.</p>
    </div>
    <div class="actions">
        @if ($questions->total())
            <form method="post" action="{{ route('eduquiz.staff.questions.delete-all') }}"
                data-confirm="Bạn có chắc muốn xóa tất cả câu hỏi trong phạm vi quản lý, kể cả ngoài kết quả tìm kiếm? Các bộ đề sẽ mất những câu đã xóa; các phiên thi đã tạo và kết quả vẫn được giữ.">
                @csrf
                @method('DELETE')
                <button class="button danger-outline" type="submit">Xóa tất cả câu hỏi</button>
            </form>
        @endif
        <a class="button primary" href="{{ route('eduquiz.staff.questions.edit', request()->only('quiz')) }}">+ Thêm câu hỏi</a>
    </div>
</header>

<details class="card">
    <summary>Nhập câu hỏi hàng loạt từ Excel hoặc CSV</summary>
    <p class="muted small">Dùng đúng hàng tiêu đề trong tệp mẫu. Cột <code>correct</code> nhận A–F, ví dụ <code>A,C</code>. Tối đa 500 dòng mỗi lần nhập.</p>
    <form class="stack" style="margin-top: 12px;" method="post" enctype="multipart/form-data" action="{{ route('eduquiz.staff.questions.import') }}">
        @csrf
        <div class="field-grid three">
            <label>Tệp câu hỏi (.xlsx, .csv)
                <input type="file" name="file" accept=".xlsx,.csv" required>
            </label>
            <label>Gắn vào bộ đề có sẵn (tùy chọn)
                <select name="quiz_id">
                    <option value="">Không gắn bộ đề</option>
                    @foreach ($quizzes as $quizItem)
                        <option value="{{ $quizItem->id }}" @selected(old('quiz_id', request('quiz')) == $quizItem->id)>{{ $quizItem->title }}</option>
                    @endforeach
                </select>
            </label>
            <label>Hoặc tạo bộ đề mới từ tệp này
                <input type="text" name="new_quiz_title" value="{{ old('new_quiz_title') }}" placeholder="Nhập tên bộ đề mới..." maxlength="255">
            </label>
        </div>
        <div class="actions">
            <button class="button primary" type="submit">Nhập tệp</button>
            <a class="button quiet" href="{{ route('eduquiz.staff.questions.template') }}">Tải tệp mẫu</a>
        </div>
    </form>
</details>

<section class="card" data-bulk-scope="câu hỏi">
    <div class="toolbar-row">
        <form class="toolbar-search" method="get">
            <label>Tìm câu hỏi
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nhập từ khóa nội dung câu hỏi..." maxlength="150">
            </label>
            <label style="flex: 0 1 240px;">Lọc theo bộ đề thi
                <select name="quiz">
                    <option value="">Tất cả bộ đề</option>
                    @foreach ($quizzes as $quizItem)
                        <option value="{{ $quizItem->id }}" @selected(request('quiz') == $quizItem->id)>{{ $quizItem->title }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button quiet" type="submit">Áp dụng</button>
            @if (request('q') || request('quiz'))
                <a class="button quiet" href="{{ route('eduquiz.staff.questions') }}">Xóa lọc</a>
            @endif
        </form>
    </div>

    @if ($questions->isNotEmpty())
        <div class="bulk-bar" data-bulk-bar>
            <div class="bulk-bar-left">
                <label class="checkbox bulk-select-all">
                    <input type="checkbox" data-bulk-all>
                    <span>Chọn tất cả trang này ({{ $questions->count() }})</span>
                </label>
                <span class="bulk-count-pill" data-bulk-count>Đã chọn 0</span>
            </div>
            <div class="bulk-bar-right">
                <button type="button" class="button quiet sm" data-bulk-clear hidden>Bỏ chọn</button>
                @if ($quizzes->isNotEmpty())
                    <form class="bulk-attach-inline" method="post" action="{{ route('eduquiz.staff.questions.bulk-attach') }}" data-bulk-attach-form>
                        @csrf
                        <div data-bulk-attach-inputs></div>
                        <select name="quiz_id" required aria-label="Chọn bộ đề để gắn câu hỏi">
                            <option value="">Chọn bộ đề để gắn…</option>
                            @foreach ($quizzes as $quizItem)
                                <option value="{{ $quizItem->id }}">{{ $quizItem->title }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="button quiet sm" data-bulk-attach-submit disabled>Gắn vào bộ đề</button>
                    </form>
                @endif
                <form method="post" action="{{ route('eduquiz.staff.questions.bulk-delete') }}" data-bulk-form
                    data-confirm-template="Xóa {count} câu hỏi đã chọn khỏi ngân hàng và các bộ đề? Các phiên thi đã tạo và kết quả vẫn được giữ.">
                    @csrf
                    @method('DELETE')
                    <div data-bulk-inputs></div>
                    <button type="submit" class="button danger sm" data-bulk-submit disabled>Xóa đã chọn</button>
                </form>
            </div>
        </div>
    @endif

    <ul class="record-list">
        @forelse ($questions as $question)
            <li data-bulk-row>
                <div class="record-main">
                    <input type="checkbox" class="record-check" value="{{ $question->id }}" data-bulk-item aria-label="Chọn câu hỏi {{ Str::limit($question->prompt, 60) }}">
                    <div>
                        <a href="{{ route('eduquiz.staff.questions.edit', $question) }}">{{ Str::limit($question->prompt, 160) }}</a>
                        <br><span class="muted small">{{ $question->options_count }} đáp án · {{ $question->seconds }} giây</span>
                        <div class="quiz-pill-list">
                            @forelse ($question->quizzes as $linkedQuiz)
                                <a class="quiz-pill" href="{{ route('eduquiz.staff.quizzes.edit', $linkedQuiz) }}">{{ $linkedQuiz->title }}</a>
                            @empty
                                <span class="muted small">Chưa gắn bộ đề</span>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="actions">
                    <form method="post" action="{{ route('eduquiz.staff.questions.copy', $question) }}">
                        @csrf
                        <button class="button quiet sm" type="submit">Nhân bản</button>
                    </form>
                    <form method="post" action="{{ route('eduquiz.staff.questions.delete', $question) }}"
                        data-confirm="Xóa câu hỏi này khỏi ngân hàng và các bộ đề? Các phiên thi đã tạo vẫn giữ nguyên.">
                        @csrf
                        @method('DELETE')
                        <button class="button danger sm" type="submit">Xóa câu hỏi</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="empty-state">Chưa có câu hỏi phù hợp. Hãy thêm câu hỏi mới hoặc nhập từ Excel/CSV.</li>
        @endforelse
    </ul>
    @include('eduquiz.admin.pagination', ['page' => $questions])
</section>
@endsection
