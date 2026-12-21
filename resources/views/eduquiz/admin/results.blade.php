@extends('eduquiz.layout', ['title' => $section === 'participants' ? 'Danh sách học viên' : 'Kết quả và thống kê', 'staff' => true])

@section('content')
@php
    $filterParams = request()->only('q', 'session', 'course', 'from', 'to');
    $hasFilter = collect($filterParams)->contains(fn ($value) => filled($value));
@endphp
<header class="section-head">
    <div class="room-head-brand">
        @if ($selectedRoom?->company_logo)
            <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $selectedRoom) }}" alt="Logo {{ $selectedRoom->company_name ?: 'doanh nghiệp' }}">
        @endif
        <div>
            <h1>{{ $section === 'participants' ? 'Danh sách học viên' : 'Kết quả và thống kê' }}</h1>
            @if ($selectedRoom?->company_name)
                <p class="muted">Doanh nghiệp: <strong>{{ $selectedRoom->company_name }}</strong> · {{ $selectedRoom->title }} (PIN {{ $selectedRoom->pin }})</p>
            @endif
        </div>
    </div>
    <div class="actions">
        @if ($rows->total() > 0)
            <form method="post" action="{{ route('eduquiz.staff.results.delete-all', $filterParams) }}"
                data-confirm="{{ $hasFilter ? 'Xóa vĩnh viễn toàn bộ kết quả khớp bộ lọc hiện tại? Điểm số và bài làm đã xóa sẽ không thể khôi phục.' : 'Bạn có chắc muốn xóa vĩnh viễn tất cả kết quả làm bài trong phạm vi quản lý? Dữ liệu đã xóa sẽ không thể khôi phục.' }}">
                @csrf
                @method('DELETE')
                <button class="button danger-outline" type="submit">{{ $hasFilter ? 'Xóa kết quả đang lọc' : 'Xóa tất cả kết quả' }}</button>
            </form>
        @endif
        @if ($section === 'results')
            <a class="button quiet" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx'] + $filterParams) }}">Xuất Excel</a>
            <a class="button primary" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf'] + $filterParams) }}">Xuất PDF</a>
        @endif
    </div>
</header>

<nav class="view-switch" aria-label="Chế độ xem báo cáo">
    @if ($section === 'results')
        <span aria-current="page">Kết quả & Thống kê</span>
        <a href="{{ route('eduquiz.staff.participants', $filterParams) }}">Danh sách học viên</a>
    @else
        <a href="{{ route('eduquiz.staff.results', $filterParams) }}">Kết quả & Thống kê</a>
        <span aria-current="page">Danh sách học viên</span>
    @endif
    <a href="{{ route('eduquiz.staff.feedbacks', $filterParams) }}">
        Đánh giá bài giảng @if(! empty($feedbackSummary['count']))({{ $feedbackSummary['count'] }})@endif
    </a>
</nav>

<section class="card">
    <form class="stack" method="get">
        <div class="field-grid three">
            <label>Tên, email, SĐT, chức vụ, công ty<input type="search" name="q" value="{{ request('q') }}" placeholder="Tìm học viên hoặc công ty..." maxlength="150"></label>
            <label>Khóa đào tạo<select name="course"><option value="">Tất cả</option>
                @foreach ($courses as $course)<option value="{{ $course->id }}" @selected(request('course') == $course->id)>{{ $course->title }}</option>@endforeach
            </select></label>
            <label>Phiên thi<select name="session"><option value="">Tất cả</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected(request('session') == $room->id)>
                        {{ \Illuminate\Support\Str::limit($room->title, 52) }} · {{ $room->pin }}@if($room->company_name) · {{ \Illuminate\Support\Str::limit($room->company_name, 30) }}@endif{{ $room->trashed() ? ' (đã xóa)' : '' }}
                    </option>
                @endforeach
            </select></label>
            <label>Ngày tạo phiên từ<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>Đến ngày<input type="date" name="to" value="{{ request('to') }}"></label>
        </div>
        <div class="actions">
            <button class="button primary" type="submit">Áp dụng bộ lọc</button>
            @if ($hasFilter)
                <a class="button quiet" href="{{ route($section === 'participants' ? 'eduquiz.staff.participants' : 'eduquiz.staff.results') }}">Xóa bộ lọc</a>
            @endif
            <span class="muted">{{ $rows->total() }} {{ $section === 'participants' ? 'học viên theo phiên' : 'lượt làm bài' }}</span>
        </div>
    </form>
</section>

@if ($analytics)
    <div class="metrics four">
        <div class="card metric">
            <span class="muted">Học viên theo phiên</span>
            <strong>{{ $analytics['participants'] }}</strong>
        </div>
        <div class="card metric">
            <span class="muted">Lượt hoàn thành</span>
            <strong>{{ $analytics['completed'] }}</strong>
        </div>
        <div class="card metric">
            <span class="muted">Điểm trung bình</span>
            <strong>{{ $analytics['average'] === null ? '—' : number_format($analytics['average'], 1, ',', '.').'%' }}</strong>
            @if ($analytics['median'] !== null)
                <span class="muted small">Trung vị: {{ number_format($analytics['median'], 1, ',', '.') }}%</span>
            @endif
        </div>
        <div class="card metric metric-highlight">
            <span class="muted">Điểm cao nhất</span>
            <strong>
                @if ($analytics['highest_percent'] === null)
                    —
                @else
                    {{ $analytics['highest_score'] }}/{{ $analytics['highest_total'] }}
                    <span class="metric-unit">({{ number_format($analytics['highest_percent'], 1, ',', '.') }}%)</span>
                @endif
            </strong>
            @if ($analytics['lowest_percent'] !== null)
                <span class="muted small">Thấp nhất: {{ number_format($analytics['lowest_percent'], 1, ',', '.') }}%</span>
            @endif
        </div>
    </div>

    @if ($analytics['completed'] > 0)
        <section class="card analytics-card" aria-label="Phổ điểm">
            <div class="card-header">
                <div>
                    <h2>Phổ điểm</h2>
                    <p class="muted small">Phân bố kết quả của {{ $analytics['completed'] }} lượt hoàn thành theo tỉ lệ điểm đạt được.</p>
                </div>
                @if (! empty($analytics['top_scorers']))
                    <span class="status-badge">Cao nhất: {{ $analytics['highest_score'] }}/{{ $analytics['highest_total'] }} ({{ number_format($analytics['highest_percent'], 1, ',', '.') }}%)</span>
                @endif
            </div>

            <div class="dist-grid">
                @foreach ($analytics['distribution'] as $band)
                    <div class="dist-row {{ $band['is_peak'] ? 'is-peak' : '' }}">
                        <span class="dist-label">{{ $band['label'] }}</span>
                        <div class="dist-track" aria-hidden="true">
                            <div class="dist-bar" style="width: {{ $band['percent'] }}%"></div>
                        </div>
                        <span class="dist-value">{{ $band['count'] }} lượt ({{ number_format($band['percent'], 1, ',', '.') }}%)</span>
                    </div>
                @endforeach
            </div>

            @if (! empty($analytics['exact_distribution']))
                <details class="sub-details" open>
                    <summary class="small">Phổ điểm chi tiết theo số câu đúng (0 – {{ count($analytics['exact_distribution']) - 1 }} câu)</summary>
                    <div class="histogram" role="list" aria-label="Biểu đồ phổ điểm chi tiết">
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
                <div class="top-scorers">
                    <span class="muted small"><strong>Đạt điểm cao nhất:</strong></span>
                    <div class="scorer-pills">
                        @foreach ($analytics['top_scorers'] as $scorer)
                            <a class="scorer-pill" href="{{ route('eduquiz.staff.results.detail', $scorer['attempt_id']) }}">
                                <strong>{{ $scorer['name'] }}</strong>
                                @if ($scorer['company'])<span class="muted">· {{ $scorer['company'] }}</span>@endif
                                <span>{{ $scorer['score'] }}/{{ $scorer['total'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    @if ($questionStats)
        <section class="card analytics-card" aria-label="Tỉ lệ đúng từng câu">
            <div class="card-header">
                <div>
                    <h2>Tỉ lệ đúng từng câu</h2>
                    <p class="muted small">Phiên: {{ $selectedRoom->title }} · PIN {{ $selectedRoom->pin }}</p>
                </div>
                <div class="actions">
                    @if ($questionStats['easiest'])
                        <span class="rate-pill high">Dễ nhất: Câu {{ $questionStats['easiest']['number'] }} ({{ number_format($questionStats['easiest']['correct_rate'], 1, ',', '.') }}%)</span>
                    @endif
                    @if ($questionStats['hardest'] && $questionStats['hardest']['position'] !== ($questionStats['easiest']['position'] ?? null))
                        <span class="rate-pill low">Khó nhất: Câu {{ $questionStats['hardest']['number'] }} ({{ number_format($questionStats['hardest']['correct_rate'], 1, ',', '.') }}%)</span>
                    @endif
                </div>
            </div>
            <div class="table-scroll" tabindex="0">
                <table class="question-stats-table">
                    <thead>
                        <tr>
                            <th>Câu</th>
                            <th>Nội dung câu hỏi</th>
                            <th>Lượt trả lời</th>
                            <th>Đúng / Sai</th>
                            <th>Tỉ lệ đúng</th>
                            <th>TG TB</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($questionStats['questions'] as $q)
                            <tr>
                                <td><strong>Câu {{ $q['number'] }}</strong></td>
                                <td class="question-prompt-cell">{{ $q['prompt'] }}</td>
                                <td>{{ $q['answered'] }}</td>
                                <td>
                                    <span class="rate-text-high">{{ $q['correct'] }} đúng</span>
                                    <span class="muted">/</span>
                                    <span class="rate-text-low">{{ $q['wrong'] }} sai</span>
                                </td>
                                <td class="rate-cell">
                                    @if ($q['correct_rate'] !== null)
                                        <div class="rate-bar-group">
                                            <div class="rate-track" aria-hidden="true">
                                                <div class="rate-bar {{ $q['level'] }}" style="width: {{ $q['correct_rate'] }}%"></div>
                                            </div>
                                            <strong class="rate-num {{ $q['level'] }}">{{ number_format($q['correct_rate'], 1, ',', '.') }}%</strong>
                                        </div>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $q['avg_elapsed'] === null ? '—' : number_format($q['avg_elapsed'], 1, ',', '.').'s' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @elseif ($rooms->isNotEmpty())
        <section class="card analytics-hint">
            <div>
                <h2>Tỉ lệ đúng từng câu</h2>
                <p class="muted small">Chọn một phiên thi cụ thể để xem tỉ lệ trả lời đúng/sai chi tiết cho từng câu hỏi:</p>
            </div>
            <div class="actions" style="margin-top: 10px;">
                @foreach ($rooms->take(5) as $room)
                    <a class="button quiet" href="{{ route('eduquiz.staff.results', ['session' => $room->id] + request()->only('q', 'course', 'from', 'to')) }}">
                        {{ $room->title }} · {{ $room->pin }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endif

<section class="card results-table-card" aria-label="Danh sách lượt làm bài" data-bulk-scope="kết quả">
    @if ($rows->isNotEmpty())
        <div class="bulk-bar results-bulk-bar" data-bulk-bar>
            <div class="bulk-bar-left">
                <label class="checkbox bulk-select-all">
                    <input type="checkbox" data-bulk-all>
                    <span>Chọn tất cả trang này ({{ $rows->count() }})</span>
                </label>
                <span class="bulk-count-pill" data-bulk-count>Đã chọn 0</span>
            </div>
            <div class="bulk-bar-right">
                <button type="button" class="button quiet sm" data-bulk-clear hidden>Bỏ chọn</button>
                <form method="get" action="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx']) }}" data-bulk-extra-form>
                    <div data-bulk-extra-inputs></div>
                    <button type="submit" class="button quiet sm" data-bulk-extra-submit disabled>Xuất Excel đã chọn</button>
                </form>
                <form method="post" action="{{ route('eduquiz.staff.results.bulk-delete') }}" data-bulk-form
                    data-confirm-template="{{ $section === 'participants' ? 'Xóa vĩnh viễn {count} học viên đã chọn cùng toàn bộ lượt làm bài và điểm số?' : 'Xóa vĩnh viễn {count} kết quả lượt làm bài đã chọn? Dữ liệu đã xóa sẽ không thể khôi phục.' }}">
                    @csrf
                    @method('DELETE')
                    @if ($section === 'participants')
                        <input type="hidden" name="delete_participant" value="1">
                    @endif
                    <div data-bulk-inputs></div>
                    <button type="submit" class="button danger sm" data-bulk-submit disabled>Xóa đã chọn</button>
                </form>
            </div>
        </div>
    @endif

    <div class="table-scroll" tabindex="0">
        <table>
            <thead>
                <tr>
                    <th class="table-check-col" aria-label="Chọn"></th>
                    <th>Học viên</th>
                    <th>Liên hệ</th>
                    <th>Chức vụ / Công ty</th>
                    <th>Lượt</th>
                    <th>Điểm</th>
                    <th>Đánh giá</th>
                    <th>Trạng thái</th>
                    <th class="table-actions-col">Thao tác</th>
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
                <tr class="results-group-row" data-group-toggle="{{ $group['id'] }}" role="button" tabindex="0" aria-expanded="true" title="Nhấn để thu gọn / mở rộng danh sách">
                    <td colspan="9">
                        <div class="results-group-bar">
                            <span class="results-group-chevron" aria-hidden="true">▾</span>
                            <span class="results-group-title">{{ $group['title'] }}</span>
                            <span class="meta-chip">PIN {{ $group['pin'] }}</span>
                            @if ($group['course_title'])
                                <span class="results-group-course">Khóa đào tạo: {{ $group['course_title'] }}</span>
                            @endif
                            <span class="results-group-count">{{ count($group['items']) }} {{ $section === 'participants' ? 'học viên' : 'lượt' }}</span>
                        </div>
                    </td>
                </tr>
                @foreach ($group['items'] as $row)
                <tr data-bulk-row data-group-item="{{ $group['id'] }}">
                    <td class="table-check-col">
                        <input type="checkbox" class="record-check" value="{{ $row->id }}" data-bulk-item aria-label="Chọn kết quả {{ $row->name }}">
                    </td>
                    <td><a href="{{ route('eduquiz.staff.results.detail', $row->id) }}">{{ $row->name }}</a></td>
                    <td>{{ $row->email ?? '' }} @if($row->email && $row->phone)<br>@endif {{ $row->phone ?? '' }}</td>
                    <td>
                        @if ($row->job_title){{ $row->job_title }}@endif
                        @if ($row->job_title && $row->company)<br>@endif
                        @if ($row->company)<span class="muted small">{{ $row->company }}</span>@endif
                        @if (! $row->job_title && ! $row->company)<span class="muted">—</span>@endif
                    </td>
                    <td>{{ $row->attempt }}</td>
                    <td>
                        @if ($row->finished_at)
                            <strong>{{ $row->score.'/'.$row->total }}</strong>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if ($row->feedback_rating)
                            <a class="feedback-star-pill {{ $row->feedback_rating <= 3 ? 'is-low' : '' }}"
                               href="{{ route('eduquiz.staff.results.detail', $row->id) }}"
                               title="{{ $row->feedback_comment ?: 'Xem chi tiết đánh giá' }}">
                                ★ {{ $row->feedback_rating }}/5{{ $row->feedback_comment ? ' · 💬' : '' }}
                            </a>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="review-status {{ $row->finished_at ? 'high' : 'muted' }}">
                            {{ $row->finished_at ? 'Hoàn thành' : 'Đang làm' }}
                        </span>
                    </td>
                    <td class="table-actions-col">
                        <div class="table-row-actions">
                            <a class="button quiet sm" href="{{ route('eduquiz.staff.results.detail', $row->id) }}">Chi tiết</a>
                            <form method="post" action="{{ route('eduquiz.staff.results.delete', $row->id) }}"
                                data-confirm="{{ $section === 'participants' ? 'Xóa vĩnh viễn học viên '.$row->name.' cùng toàn bộ kết quả trong phiên này?' : 'Xóa vĩnh viễn kết quả lượt '.$row->attempt.' của '.$row->name.'?' }}">
                                @csrf
                                @method('DELETE')
                                @if ($section === 'participants')
                                    <input type="hidden" name="delete_participant" value="1">
                                @endif
                                <button class="button danger-outline sm" type="submit">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            @empty
                <tr><td colspan="9">Chưa có lượt làm bài phù hợp.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('eduquiz.admin.pagination', ['page' => $rows])
</section>
@endsection
