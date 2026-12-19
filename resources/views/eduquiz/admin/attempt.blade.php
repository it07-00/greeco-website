@extends('eduquiz.layout', ['title' => 'Chi tiết lượt làm bài', 'staff' => true])

@section('content')
<header class="section-head">
    <div>
        <a class="back" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">← Kết quả phiên thi</a>
        <h1>{{ $attempt->participant->name }}</h1>
        <div class="record-meta-row" style="margin-top: 8px;">
            <span class="meta-chip">{{ $room->title }}</span>
            <span class="meta-chip">PIN {{ $room->pin }}</span>
            <span class="meta-chip">Lượt {{ $attempt->attempt }}</span>
        </div>
    </div>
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

<section class="card stack">
    <div class="participant-meta-grid">
        <div><span class="muted small">Email</span><strong>{{ $attempt->participant->email ?: '—' }}</strong></div>
        <div><span class="muted small">Số điện thoại</span><strong>{{ $attempt->participant->phone ?: '—' }}</strong></div>
        <div><span class="muted small">Chức vụ</span><strong>{{ $attempt->participant->job_title ?: '—' }}</strong></div>
        @if ($attempt->participant->company || $room->company_name)
            <div><span class="muted small">Công ty / Đơn vị</span><strong>{{ $attempt->participant->company ?: $room->company_name }}</strong></div>
        @endif
        <div>
            <span class="muted small">Thỏa thuận dữ liệu cá nhân</span>
            <strong>{{ $attempt->participant->consent_accepted_at ? 'Đã đồng ý ('.$attempt->participant->consent_accepted_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i').')' : 'Đã đồng ý' }}</strong>
        </div>
        @if ($attempt->result)
            <div><span class="muted small">Thời gian hoàn thành</span><strong>{{ $attempt->result->elapsed_seconds }} giây</strong></div>
        @endif
    </div>

    @if ($attempt->participant->feedback_submitted_at)
        <div class="feedback-detail-box">
            <div class="feedback-detail-head">
                <strong>Đánh giá bài giảng của học viên</strong>
                <span class="feedback-star-pill">★ {{ $attempt->participant->feedback_rating }}/5 sao · {{ $attempt->participant->feedback_submitted_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</span>
            </div>
            @if ($attempt->participant->feedback_comment)
                <p style="white-space: pre-line;">{{ $attempt->participant->feedback_comment }}</p>
            @else
                <p class="muted small">Học viên không để lại nhận xét bổ sung.</p>
            @endif
        </div>
    @endif

    <div class="review-list">
        @php
            $answers = $attempt->answers->keyBy('position');
        @endphp
        @foreach ($room->questions as $position => $question)
            @php
                $answer = $answers->get($position);
                $picked = $answer && ! empty($answer->choices) ? array_map('intval', $answer->choices) : [];
            @endphp
            <article class="review-card {{ $answer && ! empty($picked) ? ($answer->correct ? 'is-correct' : 'is-wrong') : 'is-unanswered' }}">
                <div class="review-card-head">
                    <span class="review-qnum">Câu {{ $position + 1 }} / {{ count($room->questions) }}</span>
                    @if ($answer && ! empty($picked))
                        <span class="review-status {{ $answer->correct ? 'high' : 'low' }}">
                            {{ $answer->correct ? 'Đúng' : 'Sai' }} · {{ $answer->elapsed_seconds }} giây
                        </span>
                    @else
                        <span class="review-status muted">Chưa trả lời</span>
                    @endif
                </div>
                <h3 class="review-prompt">{{ $question['prompt'] }}</h3>
                <ul class="review-options">
                    @foreach ($question['options'] as $optIdx => $opt)
                        @php
                            $isPicked = in_array($optIdx, $picked, true);
                            $isRight = ! empty($opt['correct']);
                            $cleanOpt = preg_replace('/^[A-Fa-f]\s*[.):-]\s+/u', '', (string) ($opt['text'] ?? ''));
                        @endphp
                        <li class="review-option {{ $isRight ? 'is-right' : '' }} {{ $isPicked && ! $isRight ? 'is-picked-wrong' : '' }}">
                            <span>{{ 'ABCDEF'[$optIdx] ?? ($optIdx + 1) }}. {{ $cleanOpt }}</span>
                            @if ($isPicked && $isRight)
                                <span class="review-tag right">Học viên chọn · Đúng</span>
                            @elseif ($isRight)
                                <span class="review-tag right">Đáp án đúng</span>
                            @elseif ($isPicked)
                                <span class="review-tag wrong">Học viên chọn</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if (! empty($question['explanation']))
                    <p class="review-explanation">Giải thích: {{ $question['explanation'] }}</p>
                @endif
            </article>
        @endforeach
    </div>
</section>
@endsection
