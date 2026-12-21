@extends('eduquiz.layout', ['title' => 'Ngân hàng câu hỏi', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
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
            <label class="toolbar-search-input">Tìm câu hỏi
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nhập từ khóa nội dung câu hỏi..." maxlength="150">
            </label>
            <label class="toolbar-select">Lọc theo bộ đề thi
                <select name="quiz">
                    <option value="">Tất cả bộ đề</option>
                    @foreach ($quizzes as $quizItem)
                        <option value="{{ $quizItem->id }}" @selected(request('quiz') == $quizItem->id)>{{ $quizItem->title }}</option>
                    @endforeach
                </select>
            </label>
            <div class="toolbar-actions">
                <button class="button primary" type="submit">Áp dụng</button>
                @if (request('q') || request('quiz'))
                    <a class="button quiet" href="{{ route('eduquiz.staff.questions') }}">Xóa lọc</a>
                @endif
            </div>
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
                <form class="bulk-attach-inline" method="post" action="{{ route('eduquiz.staff.questions.bulk-seconds') }}" data-bulk-extra-form>
                    @csrf
                    <div data-bulk-extra-inputs></div>
                    <select name="seconds" required aria-label="Chọn thời gian trả lời mỗi câu">
                        <option value="">Đổi thời gian…</option>
                        @foreach ([10, 15, 20, 30, 45, 60, 90, 120] as $sec)
                            <option value="{{ $sec }}">{{ $sec }} giây</option>
                        @endforeach
                    </select>
                    <button type="submit" class="button quiet sm" data-bulk-extra-submit disabled>Cập nhật giờ</button>
                </form>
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
                    <div class="record-body">
                        <a class="record-title" href="{{ route('eduquiz.staff.questions.edit', $question) }}">{{ Str::limit($question->prompt, 180) }}</a>
                        <div class="record-meta-row">
                            <span class="meta-chip">{{ $question->options_count }} đáp án</span>
                            <span class="meta-chip">{{ $question->seconds }} giây</span>
                            @forelse ($question->quizzes as $linkedQuiz)
                                <a class="quiz-pill" href="{{ route('eduquiz.staff.quizzes.edit', $linkedQuiz) }}" title="{{ $linkedQuiz->title }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                                    <span>{{ $linkedQuiz->title }}</span>
                                </a>
                            @empty
                                <span class="meta-chip is-unlinked">Chưa gắn bộ đề</span>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="actions record-actions">
                    <a class="button quiet sm" href="{{ route('eduquiz.staff.questions.edit', $question) }}">Chỉnh sửa</a>
                    <form method="post" action="{{ route('eduquiz.staff.questions.copy', $question) }}">
                        @csrf
                        <button class="button quiet sm" type="submit">Nhân bản</button>
                    </form>
                    <form method="post" action="{{ route('eduquiz.staff.questions.delete', $question) }}"
                        data-confirm="Xóa câu hỏi này khỏi ngân hàng và các bộ đề? Các phiên thi đã tạo vẫn giữ nguyên.">
                        @csrf
                        @method('DELETE')
                        <button class="button danger-outline sm" type="submit">Xóa câu hỏi</button>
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
