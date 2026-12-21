@extends('eduquiz.layout', ['title' => 'Bộ đề thi', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <h1>Bộ đề thi</h1>
        <p class="muted">Hiện có <strong>{{ $quizzes->total() }}</strong> bộ đề{{ request('course') ? ' trong khóa đang lọc' : '' }}.</p>
    </div>
    <div class="actions">
        @if ($quizzes->total())
            <form method="post" action="{{ route('eduquiz.staff.quizzes.delete-all') }}"
                data-confirm="Bạn có chắc muốn xóa tất cả bộ đề trong phạm vi quản lý, kể cả ngoài khóa đang lọc? Ngân hàng câu hỏi, các phiên thi đã tạo và kết quả vẫn được giữ.">
                @csrf
                @method('DELETE')
                <button class="button danger-outline" type="submit">Xóa tất cả bộ đề</button>
            </form>
        @endif
        <a class="button quiet" href="{{ route('eduquiz.staff.guide') }}">Quy trình</a>
        <a class="button primary" href="{{ route('eduquiz.staff.quizzes.edit', ['course' => request('course')]) }}">+ Tạo bộ đề</a>
    </div>
</header>

<section class="card" data-bulk-scope="bộ đề">
    <div class="toolbar-row">
        <form class="toolbar-search" method="get">
            @if (request('course'))
                <input type="hidden" name="course" value="{{ request('course') }}">
            @endif
            <label class="toolbar-search-input">Tìm kiếm bộ đề
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nhập tên bộ đề cần tìm..." maxlength="150">
            </label>
            <div class="toolbar-actions">
                <button class="button primary" type="submit">Tìm kiếm</button>
                @if (request('q') || request('course'))
                    <a class="button quiet" href="{{ route('eduquiz.staff.quizzes') }}">Hiện tất cả</a>
                @endif
            </div>
        </form>
    </div>

    @if ($quizzes->isNotEmpty())
        <div class="bulk-bar" data-bulk-bar>
            <div class="bulk-bar-left">
                <label class="checkbox bulk-select-all">
                    <input type="checkbox" data-bulk-all>
                    <span>Chọn tất cả trang này ({{ $quizzes->count() }})</span>
                </label>
                <span class="bulk-count-pill" data-bulk-count>Đã chọn 0</span>
            </div>
            <div class="bulk-bar-right">
                <button type="button" class="button quiet sm" data-bulk-clear hidden>Bỏ chọn</button>
                @if (! empty($courses) && $courses->isNotEmpty())
                    <form class="bulk-attach-inline" method="post" action="{{ route('eduquiz.staff.quizzes.bulk-course') }}" data-bulk-extra-form>
                        @csrf
                        <div data-bulk-extra-inputs></div>
                        <select name="course_id" required aria-label="Chọn khóa đào tạo để gán">
                            <option value="">Chọn khóa đào tạo…</option>
                            <option value="none">— Gỡ liên kết khóa đào tạo —</option>
                            @foreach ($courses as $courseItem)
                                <option value="{{ $courseItem->id }}">{{ $courseItem->title }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="button quiet sm" data-bulk-extra-submit disabled>Gán khóa học</button>
                    </form>
                @endif
                <form method="post" action="{{ route('eduquiz.staff.quizzes.bulk-delete') }}" data-bulk-form
                    data-confirm-template="Xóa {count} bộ đề đã chọn? Ngân hàng câu hỏi, các phiên thi đã tạo và kết quả vẫn được giữ.">
                    @csrf
                    @method('DELETE')
                    <div data-bulk-inputs></div>
                    <button type="submit" class="button danger sm" data-bulk-submit disabled>Xóa đã chọn</button>
                </form>
            </div>
        </div>
    @endif

    <ul class="record-list">
        @forelse ($quizzes as $quiz)
            <li data-bulk-row>
                <div class="record-main">
                    <input type="checkbox" class="record-check" value="{{ $quiz->id }}" data-bulk-item aria-label="Chọn bộ đề {{ $quiz->title }}">
                    <div class="record-body">
                        <a class="record-title" href="{{ route('eduquiz.staff.quizzes.edit', $quiz) }}">{{ $quiz->title }}</a>
                        <div class="record-meta-row">
                            <span class="meta-chip">{{ $quiz->questions_count }} câu hỏi</span>
                            @if ($quiz->course)
                                <span class="quiz-pill" title="{{ $quiz->course->title }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7l10-4 10 4-10 4Z"/><path d="M6 9v6c0 1.7 2.7 3 6 3s6-1.3 6-3V9"/></svg>
                                    <span>{{ $quiz->course->title }}</span>
                                </span>
                            @else
                                <span class="meta-chip is-unlinked">Chưa gán khóa đào tạo</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="actions record-actions">
                    @if ($quiz->questions_count > 0)
                        <a class="button primary sm" href="{{ route('eduquiz.staff.rooms', ['quiz' => $quiz->id]) }}">Mở phòng thi</a>
                    @endif
                    <a class="button quiet sm" href="{{ route('eduquiz.staff.quizzes.edit', $quiz) }}">Chỉnh sửa</a>
                    <form method="post" action="{{ route('eduquiz.staff.quizzes.copy', $quiz) }}">
                        @csrf
                        <button class="button quiet sm" type="submit">Nhân bản</button>
                    </form>
                    <form method="post" action="{{ route('eduquiz.staff.quizzes.delete', $quiz) }}"
                        data-confirm="Xóa bộ đề này? Ngân hàng câu hỏi, các phiên thi đã tạo và kết quả vẫn được giữ.">
                        @csrf
                        @method('DELETE')
                        <button class="button danger-outline sm" type="submit">Xóa bộ đề</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="empty-state">Chưa có bộ đề nào. Hãy tạo bộ đề từ ngân hàng câu hỏi.</li>
        @endforelse
    </ul>
    @include('eduquiz.admin.pagination', ['page' => $quizzes])
</section>
@endsection
