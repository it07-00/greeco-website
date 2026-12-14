@extends('eduquiz.layout', ['title' => $section === 'participants' ? 'Danh sách học viên' : 'Kết quả và thống kê', 'staff' => true])

@section('content')
<header class="section-head">
    <div class="room-head-brand">
        @if ($selectedRoom?->company_logo)
            <img class="room-company-logo" src="{{ route('eduquiz.staff.rooms.logo', $selectedRoom) }}" alt="Logo {{ $selectedRoom->company_name ?: 'doanh nghiệp' }}">
        @endif
        <div>
            <p class="eyebrow">BÁO CÁO ĐÀO TẠO</p>
            <h1>{{ $section === 'participants' ? 'Danh sách học viên' : 'Kết quả và thống kê' }}</h1>
            @if ($selectedRoom?->company_name)
                <p class="muted">Doanh nghiệp: <strong>{{ $selectedRoom->company_name }}</strong> · {{ $selectedRoom->title }} (PIN {{ $selectedRoom->pin }})</p>
            @endif
        </div>
    </div>
    @if ($section === 'results')
        <div class="actions">
            <a class="button quiet" href="{{ route('eduquiz.staff.results.export', ['format' => 'xlsx'] + request()->only('q', 'session', 'course', 'from', 'to')) }}">Xuất Excel</a>
            <a class="button primary" href="{{ route('eduquiz.staff.results.export', ['format' => 'pdf'] + request()->only('q', 'session', 'course', 'from', 'to')) }}">Xuất PDF</a>
        </div>
    @endif
</header>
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
                        {{ $room->title }} · {{ $room->pin }}@if($room->company_name) · {{ $room->company_name }}@endif{{ $room->trashed() ? ' (đã xóa)' : '' }}
                    </option>
                @endforeach
            </select></label>
            <label>Ngày tạo phiên từ<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>Đến ngày<input type="date" name="to" value="{{ request('to') }}"></label>
        </div>
        <div class="actions"><button class="button primary">Áp dụng bộ lọc</button><span class="muted">{{ $rows->total() }} {{ $section === 'participants' ? 'học viên theo phiên' : 'lượt làm bài' }}</span></div>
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

<section class="card table-scroll" tabindex="0" aria-label="Danh sách lượt làm bài">
    <table>
        <thead>
            <tr>
                <th>Học viên</th>
                <th>Liên hệ</th>
                <th>Chức vụ / Công ty</th>
                <th>Bộ đề / Khóa đào tạo</th>
                <th>PIN</th>
                <th>Lượt</th>
                <th>Điểm</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td><a href="{{ route('eduquiz.staff.results.detail', $row->id) }}">{{ $row->name }}</a></td>
                <td>{{ $row->email ?? '' }} @if($row->email && $row->phone)<br>@endif {{ $row->phone ?? '' }}</td>
                <td>
                    @if ($row->job_title){{ $row->job_title }}@endif
                    @if ($row->job_title && $row->company)<br>@endif
                    @if ($row->company)<span class="muted small">{{ $row->company }}</span>@endif
                    @if (! $row->job_title && ! $row->company)<span class="muted">—</span>@endif
                </td>
                <td>{{ $row->title }} @if($row->course_title)<br><span class="muted small">{{ $row->course_title }}</span>@endif</td>
                <td>{{ $row->pin }}</td><td>{{ $row->attempt }}</td><td>{{ $row->finished_at ? $row->score.'/'.$row->total : '—' }}</td>
                <td>{{ $row->finished_at ? 'Hoàn thành' : 'Đang làm' }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Chưa có lượt làm bài phù hợp.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('eduquiz.admin.pagination', ['page' => $rows])
</section>
@endsection
