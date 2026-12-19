@extends('eduquiz.layout', ['title' => 'Đánh giá bài giảng', 'staff' => true])

@section('content')
@php
    $filterParams = request()->only('q', 'session', 'course', 'from', 'to');
    $hasFilter = collect($filterParams)->contains(fn ($value) => filled($value));
    $ratingFilter = (string) request('rating', '');
    $withComment = request()->boolean('with_comment');
@endphp

<header class="section-head">
    <div class="room-head-brand">
        @if ($selectedRoom?->company_logo)
            <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $selectedRoom) }}" alt="Logo {{ $selectedRoom->company_name ?: 'doanh nghiệp' }}">
        @endif
        <div>
            <h1>Đánh giá bài giảng</h1>
            @if ($selectedRoom)
                <p class="muted">
                    @if ($selectedRoom->company_name)Doanh nghiệp: <strong>{{ $selectedRoom->company_name }}</strong> · @endif
                    {{ $selectedRoom->title }} (PIN {{ $selectedRoom->pin }})
                </p>
            @else
                <p class="muted">Tổng hợp mức độ hài lòng và góp ý của học viên sau khi hoàn thành bài kiểm tra.</p>
            @endif
        </div>
    </div>
    <div class="actions">
        <a class="button quiet" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx'] + $filterParams) }}">Xuất Excel</a>
        <a class="button primary" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf'] + $filterParams) }}">Xuất PDF</a>
    </div>
</header>

<nav class="view-switch" aria-label="Chế độ xem báo cáo">
    <a href="{{ route('eduquiz.staff.results', $filterParams) }}">Kết quả &amp; Thống kê</a>
    <a href="{{ route('eduquiz.staff.participants', $filterParams) }}">Danh sách học viên</a>
    <span aria-current="page">Đánh giá bài giảng @if($feedbackAnalytics['responded'] > 0)({{ $feedbackAnalytics['responded'] }})@endif</span>
</nav>

<section class="card">
    <form class="stack" method="get">
        @if ($ratingFilter !== '')
            <input type="hidden" name="rating" value="{{ $ratingFilter }}">
        @endif
        @if ($withComment)
            <input type="hidden" name="with_comment" value="1">
        @endif
        <div class="field-grid three">
            <label>Tên, email, công ty hoặc nội dung góp ý
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Tìm học viên hoặc từ khóa góp ý..." maxlength="150">
            </label>
            <label>Khóa đào tạo
                <select name="course">
                    <option value="">Tất cả</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected(request('course') == $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
            </label>
            <label>Phiên thi
                <select name="session">
                    <option value="">Tất cả</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected(request('session') == $room->id)>
                            {{ \Illuminate\Support\Str::limit($room->title, 52) }} · {{ $room->pin }}@if($room->company_name) · {{ \Illuminate\Support\Str::limit($room->company_name, 30) }}@endif{{ $room->trashed() ? ' (đã xóa)' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Ngày tạo phiên từ<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>Đến ngày<input type="date" name="to" value="{{ request('to') }}"></label>
        </div>
        <div class="actions">
            <button class="button primary" type="submit">Áp dụng bộ lọc</button>
            @if ($hasFilter || $ratingFilter !== '' || $withComment)
                <a class="button quiet" href="{{ route('eduquiz.staff.feedbacks') }}">Xóa bộ lọc</a>
            @endif
            <span class="muted">{{ $feedbackAnalytics['responded'] }} đánh giá từ {{ $feedbackAnalytics['total_participants'] }} học viên</span>
        </div>
    </form>
</section>

<div class="metrics four">
    <div class="card metric metric-highlight">
        <span class="muted">Điểm hài lòng trung bình</span>
        <strong>
            @if ($feedbackAnalytics['average'] === null)
                —
            @else
                {{ number_format($feedbackAnalytics['average'], 1, ',', '.') }}<span class="metric-unit">/5</span>
            @endif
        </strong>
        @if ($feedbackAnalytics['average'] !== null)
            @php $roundedStars = (int) round($feedbackAnalytics['average']); @endphp
            <span class="feedback-stars-inline" aria-label="{{ $feedbackAnalytics['average'] }} trên 5 sao">
                {{ str_repeat('★', $roundedStars) . str_repeat('☆', max(0, 5 - $roundedStars)) }}
            </span>
        @endif
    </div>
    <div class="card metric">
        <span class="muted">Tỉ lệ phản hồi</span>
        <strong>{{ number_format($feedbackAnalytics['response_rate'], 1, ',', '.') }}%</strong>
        <span class="muted small">{{ $feedbackAnalytics['responded'] }} / {{ $feedbackAnalytics['total_participants'] }} học viên</span>
    </div>
    <div class="card metric">
        <span class="muted">Hài lòng cao (4–5 sao)</span>
        <strong>
            {{ $feedbackAnalytics['satisfied_rate'] === null ? '—' : number_format($feedbackAnalytics['satisfied_rate'], 1, ',', '.').'%' }}
        </strong>
        <span class="muted small">{{ $feedbackAnalytics['satisfied_count'] }} lượt đánh giá 4–5★</span>
    </div>
    <div class="card metric">
        <span class="muted">Góp ý chi tiết</span>
        <strong>{{ $feedbackAnalytics['comment_count'] }}</strong>
        <span class="muted small">
            @if ($feedbackAnalytics['responded'] > 0)
                {{ number_format(round(100 * $feedbackAnalytics['comment_count'] / $feedbackAnalytics['responded'], 1), 1, ',', '.') }}% có để lại nhận xét
            @else
                Chưa có nhận xét
            @endif
        </span>
    </div>
</div>

@if ($feedbackAnalytics['responded'] > 0)
    <section class="card analytics-card" aria-label="Phân bố mức đánh giá">
        <div class="card-header">
            <div>
                <h2>Phân bố mức đánh giá (1 – 5 sao)</h2>
                <p class="muted small">Thống kê dựa trên {{ $feedbackAnalytics['responded'] }} lượt phản hồi của học viên trong phạm vi lọc.</p>
            </div>
        </div>
        <div class="dist-grid">
            @foreach ($feedbackAnalytics['distribution'] as $band)
                <div class="dist-row feedback-dist-row {{ $band['is_peak'] ? 'is-peak' : '' }}">
                    <span class="dist-label feedback-dist-label">
                        <strong>{{ $band['stars'] }}</strong> <span class="feedback-star-char" aria-hidden="true">★</span>
                    </span>
                    <div class="dist-track" aria-hidden="true">
                        <div class="dist-bar feedback-dist-bar" style="width: {{ $band['percent'] }}%"></div>
                    </div>
                    <span class="dist-value">{{ $band['count'] }} lượt ({{ number_format($band['percent'], 1, ',', '.') }}%)</span>
                </div>
            @endforeach
        </div>
    </section>
@endif

<section class="card stack" aria-label="Danh sách phản hồi của học viên">
    <div class="card-header" style="margin-bottom: 0;">
        <div>
            <h2>Phản hồi từ học viên ({{ $rows->total() }})</h2>
            <p class="muted small">Hiển thị đầy đủ nội dung góp ý, sắp xếp theo thời gian mới nhất.</p>
        </div>
        <div class="feedback-quick-filters" role="group" aria-label="Lọc nhanh đánh giá">
            @php
                $baseLink = $filterParams + ($withComment ? ['with_comment' => 1] : []);
            @endphp
            <a class="feedback-filter-chip {{ $ratingFilter === '' && ! $withComment ? 'is-active' : '' }}"
               href="{{ route('eduquiz.staff.feedbacks', $filterParams) }}">Tất cả</a>
            <a class="feedback-filter-chip {{ $ratingFilter === '5' ? 'is-active' : '' }}"
               href="{{ route('eduquiz.staff.feedbacks', $baseLink + ['rating' => '5']) }}">★ 5 sao</a>
            <a class="feedback-filter-chip {{ $ratingFilter === '4' ? 'is-active' : '' }}"
               href="{{ route('eduquiz.staff.feedbacks', $baseLink + ['rating' => '4']) }}">★ 4 sao</a>
            <a class="feedback-filter-chip {{ $ratingFilter === 'low' ? 'is-active' : '' }}"
               href="{{ route('eduquiz.staff.feedbacks', $baseLink + ['rating' => 'low']) }}">≤ 3 sao</a>
            <a class="feedback-filter-chip {{ $withComment ? 'is-active' : '' }}"
               href="{{ route('eduquiz.staff.feedbacks', $filterParams + ($ratingFilter !== '' ? ['rating' => $ratingFilter] : []) + ($withComment ? [] : ['with_comment' => 1])) }}">
                Chỉ xem có góp ý
            </a>
        </div>
    </div>

    @if ($rows->isNotEmpty())
        <div class="feedback-card-list">
            @foreach ($rows as $row)
                @php
                    $stars = (int) $row->feedback_rating;
                    $submittedAt = $row->feedback_submitted_at
                        ? \Carbon\CarbonImmutable::parse($row->feedback_submitted_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')
                        : '';
                @endphp
                <article class="feedback-entry-card {{ $stars <= 3 ? 'is-low' : '' }}">
                    <div class="feedback-entry-head">
                        <div class="feedback-entry-author">
                            <div class="feedback-entry-title-row">
                                <strong>{{ $row->name }}</strong>
                                <span class="feedback-star-pill {{ $stars <= 3 ? 'is-low' : '' }}">
                                    {{ str_repeat('★', $stars) . str_repeat('☆', max(0, 5 - $stars)) }} · {{ $stars }}/5
                                </span>
                            </div>
                            <div class="record-meta-row">
                                @if ($row->job_title)<span class="meta-chip">{{ $row->job_title }}</span>@endif
                                @if ($row->company)<span class="meta-chip">{{ $row->company }}</span>@endif
                                <span class="meta-chip">{{ $row->title }} · PIN {{ $row->pin }}</span>
                                @if ($row->course_title)<span class="meta-chip">{{ $row->course_title }}</span>@endif
                            </div>
                        </div>
                        <div class="feedback-entry-side">
                            @if ($submittedAt)
                                <span class="muted small">{{ $submittedAt }}</span>
                            @endif
                            @if ($row->latest_attempt_id)
                                <a class="button quiet sm" href="{{ route('eduquiz.staff.results.detail', $row->latest_attempt_id) }}">Xem bài làm</a>
                            @endif
                        </div>
                    </div>
                    @if (filled($row->feedback_comment))
                        <p class="feedback-entry-comment">{{ $row->feedback_comment }}</p>
                    @else
                        <p class="feedback-entry-empty">Học viên chỉ chọn mức sao, không để lại nhận xét bổ sung.</p>
                    @endif
                </article>
            @endforeach
        </div>
        @include('eduquiz.admin.pagination', ['page' => $rows])
    @else
        <div class="empty-state">
            Chưa có đánh giá bài giảng nào phù hợp với bộ lọc hiện tại.
        </div>
    @endif
</section>
@endsection
