@extends('eduquiz.layout', ['title' => $section === 'participants' ? 'Danh sách học viên' : 'Kết quả và thống kê', 'staff' => true])

@section('content')
@php
    $filterParams = request()->only('q', 'session', 'course', 'from', 'to');
    $hasFilter = collect($filterParams)->contains(fn ($value) => filled($value));
@endphp

<header class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 min-w-0">
        @if ($selectedRoom?->company_logo)
            <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $selectedRoom) }}" alt="Logo {{ $selectedRoom->company_name ?: 'doanh nghiệp' }}">
        @endif
        <div class="min-w-0">
            <h1 class="h4 fw-bold mb-1">{{ $section === 'participants' ? 'Danh sách học viên' : 'Kết quả và thống kê' }}</h1>
            @if ($selectedRoom?->company_name)
                <p class="text-muted small mb-0">Doanh nghiệp: <strong>{{ $selectedRoom->company_name }}</strong> · {{ $selectedRoom->title }} (PIN {{ $selectedRoom->pin }})</p>
            @endif
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
        @if ($rows->total() > 0)
            <form method="post" action="{{ route('eduquiz.staff.results.delete-all', $filterParams) }}" class="m-0"
                data-confirm="{{ $hasFilter ? 'Xóa vĩnh viễn toàn bộ kết quả khớp bộ lọc hiện tại? Điểm số và bài làm đã xóa sẽ không thể khôi phục.' : 'Bạn có chắc muốn xóa vĩnh viễn tất cả kết quả làm bài trong phạm vi quản lý? Dữ liệu đã xóa sẽ không thể khôi phục.' }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" type="submit">{{ $hasFilter ? 'Xóa kết quả đang lọc' : 'Xóa tất cả kết quả' }}</button>
            </form>
        @endif
        @if ($section === 'results')
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx'] + $filterParams) }}">Xuất Excel</a>
            <a class="btn btn-sm btn-success" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf'] + $filterParams) }}">Xuất PDF</a>
        @endif
    </div>
</header>

<nav class="nav nav-pills nav-fill flex-column flex-sm-row bg-white border rounded-3 p-1 mb-3 shadow-sm" aria-label="Chế độ xem báo cáo">
    @if ($section === 'results')
        <span class="nav-link active bg-success text-white fw-bold" aria-current="page">Kết quả & Thống kê</span>
        <a class="nav-link text-dark fw-bold" href="{{ route('eduquiz.staff.participants', $filterParams) }}">Danh sách học viên</a>
    @else
        <a class="nav-link text-dark fw-bold" href="{{ route('eduquiz.staff.results', $filterParams) }}">Kết quả & Thống kê</a>
        <span class="nav-link active bg-success text-white fw-bold" aria-current="page">Danh sách học viên</span>
    @endif
    <a class="nav-link text-dark fw-bold" href="{{ route('eduquiz.staff.feedbacks', $filterParams) }}">
        Đánh giá bài giảng @if(! empty($feedbackSummary['count']))({{ $feedbackSummary['count'] }})@endif
    </a>
</nav>

<section class="card shadow-sm border rounded-3 mb-3">
    <div class="card-body p-3">
        <form method="get">
            <div class="row g-2 mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-bold mb-1">Tên, email, SĐT, chức vụ, công ty</label>
                    <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Tìm học viên hoặc công ty..." maxlength="150">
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
                    @if ($hasFilter)
                        <a class="btn btn-outline-secondary" href="{{ route($section === 'participants' ? 'eduquiz.staff.participants' : 'eduquiz.staff.results') }}">Xóa bộ lọc</a>
                    @endif
                    <span class="text-muted small ms-auto align-self-center">{{ $rows->total() }} {{ $section === 'participants' ? 'học viên theo phiên' : 'lượt làm bài' }}</span>
                </div>
            </div>
        </form>
    </div>
</section>

@if ($analytics)
    <div class="row row-cols-2 row-cols-lg-4 g-2 g-md-3 mb-3">
        <div class="col">
            <div class="card h-100 shadow-sm border rounded-3">
                <div class="card-body p-3">
                    <span class="text-muted small fw-bold text-uppercase d-block">Học viên theo phiên</span>
                    <strong class="fs-3 fw-bold">{{ $analytics['participants'] }}</strong>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 shadow-sm border rounded-3">
                <div class="card-body p-3">
                    <span class="text-muted small fw-bold text-uppercase d-block">Lượt hoàn thành</span>
                    <strong class="fs-3 fw-bold">{{ $analytics['completed'] }}</strong>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 shadow-sm border rounded-3">
                <div class="card-body p-3">
                    <span class="text-muted small fw-bold text-uppercase d-block">Điểm trung bình</span>
                    <strong class="fs-3 fw-bold d-block">{{ $analytics['average'] === null ? '—' : number_format($analytics['average'], 1, ',', '.').'%' }}</strong>
                    @if ($analytics['median'] !== null)
                        <span class="text-muted small">Trung vị: {{ number_format($analytics['median'], 1, ',', '.') }}%</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 shadow-sm border-success rounded-3 bg-success-soft">
                <div class="card-body p-3">
                    <span class="text-success small fw-bold text-uppercase d-block">Điểm cao nhất</span>
                    <strong class="fs-4 fw-bold d-block">
                        @if ($analytics['highest_percent'] === null)
                            —
                        @else
                            {{ $analytics['highest_score'] }}/{{ $analytics['highest_total'] }}
                            <span class="small text-success">({{ number_format($analytics['highest_percent'], 1, ',', '.') }}%)</span>
                        @endif
                    </strong>
                    @if ($analytics['lowest_percent'] !== null)
                        <span class="text-muted small">Thấp nhất: {{ number_format($analytics['lowest_percent'], 1, ',', '.') }}%</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($analytics['completed'] > 0)
        <section class="card shadow-sm border rounded-3 mb-3" aria-label="Phổ điểm">
            <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Phổ điểm</h2>
                    <p class="text-muted small mb-0">Phân bố kết quả của {{ $analytics['completed'] }} lượt hoàn thành theo tỉ lệ điểm đạt được.</p>
                </div>
                @if (! empty($analytics['top_scorers']))
                    <span class="badge bg-success">Cao nhất: {{ $analytics['highest_score'] }}/{{ $analytics['highest_total'] }} ({{ number_format($analytics['highest_percent'], 1, ',', '.') }}%)</span>
                @endif
            </div>
            <div class="card-body p-3">
                <div class="d-flex flex-column gap-2">
                    @foreach ($analytics['distribution'] as $band)
                        <div class="row g-2 align-items-center small">
                            <div class="col-12 col-sm-3 fw-bold">{{ $band['label'] }}</div>
                            <div class="col-8 col-sm-6">
                                <div class="progress" style="height: 10px;" aria-hidden="true">
                                    <div class="progress-bar {{ $band['is_peak'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ $band['percent'] }}%"></div>
                                </div>
                            </div>
                            <div class="col-4 col-sm-3 text-end fw-bold">{{ $band['count'] }} lượt ({{ number_format($band['percent'], 1, ',', '.') }}%)</div>
                        </div>
                    @endforeach
                </div>

                @if (! empty($analytics['exact_distribution']))
                    <details class="mt-3 pt-3 border-top" open>
                        <summary class="small fw-bold mb-2">Phổ điểm chi tiết theo số câu đúng (0 – {{ count($analytics['exact_distribution']) - 1 }} câu)</summary>
                        <div class="histogram p-2 bg-light border rounded-3" role="list" aria-label="Biểu đồ phổ điểm chi tiết">
                            @php
                                $maxExact = max(1, ...array_column($analytics['exact_distribution'], 'count'));
                            @endphp
                            @foreach ($analytics['exact_distribution'] as $bucket)
                                @php
                                    $height = round(100 * $bucket['count'] / $maxExact);
                                @endphp
                                <div class="hist-col {{ $bucket['is_peak'] && $bucket['count'] > 0 ? 'is-peak' : '' }}" role="listitem">
                                    <span class="hist-count">{{ $bucket['count'] }}</span>
                                    <div class="hist-bar-wrap" aria-hidden="true">
                                        <div class="hist-bar" style="height: {{ max($bucket['count'] > 0 ? 8 : 2, $height) }}%"></div>
                                    </div>
                                    <span class="hist-label">{{ $bucket['score'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif

                @if (! empty($analytics['top_scorers']))
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
                        <span class="text-muted small"><strong>Đạt điểm cao nhất:</strong></span>
                        @foreach ($analytics['top_scorers'] as $scorer)
                            <a class="badge bg-success-soft text-dark border text-decoration-none py-2 px-3 rounded-pill" href="{{ route('eduquiz.staff.results.detail', $scorer['attempt_id']) }}">
                                <strong>{{ $scorer['name'] }}</strong>
                                @if ($scorer['company'])<span class="text-muted">· {{ $scorer['company'] }}</span>@endif
                                <span class="text-success ms-1">{{ $scorer['score'] }}/{{ $scorer['total'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($questionStats)
        <section class="card shadow-sm border rounded-3 mb-3" aria-label="Tỉ lệ đúng từng câu">
            <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Tỉ lệ đúng từng câu</h2>
                    <p class="text-muted small mb-0">Phiên: {{ $selectedRoom->title }} · PIN {{ $selectedRoom->pin }}</p>
                </div>
                <div class="d-flex flex-wrap gap-1">
                    @if ($questionStats['easiest'])
                        <span class="badge bg-success">Dễ nhất: Câu {{ $questionStats['easiest']['number'] }} ({{ number_format($questionStats['easiest']['correct_rate'], 1, ',', '.') }}%)</span>
                    @endif
                    @if ($questionStats['hardest'] && $questionStats['hardest']['position'] !== ($questionStats['easiest']['position'] ?? null))
                        <span class="badge bg-danger">Khó nhất: Câu {{ $questionStats['hardest']['number'] }} ({{ number_format($questionStats['hardest']['correct_rate'], 1, ',', '.') }}%)</span>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="text-nowrap">Câu</th>
                            <th style="min-width: 240px;">Nội dung câu hỏi</th>
                            <th class="text-nowrap">Lượt trả lời</th>
                            <th class="text-nowrap">Đúng / Sai</th>
                            <th style="min-width: 150px;">Tỉ lệ đúng</th>
                            <th class="text-nowrap">TG TB</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($questionStats['questions'] as $q)
                            <tr>
                                <td class="text-nowrap"><strong>Câu {{ $q['number'] }}</strong></td>
                                <td>{{ $q['prompt'] }}</td>
                                <td>{{ $q['answered'] }}</td>
                                <td class="text-nowrap">
                                    <span class="text-success fw-bold">{{ $q['correct'] }} đúng</span>
                                    <span class="text-muted">/</span>
                                    <span class="text-danger fw-bold">{{ $q['wrong'] }} sai</span>
                                </td>
                                <td>
                                    @if ($q['correct_rate'] !== null)
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 8px;" aria-hidden="true">
                                                <div class="progress-bar {{ $q['level'] === 'high' ? 'bg-success' : ($q['level'] === 'medium' ? 'bg-warning' : 'bg-danger') }}" style="width: {{ $q['correct_rate'] }}%"></div>
                                            </div>
                                            <strong class="{{ $q['level'] === 'high' ? 'text-success' : ($q['level'] === 'medium' ? 'text-warning' : 'text-danger') }}">{{ number_format($q['correct_rate'], 1, ',', '.') }}%</strong>
                                        </div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $q['avg_elapsed'] === null ? '—' : number_format($q['avg_elapsed'], 1, ',', '.').'s' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @elseif ($rooms->isNotEmpty())
        <section class="card shadow-sm border rounded-3 mb-3">
            <div class="card-body p-3">
                <h2 class="h6 fw-bold mb-1">Tỉ lệ đúng từng câu</h2>
                <p class="text-muted small mb-2">Chọn một phiên thi cụ thể để xem tỉ lệ trả lời đúng/sai chi tiết cho từng câu hỏi:</p>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($rooms->take(5) as $room)
                        <a class="btn btn-sm btn-outline-secondary text-start" href="{{ route('eduquiz.staff.results', ['session' => $room->id] + request()->only('q', 'course', 'from', 'to')) }}">
                            {{ $room->title }} · {{ $room->pin }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endif

<section class="card shadow-sm border rounded-3 overflow-hidden" aria-label="Danh sách lượt làm bài" data-bulk-scope="kết quả">
    @if ($rows->isNotEmpty())
        <div class="p-2 px-3 m-3 mb-2 bg-light border rounded-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 bulk-bar" data-bulk-bar>
            <div class="d-flex align-items-center justify-content-between gap-2">
                <label class="form-check m-0 d-inline-flex align-items-center gap-2">
                    <input class="form-check-input m-0" type="checkbox" data-bulk-all>
                    <span class="form-check-label small fw-bold">Chọn tất cả trang này ({{ $rows->count() }})</span>
                </label>
                <span class="badge bg-primary" data-bulk-count>Đã chọn 0</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk-clear hidden>Bỏ chọn</button>
                <form method="get" action="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx']) }}" class="m-0 flex-grow-1 flex-sm-grow-0" data-bulk-extra-form>
                    <div data-bulk-extra-inputs></div>
                    <button type="submit" class="btn btn-sm btn-outline-secondary w-100" data-bulk-extra-submit disabled>Xuất Excel đã chọn</button>
                </form>
                <form method="post" action="{{ route('eduquiz.staff.results.bulk-delete') }}" class="m-0 flex-grow-1 flex-sm-grow-0" data-bulk-form
                    data-confirm-template="{{ $section === 'participants' ? 'Xóa vĩnh viễn {count} học viên đã chọn cùng toàn bộ lượt làm bài và điểm số?' : 'Xóa vĩnh viễn {count} kết quả lượt làm bài đã chọn? Dữ liệu đã xóa sẽ không thể khôi phục.' }}">
                    @csrf
                    @method('DELETE')
                    @if ($section === 'participants')
                        <input type="hidden" name="delete_participant" value="1">
                    @endif
                    <div data-bulk-inputs></div>
                    <button type="submit" class="btn btn-sm btn-danger w-100" data-bulk-submit disabled>Xóa đã chọn</button>
                </form>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th style="width: 40px;" aria-label="Chọn"></th>
                    <th>Học viên</th>
                    <th>Liên hệ</th>
                    <th>Chức vụ / Công ty</th>
                    <th class="text-nowrap">Lượt</th>
                    <th class="text-nowrap">Điểm</th>
                    <th class="text-nowrap">Đánh giá</th>
                    <th class="text-nowrap">Trạng thái</th>
                    <th class="text-nowrap text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @php
                $groupedRows = [];
                foreach ($rows as $row) {
                    $key = $row->pin.'|'.$row->title.'|'.($row->course_title ?? '');
                    $lastIdx = count($groupedRows) - 1;
                    if ($lastIdx < 0 || $groupedRows[$lastIdx]['key'] !== $key) {
                        $groupedRows[] = [
                            'id' => 'grp-'.count($groupedRows),
                            'key' => $key,
                            'title' => $row->title,
                            'pin' => $row->pin,
                            'course_title' => $row->course_title,
                            'items' => [$row],
                        ];
                    } else {
                        $groupedRows[$lastIdx]['items'][] = $row;
                    }
                }
            @endphp
            @forelse ($groupedRows as $group)
                <tr class="table-light results-group-row" data-group-toggle="{{ $group['id'] }}" role="button" tabindex="0" aria-expanded="true" title="Nhấn để thu gọn / mở rộng danh sách">
                    <td colspan="9" class="py-2 px-3">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="results-group-chevron" aria-hidden="true">▾</span>
                            <strong class="text-dark">{{ $group['title'] }}</strong>
                            <span class="badge bg-white text-dark border">PIN {{ $group['pin'] }}</span>
                            @if ($group['course_title'])
                                <span class="text-muted">Khóa đào tạo: {{ $group['course_title'] }}</span>
                            @endif
                            <span class="badge bg-primary ms-auto">{{ count($group['items']) }} {{ $section === 'participants' ? 'học viên' : 'lượt' }}</span>
                        </div>
                    </td>
                </tr>
                @foreach ($group['items'] as $row)
                <tr data-bulk-row data-group-item="{{ $group['id'] }}">
                    <td>
                        <input type="checkbox" class="form-check-input m-0" value="{{ $row->id }}" data-bulk-item aria-label="Chọn kết quả {{ $row->name }}">
                    </td>
                    <td class="text-nowrap"><a class="fw-bold text-dark text-decoration-none" href="{{ route('eduquiz.staff.results.detail', $row->id) }}">{{ $row->name }}</a></td>
                    <td>{{ $row->email ?? '' }} @if($row->email && $row->phone)<br>@endif {{ $row->phone ?? '' }}</td>
                    <td>
                        @if ($row->job_title){{ $row->job_title }}@endif
                        @if ($row->job_title && $row->company)<br>@endif
                        @if ($row->company)<span class="text-muted">{{ $row->company }}</span>@endif
                        @if (! $row->job_title && ! $row->company)<span class="text-muted">—</span>@endif
                    </td>
                    <td>{{ $row->attempt }}</td>
                    <td class="text-nowrap">
                        @if ($row->finished_at)
                            <strong>{{ $row->score.'/'.$row->total }}</strong>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        @if ($row->feedback_rating)
                            <a class="badge {{ $row->feedback_rating <= 3 ? 'bg-danger' : 'bg-warning text-dark' }} text-decoration-none"
                               href="{{ route('eduquiz.staff.results.detail', $row->id) }}"
                               title="{{ $row->feedback_comment ?: 'Xem chi tiết đánh giá' }}">
                                ★ {{ $row->feedback_rating }}/5{{ $row->feedback_comment ? ' · 💬' : '' }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <span class="badge {{ $row->finished_at ? 'bg-success' : 'bg-secondary' }}">
                            {{ $row->finished_at ? 'Hoàn thành' : 'Đang làm' }}
                        </span>
                    </td>
                    <td class="text-nowrap text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('eduquiz.staff.results.detail', $row->id) }}">Chi tiết</a>
                            <form method="post" action="{{ route('eduquiz.staff.results.delete', $row->id) }}" class="m-0"
                                data-confirm="{{ $section === 'participants' ? 'Xóa vĩnh viễn học viên '.$row->name.' cùng toàn bộ kết quả trong phiên này?' : 'Xóa vĩnh viễn kết quả lượt '.$row->attempt.' của '.$row->name.'?' }}">
                                @csrf
                                @method('DELETE')
                                @if ($section === 'participants')
                                    <input type="hidden" name="delete_participant" value="1">
                                @endif
                                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Chưa có lượt làm bài phù hợp.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">
        @include('eduquiz.admin.pagination', ['page' => $rows])
    </div>
</section>
@endsection
