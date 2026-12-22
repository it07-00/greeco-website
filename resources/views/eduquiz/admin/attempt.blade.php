@extends('eduquiz.layout', ['title' => 'Chi tiết lượt làm bài', 'staff' => true])

@section('content')
<header class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2 mb-3">
    <div>
        <a class="btn btn-sm btn-light border mb-2" href="{{ route('eduquiz.staff.results', ['session' => $room->id]) }}">← Kết quả phiên thi</a>
        <h1 class="h4 fw-bold mb-2">{{ $attempt->participant->name }}</h1>
        <div class="d-flex flex-wrap gap-1">
            <span class="badge bg-light text-dark border text-wrap text-start">{{ $room->title }}</span>
            <span class="badge bg-light text-dark border">PIN {{ $room->pin }}</span>
            <span class="badge bg-light text-dark border">Lượt {{ $attempt->attempt }}</span>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
        <span class="badge bg-success py-2 px-3">{{ $attempt->result ? $attempt->result->score.'/'.$attempt->result->total.' điểm' : 'Đang làm' }}</span>
        <form method="post" action="{{ route('eduquiz.staff.results.delete', $attempt->id) }}" class="m-0"
            data-confirm="Xóa vĩnh viễn kết quả lượt {{ $attempt->attempt }} của {{ $attempt->participant->name }}? Dữ liệu đã xóa sẽ không thể khôi phục.">
            @csrf
            @method('DELETE')
            <input type="hidden" name="redirect_to" value="session">
            <button class="btn btn-sm btn-outline-danger" type="submit">Xóa kết quả</button>
        </form>
    </div>
</header>

<section class="card shadow-sm border rounded-3">
    <div class="card-body p-3 p-md-4 d-flex flex-column gap-3">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-2 p-3 bg-light border rounded-3 m-0">
            <div class="col">
                <span class="text-muted small d-block">Email</span>
                <strong class="small text-break">{{ $attempt->participant->email ?: '—' }}</strong>
            </div>
            <div class="col">
                <span class="text-muted small d-block">Số điện thoại</span>
                <strong class="small">{{ $attempt->participant->phone ?: '—' }}</strong>
            </div>
            <div class="col">
                <span class="text-muted small d-block">Chức vụ</span>
                <strong class="small">{{ $attempt->participant->job_title ?: '—' }}</strong>
            </div>
            @if ($attempt->participant->company || $room->company_name)
                <div class="col">
                    <span class="text-muted small d-block">Công ty / Đơn vị</span>
                    <strong class="small">{{ $attempt->participant->company ?: $room->company_name }}</strong>
                </div>
            @endif
            <div class="col">
                <span class="text-muted small d-block">Thỏa thuận dữ liệu cá nhân</span>
                <strong class="small">{{ $attempt->participant->consent_accepted_at ? 'Đã đồng ý ('.$attempt->participant->consent_accepted_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i').')' : 'Đã đồng ý' }}</strong>
            </div>
            @if ($attempt->result)
                <div class="col">
                    <span class="text-muted small d-block">Thời gian hoàn thành</span>
                    <strong class="small">{{ $attempt->result->elapsed_seconds }} giây</strong>
                </div>
            @endif
        </div>

        @if ($attempt->participant->feedback_submitted_at)
            <div class="alert alert-warning mb-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                    <strong>Đánh giá bài giảng của học viên</strong>
                    <span class="badge bg-warning text-dark border">★ {{ $attempt->participant->feedback_rating }}/5 sao · {{ $attempt->participant->feedback_submitted_at->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</span>
                </div>
                @if ($attempt->participant->feedback_comment)
                    <p class="mb-0 small text-dark" style="white-space: pre-line;">{{ $attempt->participant->feedback_comment }}</p>
                @else
                    <p class="mb-0 text-muted small">Học viên không để lại nhận xét bổ sung.</p>
                @endif
            </div>
        @endif

        <div class="d-flex flex-column gap-3">
            @php
                $answers = $attempt->answers->keyBy('position');
            @endphp
            @foreach ($room->questions as $position => $question)
                @php
                    $answer = $answers->get($position);
                    $picked = $answer && ! empty($answer->choices) ? array_map('intval', $answer->choices) : [];
                @endphp
                <article class="card border {{ $answer && ! empty($picked) ? ($answer->correct ? 'border-success' : 'border-danger') : '' }}">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="small fw-bold text-secondary text-uppercase">Câu {{ $position + 1 }} / {{ count($room->questions) }}</span>
                            @if ($answer && ! empty($picked))
                                <span class="badge {{ $answer->correct ? 'bg-success' : 'bg-danger' }}">
                                    {{ $answer->correct ? 'Đúng' : 'Sai' }} · {{ $answer->elapsed_seconds }} giây
                                </span>
                            @else
                                <span class="badge bg-secondary">Chưa trả lời</span>
                            @endif
                        </div>
                        <h3 class="h6 fw-bold mb-2 text-break" style="white-space: pre-line;">{{ $question['prompt'] }}</h3>
                        <ul class="list-group mb-0">
                            @foreach ($question['options'] as $optIdx => $opt)
                                @php
                                    $isPicked = in_array($optIdx, $picked, true);
                                    $isRight = ! empty($opt['correct']);
                                    $cleanOpt = preg_replace('/^[A-Fa-f]\s*[.):-]\s+/u', '', (string) ($opt['text'] ?? ''));
                                @endphp
                                <li class="list-group-item py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 {{ $isRight ? 'list-group-item-success fw-bold' : ($isPicked ? 'list-group-item-danger fw-bold' : '') }}">
                                    <span class="small text-break">{{ 'ABCDEF'[$optIdx] ?? ($optIdx + 1) }}. {{ $cleanOpt }}</span>
                                    @if ($isPicked && $isRight)
                                        <span class="badge bg-success">Học viên chọn · Đúng</span>
                                    @elseif ($isRight)
                                        <span class="badge bg-success">Đáp án đúng</span>
                                    @elseif ($isPicked)
                                        <span class="badge bg-danger">Học viên chọn</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if (! empty($question['explanation']))
                            <div class="mt-2 p-2 px-3 bg-light border rounded-3 small text-muted" style="white-space: pre-line;">Giải thích: {{ $question['explanation'] }}</div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endsection
