@extends('eduquiz.layout', ['title' => 'Chi tiết lượt làm bài', 'staff' => true])

@section('content')
<header class="section-head">
    <div><a class="back" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">← Kết quả phiên thi</a><h1>{{ $attempt->participant->name }}</h1>
        <p class="muted">{{ $room->title }} · PIN {{ $room->pin }} · Lượt {{ $attempt->attempt }}</p></div>
    <div class="actions">
        <span class="status-badge">{{ $attempt->result ? $attempt->result->score.'/'.$attempt->result->total.' điểm' : 'Đang làm' }}</span>
        <form method="post" action="{{ route('eduquiz.staff.results.delete', $attempt->id) }}"
            data-confirm="Xóa vĩnh viễn kết quả lượt {{ $attempt->attempt }} của {{ $attempt->participant->name }}? Dữ liệu đã xóa sẽ không thể khôi phục.">
            @csrf
            @method('DELETE')
            <input type="hidden" name="redirect_to" value="session">
            <button class="button danger-outline sm" type="submit">Xóa kết quả</button>
        </form>
    </div>
</header>
<section class="card">
    <div class="participant-meta-grid">
        <div><span class="muted small">Email</span><strong>{{ $attempt->participant->email ?: '—' }}</strong></div>
        <div><span class="muted small">Số điện thoại</span><strong>{{ $attempt->participant->phone ?: '—' }}</strong></div>
        <div><span class="muted small">Chức vụ</span><strong>{{ $attempt->participant->job_title ?: '—' }}</strong></div>
        <div><span class="muted small">Công ty / Đơn vị</span><strong>{{ $attempt->participant->company ?: '—' }}</strong></div>
        <div>
            <span class="muted small">Thỏa thuận dữ liệu cá nhân</span>
            <strong>{{ $attempt->participant->consent_accepted_at ? 'Đã đồng ý ('.$attempt->participant->consent_accepted_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i').')' : 'Đã đồng ý' }}</strong>
        </div>
        @if ($attempt->result)
            <div><span class="muted small">Thời gian hoàn thành</span><strong>{{ $attempt->result->elapsed_seconds }} giây</strong></div>
        @endif
    </div>
    <ol class="answer-review">
        @php
            $answers = $attempt->answers->keyBy('position');
        @endphp
        @foreach ($room->questions as $position => $question)
            @php
                $answer = $answers->get($position);
                $picked = $answer && ! empty($answer->choices) ? $answer->choices : [];
                $correctTexts = collect($question['options'])
                    ->filter(fn ($opt) => ! empty($opt['correct']))
                    ->map(fn ($opt) => $opt['text'])
                    ->values()
                    ->all();
            @endphp
            <li class="{{ $answer && ! empty($picked) ? ($answer->correct ? 'is-correct' : 'is-wrong') : 'is-unanswered' }}">
                <div class="room-preview-head">
                    <strong>Câu {{ $position + 1 }}: {{ $question['prompt'] }}</strong>
                    @if ($answer && ! empty($picked))
                        <span class="review-status {{ $answer->correct ? 'high' : 'low' }}">
                            {{ $answer->correct ? 'Đúng' : 'Sai' }} · {{ $answer->elapsed_seconds }} giây
                        </span>
                    @else
                        <span class="review-status muted">Chưa trả lời</span>
                    @endif
                </div>
                @if (! empty($picked))
                    <p>
                        <span class="muted small">Học viên chọn:</span>
                        {{ implode(' · ', array_map(fn ($choice) => $question['options'][$choice]['text'] ?? ('#'.$choice), $picked)) }}
                    </p>
                @endif
                @if (! empty($correctTexts))
                    <p class="small">
                        <span class="muted">Đáp án đúng:</span>
                        <strong class="rate-text-high">{{ implode(' · ', $correctTexts) }}</strong>
                    </p>
                @endif
                @if (! empty($question['explanation']))
                    <p class="muted small">Giải thích: {{ $question['explanation'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
@endsection
