@extends('eduquiz.layout', ['title' => 'Đánh giá bài giảng', 'staff' => true])

@section('content')
@php
    $filterParams = request()->only('q', 'session', 'course', 'from', 'to');
    $hasFilter = collect($filterParams)->contains(fn ($value) => filled($value));
    $ratingFilter = (string) request('rating', '');
    $withComment = request()->boolean('with_comment');
@endphp

<header class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 min-w-0">
        @if ($selectedRoom?->company_logo)
            <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $selectedRoom) }}" alt="Logo {{ $selectedRoom->company_name ?: 'doanh nghiệp' }}">
        @endif
        <div class="min-w-0">
            <h1 class="h4 fw-bold mb-1">Đánh giá bài giảng</h1>
            @if ($selectedRoom)
                <p class="text-muted small mb-0">
                    @if ($selectedRoom->company_name)Doanh nghiệp: <strong>{{ $selectedRoom->company_name }}</strong> · @endif
                    {{ $selectedRoom->title }} (PIN {{ $selectedRoom->pin }})
                </p>
            @else
                <p class="text-muted small mb-0">Tổng hợp mức độ hài lòng và góp ý của học viên sau khi hoàn thành bài kiểm tra.</p>
            @endif
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx'] + $filterParams) }}">Xuất Excel</a>
        <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf'] + $filterParams) }}">Xuất PDF</a>
    </div>
</header>

<nav class="nav nav-pills nav-fill flex-column flex-sm-row bg-white border rounded-3 p-1 mb-3 shadow-sm" aria-label="Chế độ xem báo cáo">
    <a class="nav-link text-dark fw-bold" href="{{ route('eduquiz.staff.results', $filterParams) }}">Kết quả &amp; Thống kê</a>
    <a class="nav-link text-dark fw-bold" href="{{ route('eduquiz.staff.participants', $filterParams) }}">Danh sách học viên</a>
    <span class="nav-link active bg-success text-white fw-bold" aria-current="page">Đánh giá bài giảng @if($feedbackAnalytics['responded'] > 0)({{ $feedbackAnalytics['responded'] }})@endif</span>
</nav>

<section class="card shadow-sm border rounded-3 mb-3">
    <div class="card-body p-3">
        <form method="get">
            @if ($ratingFilter !== '')
                <input type="hidden" name="rating" value="{{ $ratingFilter }}">
            @endif
            @if ($withComment)
                <input type="hidden" name="with_comment" value="1">
            @endif
            <div class="row g-2">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Tên, email, công ty hoặc nội dung góp ý</label>
                    <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Tìm học viên hoặc từ khóa góp ý..." maxlength="150">
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label small fw-bold mb-1">Khóa đào tạo</label>
                    <select class="form-select" name="course">
                        <option value="">Tất cả</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected(request('course') == $course->id)>{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label small fw-bold mb-1">Phiên thi</label>
                    <select class="form-select" name="session">
                        <option value="">Tất cả</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(request('session') == $room->id)>
                                {{ \Illuminate\Support\Str::limit($room->title, 52) }} · {{ $room->pin }}@if($room->company_name) · {{ \Illuminate\Support\Str::limit($room->company_name, 30) }}@endif{{ $room->trashed() ? ' (đã xóa)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1">Ngày tạo phiên từ</label>
                    <input class="form-control" type="date" name="from" value="{{ request('from') }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1">Đến ngày</label>
                    <input class="form-control" type="date" name="to" value="{{ request('to') }}">
                </div>
                <div class="col-12 col-md-6 d-flex flex-wrap align-items-end gap-2">
                    <button class="btn btn-success" type="submit">Áp dụng bộ lọc</button>
                    @if ($hasFilter || $ratingFilter !== '' || $withComment)
                        <a class="btn btn-outline-secondary" href="{{ route('eduquiz.staff.feedbacks') }}">Xóa bộ lọc</a>
                    @endif
                    <span class="text-muted small ms-auto align-self-center">{{ $feedbackAnalytics['responded'] }} đánh giá từ {{ $feedbackAnalytics['total_participants'] }} học viên</span>
                </div>
            </div>
        </form>
    </div>
</section>

<div class="row row-cols-2 row-cols-lg-4 g-2 g-md-3 mb-3">
    <div class="col">
        <div class="card h-100 shadow-sm border-success rounded-3 bg-success-soft">
            <div class="card-body p-3">
                <span class="text-success small fw-bold text-uppercase d-block">Điểm hài lòng trung bình</span>
                <strong class="fs-3 fw-bold d-block">
                    @if ($feedbackAnalytics['average'] === null)
                        —
                    @else
                        {{ number_format($feedbackAnalytics['average'], 1, ',', '.') }}<span class="fs-6 text-success">/5</span>
                    @endif
                </strong>
                @if ($feedbackAnalytics['average'] !== null)
                    @php $roundedStars = (int) round($feedbackAnalytics['average']); @endphp
                    <span class="text-warning fw-bold" aria-label="{{ $feedbackAnalytics['average'] }} trên 5 sao">
                        {{ str_repeat('★', $roundedStars) . str_repeat('☆', max(0, 5 - $roundedStars)) }}
                    </span>
                @endif
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100 shadow-sm border rounded-3">
            <div class="card-body p-3">
                <span class="text-muted small fw-bold text-uppercase d-block">Tỉ lệ phản hồi</span>
                <strong class="fs-3 fw-bold d-block">{{ number_format($feedbackAnalytics['response_rate'], 1, ',', '.') }}%</strong>
                <span class="text-muted small">{{ $feedbackAnalytics['responded'] }} / {{ $feedbackAnalytics['total_participants'] }} học viên</span>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100 shadow-sm border rounded-3">
            <div class="card-body p-3">
                <span class="text-muted small fw-bold text-uppercase d-block">Hài lòng cao (4–5 sao)</span>
                <strong class="fs-3 fw-bold d-block">
                    {{ $feedbackAnalytics['satisfied_rate'] === null ? '—' : number_format($feedbackAnalytics['satisfied_rate'], 1, ',', '.').'%' }}
                </strong>
                <span class="text-muted small">{{ $feedbackAnalytics['satisfied_count'] }} lượt đánh giá 4–5★</span>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card h-100 shadow-sm border rounded-3">
            <div class="card-body p-3">
                <span class="text-muted small fw-bold text-uppercase d-block">Góp ý chi tiết</span>
                <strong class="fs-3 fw-bold d-block">{{ $feedbackAnalytics['comment_count'] }}</strong>
                <span class="text-muted small">
                    @if ($feedbackAnalytics['responded'] > 0)
                        {{ number_format(round(100 * $feedbackAnalytics['comment_count'] / $feedbackAnalytics['responded'], 1), 1, ',', '.') }}% có để lại nhận xét
                    @else
                        Chưa có nhận xét
                    @endif
                </span>
            </div>
        </div>
    </div>
</div>

@if ($feedbackAnalytics['responded'] > 0)
    <section class="card shadow-sm border rounded-3 mb-3" aria-label="Phân bố mức đánh giá">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Phân bố mức đánh giá (1 – 5 sao)</h2>
            <p class="text-muted small mb-0">Thống kê dựa trên {{ $feedbackAnalytics['responded'] }} lượt phản hồi của học viên trong phạm vi lọc.</p>
        </div>
        <div class="card-body p-3 d-flex flex-column gap-2">
            @foreach ($feedbackAnalytics['distribution'] as $band)
                <div class="row g-2 align-items-center small">
                    <div class="col-3 col-sm-2 fw-bold">
                        <strong>{{ $band['stars'] }}</strong> <span class="text-warning" aria-hidden="true">★</span>
                    </div>
                    <div class="col-5 col-sm-7">
                        <div class="progress" style="height: 10px;" aria-hidden="true">
                            <div class="progress-bar bg-warning" style="width: {{ $band['percent'] }}%"></div>
                        </div>
                    </div>
                    <div class="col-4 col-sm-3 text-end fw-bold">{{ $band['count'] }} lượt ({{ number_format($band['percent'], 1, ',', '.') }}%)</div>
                </div>
            @endforeach
        </div>
    </section>
@endif

<section class="card shadow-sm border rounded-3" aria-label="Danh sách phản hồi của học viên">
    <div class="card-header bg-white py-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">Phản hồi từ học viên ({{ $rows->total() }})</h2>
            <p class="text-muted small mb-0">Hiển thị đầy đủ nội dung góp ý, sắp xếp theo thời gian mới nhất.</p>
        </div>
        <div class="d-flex flex-wrap gap-1" role="group" aria-label="Lọc nhanh đánh giá">
            @php
                $baseLink = $filterParams + ($withComment ? ['with_comment' => 1] : []);
            @endphp
            <a class="btn btn-sm rounded-pill {{ $ratingFilter === '' && ! $withComment ? 'btn-success' : 'btn-outline-secondary' }}"
               href="{{ route('eduquiz.staff.feedbacks', $filterParams) }}">Tất cả</a>
            <a class="btn btn-sm rounded-pill {{ $ratingFilter === '5' ? 'btn-success' : 'btn-outline-secondary' }}"
               href="{{ route('eduquiz.staff.feedbacks', $baseLink + ['rating' => '5']) }}">★ 5 sao</a>
            <a class="btn btn-sm rounded-pill {{ $ratingFilter === '4' ? 'btn-success' : 'btn-outline-secondary' }}"
               href="{{ route('eduquiz.staff.feedbacks', $baseLink + ['rating' => '4']) }}">★ 4 sao</a>
            <a class="btn btn-sm rounded-pill {{ $ratingFilter === 'low' ? 'btn-success' : 'btn-outline-secondary' }}"
               href="{{ route('eduquiz.staff.feedbacks', $baseLink + ['rating' => 'low']) }}">≤ 3 sao</a>
            <a class="btn btn-sm rounded-pill {{ $withComment ? 'btn-success' : 'btn-outline-secondary' }}"
               href="{{ route('eduquiz.staff.feedbacks', $filterParams + ($ratingFilter !== '' ? ['rating' => $ratingFilter] : []) + ($withComment ? [] : ['with_comment' => 1])) }}">
                Chỉ xem có góp ý
            </a>
        </div>
    </div>

    <div class="card-body p-3">
        @if ($rows->isNotEmpty())
            <div class="d-flex flex-column gap-2">
                @foreach ($rows as $row)
                    @php
                        $stars = (int) $row->feedback_rating;
                        $submittedAt = $row->feedback_submitted_at
                            ? \Carbon\CarbonImmutable::parse($row->feedback_submitted_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')
                            : '';
                    @endphp
                    <article class="p-3 border rounded-3 {{ $stars <= 3 ? 'border-danger bg-light' : 'bg-white' }}">
                        <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <strong>{{ $row->name }}</strong>
                                    <span class="badge {{ $stars <= 3 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                        {{ str_repeat('★', $stars) . str_repeat('☆', max(0, 5 - $stars)) }} · {{ $stars }}/5
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @if ($row->job_title)<span class="badge bg-light text-dark border text-wrap text-start">{{ $row->job_title }}</span>@endif
                                    @if ($row->company)<span class="badge bg-light text-dark border text-wrap text-start">{{ $row->company }}</span>@endif
                                    <span class="badge bg-light text-dark border text-wrap text-start">{{ $row->title }} · PIN {{ $row->pin }}</span>
                                    @if ($row->course_title)<span class="badge bg-light text-dark border text-wrap text-start">{{ $row->course_title }}</span>@endif
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-shrink-0">
                                @if ($submittedAt)
                                    <span class="text-muted small">{{ $submittedAt }}</span>
                                @endif
                                @if ($row->latest_attempt_id)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results.detail', $row->latest_attempt_id) }}">Xem bài làm</a>
                                @endif
                            </div>
                        </div>
                        @if (filled($row->feedback_comment))
                            <p class="mb-0 p-2 px-3 bg-light border-start border-3 {{ $stars <= 3 ? 'border-danger' : 'border-success' }} rounded small" style="white-space: pre-line;">{{ $row->feedback_comment }}</p>
                        @else
                            <p class="mb-0 text-muted small fst-italic">Học viên chỉ chọn mức sao, không để lại nhận xét bổ sung.</p>
                        @endif
                    </article>
                @endforeach
            </div>
            @include('eduquiz.admin.pagination', ['page' => $rows])
        @else
            <div class="p-4 text-center text-muted">
                Chưa có đánh giá bài giảng nào phù hợp với bộ lọc hiện tại.
            </div>
        @endif
    </div>
</section>
@endsection
