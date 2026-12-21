<?php

namespace App\Http\Controllers\EduQuiz;

use App\Models\Course;
use App\Models\EduQuiz\Attempt;
use App\Models\EduQuiz\Room;
use App\Services\EduQuiz\Access;
use App\Services\EduQuiz\Analytics;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController
{
    private const HEADERS = [
        'Họ tên',
        'Email',
        'Điện thoại',
        'Chức vụ',
        'Công ty / Đơn vị',
        'Khóa đào tạo',
        'Bộ đề',
        'PIN',
        'Ngày tạo phiên',
        'Lượt',
        'Điểm',
        'Thời gian (giây)',
        'Trạng thái',
        'Đồng ý chia sẻ dữ liệu',
        'Đánh giá (sao)',
        'Góp ý bài giảng',
    ];

    public function __construct(private Analytics $analytics) {}

    public function index(Request $request, string $section = 'results')
    {
        $rooms = Access::scope(Room::withTrashed(), $request->user());
        $courses = Course::whereIn('id', (clone $rooms)->select('course_id'))->orderBy('title')->get(['id', 'title']);
        $query = $this->query($request);

        $selectedRoom = $request->filled('session')
            ? (clone $rooms)->where('id', (int) $request->input('session'))->first()
            : null;

        $analytics = null;
        $questionStats = null;
        if ($section === 'participants') {
            $query->where('a.id', function (Builder $latest) {
                $latest->from('eduquiz_session_participants as recent')->selectRaw('max(recent.id)')
                    ->whereColumn('recent.participant_id', 'a.participant_id');
            });
        } else {
            $analytics = $this->analytics->summary($query, $selectedRoom);
            if ($selectedRoom) {
                $questionStats = $this->analytics->questionStats(
                    $selectedRoom,
                    (clone $query)->reorder()->select('a.id'),
                );
            }
        }

        $feedbackSummary = $this->feedbackSummary($query);

        $filterRooms = $this->filterRooms($rooms, $selectedRoom);

        return view('eduquiz.admin.results', [
            'section' => $section,
            'rows' => $query->paginate(25)->withQueryString(),
            'rooms' => $filterRooms,
            'courses' => $courses,
            'selectedRoom' => $selectedRoom,
            'analytics' => $analytics,
            'questionStats' => $questionStats,
            'feedbackSummary' => $feedbackSummary,
        ]);
    }

    public function participants(Request $request)
    {
        return $this->index($request, 'participants');
    }

    public function feedbacks(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'session' => ['nullable', 'integer'],
            'course' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'rating' => ['nullable', 'in:5,4,low'],
            'with_comment' => ['nullable', 'boolean'],
        ]);

        $rooms = Access::scope(Room::withTrashed(), $request->user());
        $courses = Course::whereIn('id', (clone $rooms)->select('course_id'))->orderBy('title')->get(['id', 'title']);
        $selectedRoom = $request->filled('session')
            ? (clone $rooms)->where('id', (int) $request->input('session'))->first()
            : null;

        $baseParticipantQuery = $this->participantFeedbackQuery($request);
        $totalParticipants = (int) (clone $baseParticipantQuery)->count();

        $allFeedbacks = (clone $baseParticipantQuery)
            ->whereNotNull('p.feedback_submitted_at')
            ->select(['p.feedback_rating', 'p.feedback_comment'])
            ->get();

        $responded = $allFeedbacks->count();
        $responseRate = $totalParticipants > 0 ? round((100.0 * $responded) / $totalParticipants, 1) : 0.0;
        $average = $responded > 0 ? round((float) $allFeedbacks->avg('feedback_rating'), 1) : null;
        $satisfiedCount = $allFeedbacks->filter(fn ($row) => (int) $row->feedback_rating >= 4)->count();
        $satisfiedRate = $responded > 0 ? round((100.0 * $satisfiedCount) / $responded, 1) : null;
        $commentCount = $allFeedbacks->filter(fn ($row) => filled($row->feedback_comment))->count();

        $countsByStar = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($allFeedbacks as $fb) {
            $star = (int) $fb->feedback_rating;
            if (isset($countsByStar[$star])) {
                $countsByStar[$star]++;
            }
        }
        $maxStarCount = max($countsByStar);
        $distribution = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $count = $countsByStar[$star];
            $distribution[] = [
                'stars' => $star,
                'count' => $count,
                'percent' => $responded > 0 ? round((100.0 * $count) / $responded, 1) : 0.0,
                'is_peak' => $maxStarCount > 0 && $count === $maxStarCount,
            ];
        }

        $listQuery = (clone $baseParticipantQuery)
            ->whereNotNull('p.feedback_submitted_at')
            ->select([
                'p.id as participant_id',
                'p.name',
                'p.email',
                'p.phone',
                'p.job_title',
                'p.company',
                'p.feedback_rating',
                'p.feedback_comment',
                'p.feedback_submitted_at',
                's.id as room_id',
                's.title',
                's.course_title',
                's.company_name',
                's.pin',
                'latest_attempt_id' => DB::table('eduquiz_session_participants as sp')
                    ->selectRaw('max(sp.id)')
                    ->whereColumn('sp.participant_id', 'p.id'),
            ])
            ->orderByDesc('p.feedback_submitted_at')
            ->orderByDesc('p.id');

        $ratingFilter = (string) $request->input('rating', '');
        if ($ratingFilter === '5') {
            $listQuery->where('p.feedback_rating', 5);
        } elseif ($ratingFilter === '4') {
            $listQuery->where('p.feedback_rating', 4);
        } elseif ($ratingFilter === 'low') {
            $listQuery->where('p.feedback_rating', '<=', 3);
        }

        if ($request->boolean('with_comment')) {
            $listQuery->whereNotNull('p.feedback_comment')->where('p.feedback_comment', '<>', '');
        }

        return view('eduquiz.admin.feedbacks', [
            'rows' => $listQuery->paginate(20)->withQueryString(),
            'rooms' => $this->filterRooms($rooms, $selectedRoom),
            'courses' => $courses,
            'selectedRoom' => $selectedRoom,
            'feedbackAnalytics' => [
                'total_participants' => $totalParticipants,
                'responded' => $responded,
                'response_rate' => $responseRate,
                'average' => $average,
                'satisfied_count' => $satisfiedCount,
                'satisfied_rate' => $satisfiedRate,
                'comment_count' => $commentCount,
                'distribution' => $distribution,
            ],
        ]);
    }

    public function detail(Request $request, Attempt $attempt)
    {
        $attempt->load(['participant', 'result', 'answers']);
        $room = Room::withTrashed()->findOrFail($attempt->participant->session_id);
        Access::authorize($room, $request->user());

        return view('eduquiz.admin.attempt', compact('attempt', 'room'));
    }

    public function delete(Request $request, Attempt $attempt)
    {
        $attempt->load('participant');
        $room = Room::withTrashed()->findOrFail($attempt->participant->session_id);
        Access::authorize($room, $request->user());

        $deleteParticipant = $request->boolean('delete_participant');
        $attemptIds = $deleteParticipant
            ? DB::table('eduquiz_session_participants')
                ->where('participant_id', $attempt->participant_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [$attempt->id];

        $this->purgeAttempts($attemptIds);

        $message = $deleteParticipant
            ? 'Đã xóa học viên và kết quả làm bài.'
            : 'Đã xóa kết quả lượt làm bài.';

        if ($request->input('redirect_to') === 'session') {
            return redirect()->route('eduquiz.staff.results', ['session' => $room->id])->with('notice', $message);
        }

        return back()->with('notice', $message);
    }

    public function bulkDelete(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Chọn ít nhất một kết quả để xóa.',
        ]);

        $scoped = DB::table('eduquiz_session_participants as a')
            ->join('eduquiz_participants as p', 'p.id', '=', 'a.participant_id')
            ->join('eduquiz_sessions as s', 's.id', '=', 'p.session_id')
            ->whereIn('a.id', $data['ids']);

        if (Access::instructor($request->user())) {
            $scoped->where('s.owner_id', $request->user()->id);
        }

        if ($request->boolean('delete_participant')) {
            $participantIds = $scoped->distinct()->pluck('p.id')->all();
            $attemptIds = $participantIds
                ? DB::table('eduquiz_session_participants')
                    ->whereIn('participant_id', $participantIds)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];
        } else {
            $attemptIds = $scoped->pluck('a.id')->map(fn ($id) => (int) $id)->all();
        }

        $count = $this->purgeAttempts($attemptIds);

        return back()->with('notice', "Đã xóa {$count} kết quả đã chọn.");
    }

    public function deleteAll(Request $request)
    {
        $attemptIds = $this->query($request)
            ->reorder()
            ->pluck('a.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $count = $this->purgeAttempts($attemptIds);

        return back()->with('notice', "Đã xóa {$count} kết quả làm bài.");
    }

    private function purgeAttempts(array $attemptIds): int
    {
        $ids = array_values(array_unique(array_map('intval', $attemptIds)));
        if (! $ids) {
            return 0;
        }

        return DB::transaction(function () use ($ids) {
            $deleted = 0;

            foreach (array_chunk($ids, 500) as $chunk) {
                $participantIds = DB::table('eduquiz_session_participants')
                    ->whereIn('id', $chunk)
                    ->distinct()
                    ->pluck('participant_id')
                    ->all();

                DB::table('eduquiz_answers')->whereIn('attempt_id', $chunk)->delete();
                DB::table('eduquiz_results')->whereIn('attempt_id', $chunk)->delete();
                $deleted += DB::table('eduquiz_session_participants')->whereIn('id', $chunk)->delete();

                if (! $participantIds) {
                    continue;
                }

                $orphans = DB::table('eduquiz_participants as p')
                    ->whereIn('p.id', $participantIds)
                    ->whereNotExists(function (Builder $sub) {
                        $sub->selectRaw('1')
                            ->from('eduquiz_session_participants as sp')
                            ->whereColumn('sp.participant_id', 'p.id');
                    })
                    ->get(['p.id', 'p.session_id', 'p.email', 'p.phone']);

                if ($orphans->isEmpty()) {
                    continue;
                }

                foreach ($orphans as $orphan) {
                    $contacts = array_values(array_filter([$orphan->email, $orphan->phone]));
                    if ($contacts) {
                        DB::table('eduquiz_invitations')
                            ->where('session_id', $orphan->session_id)
                            ->whereIn('contact', $contacts)
                            ->update(['used_at' => null]);
                    }
                }

                DB::table('eduquiz_participants')
                    ->whereIn('id', $orphans->pluck('id')->all())
                    ->delete();
            }

            return $deleted;
        }, 3);
    }

    public function export(Request $request, string $format)
    {
        $query = $this->query($request);
        $selectedRoom = $request->filled('session')
            ? Access::scope(Room::withTrashed(), $request->user())->where('id', (int) $request->input('session'))->first()
            : null;
        $analytics = $this->analytics->summary($query, $selectedRoom);
        $questionStats = $selectedRoom
            ? $this->analytics->questionStats($selectedRoom, (clone $query)->reorder()->select('a.id'))
            : null;

        $feedbackSummary = $this->feedbackSummary($query);

        if ($format === 'xlsx') {
            return response()->streamDownload(function () use ($query, $analytics, $questionStats, $selectedRoom, $feedbackSummary) {
                $workbook = new Spreadsheet;
                $sheet = $workbook->getActiveSheet();
                $sheet->setTitle('Kết quả');
                $sheet->fromArray(self::HEADERS);
                $lastCol = 'P';
                $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
                $sheet->freezePane('A2');
                $index = 2;
                foreach ($query->cursor() as $row) {
                    foreach ($this->cells($row) as $column => $value) {
                        $sheet->setCellValueExplicit([$column + 1, $index], (string) $value, DataType::TYPE_STRING);
                    }
                    $index++;
                }
                foreach (range('A', $lastCol) as $column) {
                    $sheet->getColumnDimension($column)->setWidth(match (true) {
                        $column === 'P' => 36,
                        in_array($column, ['A', 'B', 'D', 'E', 'F', 'G'], true) => 28,
                        default => 18,
                    });
                }
                $sheet->setAutoFilter("A1:{$lastCol}".max(1, $index - 1));

                $statsSheet = $workbook->createSheet();
                $statsSheet->setTitle('Thống kê & Phổ điểm');
                $r = 1;
                $statsSheet->setCellValue("A{$r}", 'TỔNG QUAN KẾT QUẢ'.($selectedRoom ? ' · '.$selectedRoom->title.' (PIN '.$selectedRoom->pin.')' : ''));
                $statsSheet->getStyle("A{$r}")->getFont()->setBold(true);
                $r += 2;

                $summaryRows = [
                    ['Học viên theo phiên', (string) $analytics['participants']],
                    ['Lượt hoàn thành', (string) $analytics['completed']],
                    ['Điểm trung bình', $analytics['average'] === null ? '—' : number_format($analytics['average'], 1, ',', '.').'%'],
                    ['Điểm trung vị', $analytics['median'] === null ? '—' : number_format($analytics['median'], 1, ',', '.').'%'],
                    [
                        'Điểm cao nhất',
                        $analytics['highest_percent'] === null
                            ? '—'
                            : ($analytics['highest_score'].'/'.$analytics['highest_total'].' ('.number_format($analytics['highest_percent'], 1, ',', '.').'%)'),
                    ],
                    ['Điểm thấp nhất', $analytics['lowest_percent'] === null ? '—' : number_format($analytics['lowest_percent'], 1, ',', '.').'%'],
                    [
                        'Đánh giá bài giảng TB',
                        $feedbackSummary['average'] === null
                            ? '—'
                            : number_format($feedbackSummary['average'], 1, ',', '.').'/5 sao ('.$feedbackSummary['count'].' đánh giá)',
                    ],
                ];
                foreach ($summaryRows as [$label, $val]) {
                    $statsSheet->setCellValueExplicit([1, $r], $label, DataType::TYPE_STRING);
                    $statsSheet->setCellValueExplicit([2, $r], $val, DataType::TYPE_STRING);
                    $r++;
                }

                $r++;
                $statsSheet->setCellValue("A{$r}", 'PHỔ ĐIỂM (THEO TỈ LỆ ĐÚNG)');
                $statsSheet->getStyle("A{$r}")->getFont()->setBold(true);
                $r++;
                $statsSheet->fromArray(['Mức điểm', 'Số lượt', 'Tỉ lệ (%)'], null, "A{$r}");
                $statsSheet->getStyle("A{$r}:C{$r}")->getFont()->setBold(true);
                $r++;
                foreach ($analytics['distribution'] as $band) {
                    $statsSheet->setCellValueExplicit([1, $r], $band['label'], DataType::TYPE_STRING);
                    $statsSheet->setCellValueExplicit([2, $r], (string) $band['count'], DataType::TYPE_STRING);
                    $statsSheet->setCellValueExplicit([3, $r], number_format($band['percent'], 1, ',', '.').'%', DataType::TYPE_STRING);
                    $r++;
                }

                if ($questionStats && ! empty($questionStats['questions'])) {
                    $r++;
                    $statsSheet->setCellValue("A{$r}", 'TỈ LỆ ĐÚNG TỪNG CÂU');
                    $statsSheet->getStyle("A{$r}")->getFont()->setBold(true);
                    $r++;
                    $statsSheet->fromArray(['Câu', 'Nội dung câu hỏi', 'Số lượt trả lời', 'Trả lời đúng', 'Trả lời sai', 'Tỉ lệ đúng (%)', 'Thời gian TB (giây)'], null, "A{$r}");
                    $statsSheet->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
                    $r++;
                    foreach ($questionStats['questions'] as $q) {
                        $statsSheet->setCellValueExplicit([1, $r], 'Câu '.$q['number'], DataType::TYPE_STRING);
                        $statsSheet->setCellValueExplicit([2, $r], $q['prompt'], DataType::TYPE_STRING);
                        $statsSheet->setCellValueExplicit([3, $r], (string) $q['answered'], DataType::TYPE_STRING);
                        $statsSheet->setCellValueExplicit([4, $r], (string) $q['correct'], DataType::TYPE_STRING);
                        $statsSheet->setCellValueExplicit([5, $r], (string) $q['wrong'], DataType::TYPE_STRING);
                        $statsSheet->setCellValueExplicit([6, $r], $q['correct_rate'] === null ? '—' : number_format($q['correct_rate'], 1, ',', '.').'%', DataType::TYPE_STRING);
                        $statsSheet->setCellValueExplicit([7, $r], $q['avg_elapsed'] === null ? '—' : number_format($q['avg_elapsed'], 1, ',', '.'), DataType::TYPE_STRING);
                        $r++;
                    }
                }

                foreach (range('A', 'G') as $col) {
                    $statsSheet->getColumnDimension($col)->setWidth($col === 'B' ? 46 : 20);
                }

                (new Xlsx($workbook))->save('php://output');
            }, 'eduquiz-ket-qua.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        $rows = $query->limit(501)->get();
        if ($rows->count() > 500) {
            return back()->withErrors(['export' => 'PDF hỗ trợ tối đa 500 dòng. Hãy thu hẹp bộ lọc hoặc xuất Excel.']);
        }

        $pdf = new Dompdf(new Options([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
        ]));
        $pdf->loadHtml(view('eduquiz.admin.pdf', [
            'headers' => self::HEADERS,
            'rows' => $rows->map(fn ($row) => $this->cells($row)),
            'selectedRoom' => $selectedRoom,
            'analytics' => $analytics,
            'questionStats' => $questionStats,
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="eduquiz-ket-qua.pdf"',
        ]);
    }

    private function query(Request $request): Builder
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'session' => ['nullable', 'integer'],
            'course' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ]);
        $query = DB::table('eduquiz_session_participants as a')
            ->join('eduquiz_participants as p', 'p.id', '=', 'a.participant_id')
            ->join('eduquiz_sessions as s', 's.id', '=', 'p.session_id')
            ->leftJoin('eduquiz_results as r', 'r.attempt_id', '=', 'a.id')
            ->select([
                'a.id', 'a.attempt', 'a.finished_at', 'a.started_at',
                'p.name', 'p.email', 'p.phone', 'p.job_title', 'p.company', 'p.consent_accepted_at',
                'p.feedback_rating', 'p.feedback_comment', 'p.feedback_submitted_at',
                's.course_title', 's.company_name', 's.title', 's.pin', 's.created_at as session_date',
                'r.score', 'r.total', 'r.elapsed_seconds',
            ])->orderByDesc('a.id');
        if (Access::instructor($request->user())) {
            $query->where('s.owner_id', $request->user()->id);
        }

        if (! empty($data['q'])) {
            $pattern = '%'.$data['q'].'%';
            $phonePattern = '%'.preg_replace('/[\s().-]+/u', '', $data['q']).'%';
            $query->where(fn (Builder $query) => $query->whereLike('p.name', $pattern)
                ->orWhereLike('p.email', $pattern)
                ->orWhereLike('p.phone', $pattern)
                ->orWhereLike('p.phone', str_starts_with($phonePattern, '%0') ? '%+84'.substr($phonePattern, 2) : $phonePattern)
                ->orWhereLike('p.job_title', $pattern)
                ->orWhereLike('p.company', $pattern));
        }
        if (! empty($data['session'])) {
            $query->where('s.id', $data['session']);
        }
        if (! empty($data['course'])) {
            $query->where('s.course_id', $data['course']);
        }
        if (! empty($data['from'])) {
            $query->where('s.created_at', '>=', CarbonImmutable::parse($data['from'], 'Asia/Ho_Chi_Minh')->setTimezone(config('app.timezone')));
        }
        if (! empty($data['to'])) {
            $query->where('s.created_at', '<', CarbonImmutable::parse($data['to'], 'Asia/Ho_Chi_Minh')->addDay()->setTimezone(config('app.timezone')));
        }
        if (! empty($data['ids'])) {
            $query->whereIn('a.id', array_map('intval', $data['ids']));
        }

        return $query;
    }

    private function cells(object $row): array
    {
        return [
            $row->name,
            $row->email,
            $row->phone,
            $row->job_title,
            $row->company,
            $row->course_title,
            $row->title,
            $row->pin,
            CarbonImmutable::parse($row->session_date)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            $row->attempt,
            $row->finished_at ? $row->score.'/'.$row->total : '',
            $row->elapsed_seconds,
            $row->finished_at ? 'Hoàn thành' : 'Đang làm',
            $row->consent_accepted_at
                ? CarbonImmutable::parse($row->consent_accepted_at)->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')
                : 'Đã đồng ý',
            $row->feedback_rating ? $row->feedback_rating.'/5' : '',
            $row->feedback_comment ?? '',
        ];
    }

    private function feedbackSummary(Builder $baseQuery): array
    {
        $ratings = (clone $baseQuery)
            ->reorder()
            ->whereNotNull('p.feedback_rating')
            ->select(['p.id', 'p.feedback_rating'])
            ->distinct()
            ->get()
            ->pluck('feedback_rating')
            ->map(fn ($value) => (int) $value);

        $count = $ratings->count();

        return [
            'count' => $count,
            'average' => $count > 0 ? round($ratings->avg(), 1) : null,
        ];
    }

    private function filterRooms($roomsQuery, ?Room $selectedRoom)
    {
        return (clone $roomsQuery)
            ->where(function ($query) use ($selectedRoom) {
                $query->whereNull('deleted_at')
                    ->orWhereHas('participants');
                if ($selectedRoom) {
                    $query->orWhere('id', $selectedRoom->id);
                }
            })
            ->latest('id')
            ->get(['id', 'title', 'pin', 'company_name', 'deleted_at']);
    }

    private function participantFeedbackQuery(Request $request): Builder
    {
        $query = DB::table('eduquiz_participants as p')
            ->join('eduquiz_sessions as s', 's.id', '=', 'p.session_id');

        if (Access::instructor($request->user())) {
            $query->where('s.owner_id', $request->user()->id);
        }

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $pattern = '%'.$q.'%';
            $phonePattern = '%'.preg_replace('/[\s().-]+/u', '', $q).'%';
            $query->where(fn (Builder $sub) => $sub->whereLike('p.name', $pattern)
                ->orWhereLike('p.email', $pattern)
                ->orWhereLike('p.phone', $pattern)
                ->orWhereLike('p.phone', str_starts_with($phonePattern, '%0') ? '%+84'.substr($phonePattern, 2) : $phonePattern)
                ->orWhereLike('p.job_title', $pattern)
                ->orWhereLike('p.company', $pattern)
                ->orWhereLike('p.feedback_comment', $pattern));
        }

        if ($request->filled('session')) {
            $query->where('s.id', (int) $request->input('session'));
        }
        if ($request->filled('course')) {
            $query->where('s.course_id', (int) $request->input('course'));
        }
        if ($request->filled('from')) {
            $query->where('s.created_at', '>=', CarbonImmutable::parse($request->input('from'), 'Asia/Ho_Chi_Minh')->setTimezone(config('app.timezone')));
        }
        if ($request->filled('to')) {
            $query->where('s.created_at', '<', CarbonImmutable::parse($request->input('to'), 'Asia/Ho_Chi_Minh')->addDay()->setTimezone(config('app.timezone')));
        }

        return $query;
    }
}
