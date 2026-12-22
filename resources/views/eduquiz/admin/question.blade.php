@extends('eduquiz.layout', ['title' => $question ? 'Sửa câu hỏi' : 'Tạo câu hỏi', 'staff' => true])

@section('content')
<header class="mb-3">
    <a class="btn btn-sm btn-light border mb-2" href="{{ route('eduquiz.staff.questions') }}">← Ngân hàng câu hỏi</a>
    <h1 class="h4 fw-bold mb-0">{{ $question ? 'Sửa câu hỏi' : 'Tạo câu hỏi mới' }}</h1>
</header>

<form class="card shadow-sm border rounded-3 mb-3" method="post" enctype="multipart/form-data" action="{{ route('eduquiz.staff.questions.save', $question) }}">
    @csrf
    <div class="card-body p-3 p-md-4 d-flex flex-column gap-3">
        <div>
            <label class="form-label fw-bold mb-1">Nội dung câu hỏi <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea class="form-control" name="prompt" rows="3" maxlength="2500" placeholder="Nhập nội dung câu hỏi trắc nghiệm..." required>{{ old('prompt', $question?->prompt) }}</textarea>
        </div>

        <div class="p-3 bg-light border rounded-3">
            <div class="fw-bold mb-1">Phương án trả lời</div>
            <p class="text-muted small mb-3">Nhập từ 2 đến 6 phương án và đánh dấu ít nhất một đáp án đúng. Nếu chọn nhiều hơn một đáp án đúng, câu hỏi sẽ tự chuyển sang dạng chọn nhiều đáp án.</p>
            @php
                $options = old('options', $question?->options->toArray() ?? []);
            @endphp
            <div class="row g-2">
                @foreach (str_split('ABCDEF') as $index => $letter)
                    <div class="col-12 col-md-6">
                        <div class="p-2 bg-white border rounded-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label small fw-bold mb-0">Phương án {{ $letter }}</label>
                                <label class="form-check m-0 d-inline-flex align-items-center gap-1">
                                    <input class="form-check-input m-0" type="checkbox" name="options[{{ $index }}][correct]" value="1" @checked($options[$index]['correct'] ?? false)>
                                    <span class="form-check-label small fw-bold text-success">{{ $letter }} đúng</span>
                                </label>
                            </div>
                            <input class="form-control form-control-sm" name="options[{{ $index }}][text]" value="{{ $options[$index]['text'] ?? '' }}" placeholder="Nội dung phương án {{ $letter }}..." maxlength="500">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label fw-bold mb-1">Thời gian trả lời cho chế độ Live (giây)</label>
                <input class="form-control" type="number" name="seconds" min="5" max="600" value="{{ old('seconds', $question?->seconds ?? 30) }}" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label fw-bold mb-1">Ảnh minh họa (PNG, JPG, WEBP · tối đa 4 MB)</label>
                <input class="form-control" type="file" name="image" accept="image/png,image/jpeg,image/webp">
            </div>
        </div>

        @if ($question?->image)
            <div class="p-3 bg-light border rounded-3 d-flex flex-wrap align-items-center gap-3">
                <img class="img-thumbnail" style="max-height: 150px;" src="{{ route('eduquiz.staff.questions.image', $question) }}" alt="Ảnh minh họa hiện tại">
                <label class="form-check m-0 d-inline-flex align-items-center gap-2">
                    <input class="form-check-input m-0" type="checkbox" name="remove_image" value="1">
                    <span class="form-check-label small fw-bold text-danger">Xóa ảnh khỏi phiên bản hiện tại</span>
                </label>
            </div>
        @endif

        <div>
            <label class="form-label fw-bold mb-1">Giải thích đáp án (hiển thị sau khi nộp bài / mở đáp án)</label>
            <textarea class="form-control" name="explanation" rows="3" maxlength="3500" placeholder="Giải thích ngắn gọn căn cứ hoặc lý do chọn đáp án đúng...">{{ old('explanation', $question?->explanation) }}</textarea>
        </div>

        <div class="p-3 bg-light border rounded-3">
            <div class="fw-bold mb-1">Liên kết với bộ đề thi</div>
            <input type="hidden" name="sync_quizzes" value="1">
            <p class="text-muted small mb-2">Đánh dấu các bộ đề muốn gắn câu hỏi này ngay khi lưu, hoặc tạo nhanh một bộ đề mới bên dưới.</p>
            @php
                $checkedQuizIds = array_map('intval', old('quiz_ids', $selectedQuizIds ?? []));
            @endphp
            @if ($quizzes->isNotEmpty())
                <div class="row g-2 mb-3">
                    @foreach ($quizzes as $quizItem)
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="form-check bg-white border rounded-3 p-2 ps-4 m-0 d-flex align-items-start gap-2 h-100">
                                <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" name="quiz_ids[]" value="{{ $quizItem->id }}" @checked(in_array($quizItem->id, $checkedQuizIds, true))>
                                <span class="form-check-label small text-break">{{ $quizItem->title }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted small mb-2">Chưa có bộ đề nào. Bạn có thể nhập tên bộ đề mới bên dưới để tạo và gắn luôn.</p>
            @endif
            <div>
                <label class="form-label small fw-bold mb-1">Tạo nhanh bộ đề mới và gắn câu hỏi này (tùy chọn)</label>
                <input class="form-control" type="text" name="new_quiz_title" value="{{ old('new_quiz_title') }}" placeholder="VD: Bộ đề kiểm tra ESG cơ bản" maxlength="255">
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-success px-4" type="submit">Lưu câu hỏi</button>
            <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.questions') }}">Hủy</a>
        </div>
    </div>
</form>

@if ($question)
    <section class="card shadow-sm border rounded-3">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Lịch sử chỉnh sửa</h2>
        </div>
        <div class="card-body p-3">
            @foreach ($revisions as $revision)
                @php
                    $content = json_decode($revision->content, true);
                @endphp
                <details class="py-2 {{ !$loop->first ? 'border-top' : '' }}">
                    <summary class="fw-bold small">{{ \Carbon\Carbon::parse($revision->created_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }} · {{ $revision->name ?? 'Tài khoản đã xóa' }}</summary>
                    <div class="mt-2">
                        <p class="mb-2"><strong>{{ $content['prompt'] }}</strong> · <span class="text-muted small">{{ $content['seconds'] }} giây</span></p>
                        <ul class="list-group mb-2">
                            @foreach ($content['options'] as $optIdx => $option)
                                <li class="list-group-item py-2 d-flex align-items-center justify-content-between gap-2 {{ $option['correct'] ? 'list-group-item-success' : '' }}">
                                    <span class="small">{{ 'ABCDEF'[$optIdx] ?? ($optIdx + 1) }}. {{ $option['text'] }}</span>
                                    @if ($option['correct'])
                                        <span class="badge bg-success">Đúng</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($content['explanation'])
                            <p class="text-muted small mb-0">Giải thích: {{ $content['explanation'] }}</p>
                        @endif
                    </div>
                </details>
            @endforeach
            @include('eduquiz.admin.pagination', ['page' => $revisions])
        </div>
    </section>
@endif
@endsection
