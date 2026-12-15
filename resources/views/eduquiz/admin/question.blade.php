@extends('eduquiz.layout', ['title' => $question ? 'Sửa câu hỏi' : 'Tạo câu hỏi', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <a class="back" href="{{ route('eduquiz.staff.questions') }}">← Ngân hàng câu hỏi</a>
        <h1>{{ $question ? 'Sửa câu hỏi' : 'Tạo câu hỏi mới' }}</h1>
    </div>
</header>

<form class="card stack" method="post" enctype="multipart/form-data" action="{{ route('eduquiz.staff.questions.save', $question) }}">
    @csrf
    <label>Nội dung câu hỏi <span class="req-mark" aria-hidden="true">*</span>
        <textarea name="prompt" rows="3" maxlength="2500" placeholder="Nhập nội dung câu hỏi trắc nghiệm..." required>{{ old('prompt', $question?->prompt) }}</textarea>
    </label>

    <fieldset class="stack">
        <legend>Phương án trả lời</legend>
        <p class="muted small">Nhập từ 2 đến 6 phương án và đánh dấu ít nhất một đáp án đúng. Nếu chọn nhiều hơn một đáp án đúng, câu hỏi sẽ tự chuyển sang dạng chọn nhiều đáp án.</p>
        @php
            $options = old('options', $question?->options->toArray() ?? []);
        @endphp
        <div class="field-grid">
            @foreach (str_split('ABCDEF') as $index => $letter)
                <div class="option-field">
                    <label>Phương án {{ $letter }}
                        <input name="options[{{ $index }}][text]" value="{{ $options[$index]['text'] ?? '' }}" placeholder="Nội dung phương án {{ $letter }}..." maxlength="500">
                    </label>
                    <label class="checkbox">
                        <input type="checkbox" name="options[{{ $index }}][correct]" value="1" @checked($options[$index]['correct'] ?? false)>
                        <span>{{ $letter }} đúng</span>
                    </label>
                </div>
            @endforeach
        </div>
    </fieldset>

    <div class="field-grid">
        <label>Thời gian trả lời cho chế độ Live (giây)
            <input type="number" name="seconds" min="5" max="600" value="{{ old('seconds', $question?->seconds ?? 30) }}" required>
        </label>
        <label>Ảnh minh họa (PNG, JPG, WEBP · tối đa 4 MB)
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
        </label>
    </div>

    @if ($question?->image)
        <div class="room-logo-preview">
            <img class="question-image" style="margin: 0; max-height: 160px;" src="{{ route('eduquiz.staff.questions.image', $question) }}" alt="Ảnh minh họa hiện tại">
            <label class="checkbox">
                <input type="checkbox" name="remove_image" value="1">
                <span>Xóa ảnh khỏi phiên bản hiện tại</span>
            </label>
        </div>
    @endif

    <label>Giải thích đáp án (hiển thị sau khi nộp bài / mở đáp án)
        <textarea name="explanation" rows="3" maxlength="3500" placeholder="Giải thích ngắn gọn căn cứ hoặc lý do chọn đáp án đúng...">{{ old('explanation', $question?->explanation) }}</textarea>
    </label>

    <fieldset class="stack">
        <legend>Liên kết với bộ đề thi</legend>
        <input type="hidden" name="sync_quizzes" value="1">
        <p class="muted small">Đánh dấu các bộ đề muốn gắn câu hỏi này ngay khi lưu, hoặc tạo nhanh một bộ đề mới bên dưới.</p>
        @php
            $checkedQuizIds = array_map('intval', old('quiz_ids', $selectedQuizIds ?? []));
        @endphp
        @if ($quizzes->isNotEmpty())
            <div class="quiz-check-grid">
                @foreach ($quizzes as $quizItem)
                    <label class="checkbox quiz-check-item">
                        <input type="checkbox" name="quiz_ids[]" value="{{ $quizItem->id }}" @checked(in_array($quizItem->id, $checkedQuizIds, true))>
                        <span>{{ $quizItem->title }}</span>
                    </label>
                @endforeach
            </div>
        @else
            <p class="muted small">Chưa có bộ đề nào. Bạn có thể nhập tên bộ đề mới bên dưới để tạo và gắn luôn.</p>
        @endif
        <label>Tạo nhanh bộ đề mới và gắn câu hỏi này (tùy chọn)
            <input type="text" name="new_quiz_title" value="{{ old('new_quiz_title') }}" placeholder="VD: Bộ đề kiểm tra ESG cơ bản" maxlength="255">
        </label>
    </fieldset>

    <div class="actions">
        <button class="button primary" type="submit">Lưu câu hỏi</button>
        <a class="button quiet" href="{{ route('eduquiz.staff.questions') }}">Hủy</a>
    </div>
</form>

@if ($question)
    <section class="card">
        <div class="card-header" style="margin-bottom: 8px;">
            <h2>Lịch sử chỉnh sửa</h2>
        </div>
        @foreach ($revisions as $revision)
            @php
                $content = json_decode($revision->content, true);
            @endphp
            <details class="revision">
                <summary>{{ \Carbon\Carbon::parse($revision->created_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }} · {{ $revision->name ?? 'Tài khoản đã xóa' }}</summary>
                <div class="stack" style="gap: 8px; padding-bottom: 8px;">
                    <p><strong>{{ $content['prompt'] }}</strong> · <span class="muted small">{{ $content['seconds'] }} giây</span></p>
                    <ul class="room-preview-options">
                        @foreach ($content['options'] as $optIdx => $option)
                            <li class="{{ $option['correct'] ? 'is-correct' : '' }}">
                                <span>{{ 'ABCDEF'[$optIdx] ?? ($optIdx + 1) }}. {{ $option['text'] }}</span>
                                @if ($option['correct'])
                                    <span class="review-tag right">Đúng</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($content['explanation'])
                        <p class="muted small">Giải thích: {{ $content['explanation'] }}</p>
                    @endif
                </div>
            </details>
        @endforeach
        @include('eduquiz.admin.pagination', ['page' => $revisions])
    </section>
@endif
@endsection

