<?php

namespace App\Http\Controllers\EduQuiz;

use App\Models\Course;
use App\Models\EduQuiz\Answer;
use App\Models\EduQuiz\Quiz;
use App\Models\EduQuiz\Room;
use App\Models\User;
use App\Services\CourseRegistrationQrCode;
use App\Services\EduQuiz\Access;
use App\Services\EduQuiz\Analytics;
use App\Services\EduQuiz\Contact;
use App\Services\EduQuiz\CourseResolver;
use App\Services\EduQuiz\Play;
use App\Services\EduQuiz\Privacy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoomController
{
    public function __construct(
        private Play $play,
        private Analytics $analytics,
        private CourseResolver $courses,
    ) {}

    public function index(Request $request)
    {
        $query = Access::scope(Room::query(), $request->user())
            ->withCount('participants')
            ->latest('id');

        if ($search = $request->string('q')->trim()->limit(150)->value()) {
            $pattern = '%'.$search.'%';
            $query->where(fn ($q) => $q->whereLike('title', $pattern)
                ->orWhereLike('pin', $pattern)
                ->orWhereLike('company_name', $pattern)
                ->orWhereLike('course_title', $pattern));
        }

        if (in_array($mode = $request->string('mode')->value(), ['live', 'self'], true)) {
            $query->where('mode', $mode);
        }

        if ($status = $request->string('status')->value()) {
            if ($status === 'open') {
                $query->whereNull('finished_at');
            } elseif ($status === 'finished') {
                $query->whereNotNull('finished_at');
            }
        }

        return view('eduquiz.admin.rooms', [
            'quizzes' => Access::scope(Quiz::query(), $request->user())->whereHas('questions')->orderBy('title')->get(['id', 'title']),
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'rooms' => $query->paginate(20)->withQueryString(),
            'selectedQuizId' => $request->integer('quiz') ?: null,
        ]);
    }

    public function create(Request $request)
    {
        $data = $request->validate([
            'quiz_id' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'mode' => ['required', 'in:live,self'],
            'duration_minutes' => ['required_if:mode,self', 'nullable', 'integer', 'between:1,240'],
            'attempt_limit' => ['required_if:mode,self', 'nullable', 'integer', 'between:1,10'],
            'requires_invite' => ['sometimes', 'accepted'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $logoPath = null;
        if ($logo = $request->file('company_logo')) {
            $logoPath = $logo->store('eduquiz/logos', 'local');
            abort_unless($logoPath, 500, 'Không lưu được logo công ty.');
        }

        try {
            $room = DB::transaction(function () use ($request, $data, $logoPath) {
                $quiz = Quiz::lockForUpdate()->findOrFail($data['quiz_id']);
                Access::authorize($quiz, $request->user());
                $quiz->load(['course', 'questions.options']);
                if ($quiz->questions->isEmpty()) {
                    throw ValidationException::withMessages(['quiz_id' => 'Bộ đề chưa có câu hỏi.']);
                }

                $courseId = $quiz->course_id;
                $courseTitle = $quiz->course?->title;
                if (filled($data['course_name'] ?? null)) {
                    $course = $this->courses->resolveOrCreate(trim($data['course_name']));
                    $courseId = $course->id;
                    $courseTitle = $course->title;
                }

                $title = filled($data['title'] ?? null) ? trim($data['title']) : $quiz->title;

                $attributes = [
                    'owner_id' => $request->user()->id,
                    'quiz_id' => $quiz->id,
                    'course_id' => $courseId,
                    'title' => $title,
                    'course_title' => $courseTitle,
                    'company_name' => filled($data['company_name'] ?? null) ? trim($data['company_name']) : null,
                    'company_logo' => $logoPath,
                    'mode' => $data['mode'],
                    'questions' => $quiz->questions->map->snapshot()->all(),
                    'duration_seconds' => $data['mode'] === 'self' ? $data['duration_minutes'] * 60 : 0,
                    'attempt_limit' => $data['mode'] === 'self' ? $data['attempt_limit'] : 1,
                    'requires_invite' => isset($data['requires_invite']),
                ];

                return retry(5, fn () => Room::create([
                    ...$attributes,
                    'pin' => (string) random_int(10000000, 99999999),
                ]), 0, fn (\Throwable $error) => $error instanceof UniqueConstraintViolationException);
            }, 3);
        } catch (\Throwable $exception) {
            if ($logoPath) {
                Storage::disk('local')->delete($logoPath);
            }
            throw $exception;
        }

        return redirect()->route('eduquiz.staff.rooms.show', $room);
    }

    public function show(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $participantsCount = $room->participants()->count();
        $invitations = DB::table('eduquiz_invitations')
            ->where('session_id', $room->id)
            ->orderByDesc('id')
            ->get(['id', 'contact', 'used_at', 'created_at']);

        return view('eduquiz.admin.room', [
            'room' => $room,
            'joinUrl' => route('eduquiz.room', $room->pin),
            'participantsCount' => $participantsCount,
            'invitations' => $invitations,
        ]);
    }

    public function edit(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $participantsCount = $room->participants()->count();
        $canEditStructure = $room->status === 'lobby' && ! $room->finished_at && $participantsCount === 0;
        $maxAttempt = (int) ($this->play->attempts($room)->max('attempt') ?? 0);
        $owner = $room->owner_id !== $request->user()->id
            ? User::findOrFail($room->owner_id)
            : $request->user();

        return view('eduquiz.admin.room-edit', [
            'room' => $room,
            'quizzes' => Access::scope(Quiz::query(), $owner)->whereHas('questions')->orderBy('title')->get(['id', 'title']),
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'participantsCount' => $participantsCount,
            'canEditStructure' => $canEditStructure,
            'maxAttempt' => $maxAttempt,
            'sourceQuiz' => Quiz::withCount('questions')->find($room->quiz_id),
        ]);
    }

    public function update(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'company_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_company_logo' => ['sometimes', 'boolean'],
            'requires_invite' => ['sometimes', 'boolean'],
            'mode' => ['sometimes', 'in:live,self'],
            'duration_minutes' => ['nullable', 'integer', 'between:1,240'],
            'attempt_limit' => ['nullable', 'integer', 'between:1,10'],
            'quiz_id' => ['nullable', 'integer'],
            'refresh_questions' => ['sometimes', 'boolean'],
            'regenerate_pin' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Nhập tên phòng thi.',
            'duration_minutes.between' => 'Thời lượng tự làm phải từ 1 đến 240 phút.',
            'attempt_limit.between' => 'Giới hạn số lượt tự làm phải từ 1 đến 10.',
        ]);

        $newLogoPath = null;
        if ($logo = $request->file('company_logo')) {
            $newLogoPath = $logo->store('eduquiz/logos', 'local');
            abort_unless($newLogoPath, 500, 'Không lưu được logo công ty.');
        }

        $oldLogoToDelete = null;

        try {
            DB::transaction(function () use ($request, $room, $data, $newLogoPath, &$oldLogoToDelete) {
                $locked = Room::lockForUpdate()->findOrFail($room->id);
                $participantsCount = $locked->participants()->count();
                $canEditStructure = $locked->status === 'lobby' && ! $locked->finished_at && $participantsCount === 0;
                $maxAttempt = (int) ($this->play->attempts($locked)->max('attempt') ?? 0);

                $updates = [
                    'title' => trim($data['title']),
                    'company_name' => filled($data['company_name'] ?? null) ? trim($data['company_name']) : null,
                ];

                if (array_key_exists('course_name', $data)) {
                    $courseName = trim((string) ($data['course_name'] ?? ''));
                    if ($courseName !== '') {
                        $course = $this->courses->resolveOrCreate($courseName);
                        $updates['course_id'] = $course->id;
                        $updates['course_title'] = $course->title;
                    } else {
                        $updates['course_id'] = null;
                        $updates['course_title'] = null;
                    }
                }

                if ($newLogoPath !== null) {
                    $oldLogoToDelete = $locked->company_logo;
                    $updates['company_logo'] = $newLogoPath;
                } elseif ($request->boolean('remove_company_logo')) {
                    $oldLogoToDelete = $locked->company_logo;
                    $updates['company_logo'] = null;
                }

                if (! $locked->finished_at) {
                    if ($request->has('requires_invite_present') || $request->has('requires_invite')) {
                        $updates['requires_invite'] = $request->boolean('requires_invite');
                    }

                    $targetMode = $locked->mode;
                    if ($canEditStructure && isset($data['mode'])) {
                        $targetMode = $data['mode'];
                        $updates['mode'] = $targetMode;
                    }

                    if ($targetMode === 'self') {
                        $minutes = $data['duration_minutes'] ?? ($locked->duration_seconds > 0 ? (int) round($locked->duration_seconds / 60) : null);
                        $attemptLimit = $data['attempt_limit'] ?? ($locked->mode === 'self' ? $locked->attempt_limit : null);

                        if (! $minutes) {
                            throw ValidationException::withMessages(['duration_minutes' => 'Nhập thời lượng tự làm (1–240 phút).']);
                        }
                        if (! $attemptLimit) {
                            throw ValidationException::withMessages(['attempt_limit' => 'Nhập giới hạn số lượt tự làm (1–10 lượt).']);
                        }
                        if ($maxAttempt > 0 && (int) $attemptLimit < $maxAttempt) {
                            throw ValidationException::withMessages([
                                'attempt_limit' => "Giới hạn lượt không thể nhỏ hơn số lượt học viên đã tham gia ({$maxAttempt} lượt).",
                            ]);
                        }

                        $updates['duration_seconds'] = (int) $minutes * 60;
                        $updates['attempt_limit'] = (int) $attemptLimit;
                    } elseif ($canEditStructure) {
                        $updates['duration_seconds'] = 0;
                        $updates['attempt_limit'] = 1;
                    }

                    if ($canEditStructure) {
                        $requestedQuizId = ! empty($data['quiz_id']) ? (int) $data['quiz_id'] : $locked->quiz_id;
                        $shouldRefresh = $requestedQuizId !== (int) $locked->quiz_id || $request->boolean('refresh_questions');

                        if ($shouldRefresh) {
                            $quiz = Quiz::lockForUpdate()->findOrFail($requestedQuizId);
                            Access::authorize($quiz, $request->user());
                            $quiz->load('questions.options');
                            if ($quiz->questions->isEmpty()) {
                                throw ValidationException::withMessages(['quiz_id' => 'Bộ đề được chọn chưa có câu hỏi.']);
                            }
                            $updates['quiz_id'] = $quiz->id;
                            $updates['questions'] = $quiz->questions->map->snapshot()->all();
                        }

                        if ($request->boolean('regenerate_pin')) {
                            retry(5, function () use ($locked, &$updates) {
                                $pin = (string) random_int(10000000, 99999999);
                                $locked->update([...$updates, 'pin' => $pin]);
                            }, 0, fn (\Throwable $error) => $error instanceof UniqueConstraintViolationException);

                            return;
                        }
                    }
                }

                $locked->update($updates);
            }, 3);
        } catch (\Throwable $exception) {
            if ($newLogoPath) {
                Storage::disk('local')->delete($newLogoPath);
            }
            throw $exception;
        }

        if ($oldLogoToDelete && $oldLogoToDelete !== $newLogoPath) {
            $stillUsed = Room::withTrashed()->where('company_logo', $oldLogoToDelete)->exists();
            if (! $stillUsed) {
                Storage::disk('local')->delete($oldLogoToDelete);
            }
        }

        return redirect()->route('eduquiz.staff.rooms.show', $room)->with('notice', 'Đã cập nhật thông tin phòng thi.');
    }

    public function duplicate(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());

        $copiedLogo = null;
        if ($room->company_logo && Storage::disk('local')->exists($room->company_logo)) {
            $ext = pathinfo($room->company_logo, PATHINFO_EXTENSION) ?: 'png';
            $target = 'eduquiz/logos/'.Str::random(40).'.'.$ext;
            if (Storage::disk('local')->copy($room->company_logo, $target)) {
                $copiedLogo = $target;
            }
        }

        try {
            $copy = DB::transaction(function () use ($request, $room, $copiedLogo) {
                $attributes = [
                    'owner_id' => $request->user()->id,
                    'quiz_id' => $room->quiz_id,
                    'course_id' => $room->course_id,
                    'title' => mb_substr('Bản sao · '.$room->title, 0, 255),
                    'course_title' => $room->course_title,
                    'company_name' => $room->company_name,
                    'company_logo' => $copiedLogo,
                    'mode' => $room->mode,
                    'status' => 'lobby',
                    'questions' => $room->questions,
                    'current' => 0,
                    'version' => 0,
                    'duration_seconds' => $room->duration_seconds,
                    'attempt_limit' => $room->attempt_limit,
                    'requires_invite' => $room->requires_invite,
                ];

                return retry(5, fn () => Room::create([
                    ...$attributes,
                    'pin' => (string) random_int(10000000, 99999999),
                ]), 0, fn (\Throwable $error) => $error instanceof UniqueConstraintViolationException);
            }, 3);
        } catch (\Throwable $exception) {
            if ($copiedLogo) {
                Storage::disk('local')->delete($copiedLogo);
            }
            throw $exception;
        }

        return redirect()->route('eduquiz.staff.rooms.edit', $copy)
            ->with('notice', 'Đã nhân bản phòng thi với mã PIN mới. Bạn có thể điều chỉnh thông tin trước khi mở.');
    }

    public function finish(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $closed = $this->play->closeRoom($room);

        return redirect()->route('eduquiz.staff.rooms')
            ->with('notice', $closed ? 'Đã kết thúc phiên thi và chốt kết quả học viên.' : 'Phiên thi này đã kết thúc trước đó.');
    }

    public function bulkFinish(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Chọn ít nhất một phòng thi để kết thúc.',
        ]);

        $count = 0;
        Access::scope(Room::query(), $request->user())
            ->whereIn('id', $data['ids'])
            ->whereNull('finished_at')
            ->select('id')
            ->eachById(function (Room $room) use (&$count) {
                if ($this->play->closeRoom($room)) {
                    $count++;
                }
            });

        return redirect()->route('eduquiz.staff.rooms')
            ->with('notice', $count > 0 ? "Đã kết thúc {$count} phiên thi đang mở." : 'Các phòng đã chọn đều đã kết thúc trước đó.');
    }

    public function delete(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $this->play->deleteRoom($room);

        return redirect()->route('eduquiz.staff.rooms')->with('notice', 'Đã xóa phòng thi.');
    }

    public function deleteAll(Request $request)
    {
        $count = 0;
        Access::scope(Room::query(), $request->user())->select('id')->eachById(function (Room $room) use (&$count) {
            if ($this->play->deleteRoom($room)) {
                $count++;
            }
        });

        return redirect()->route('eduquiz.staff.rooms')->with('notice', "Đã xóa {$count} phòng thi.");
    }

    public function bulkDelete(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Chọn ít nhất một phòng thi để xóa.',
        ]);

        $count = 0;
        Access::scope(Room::query(), $request->user())
            ->whereIn('id', $data['ids'])
            ->select('id')
            ->eachById(function (Room $room) use (&$count) {
                if ($this->play->deleteRoom($room)) {
                    $count++;
                }
            });

        return redirect()->route('eduquiz.staff.rooms')->with('notice', "Đã xóa {$count} phòng thi đã chọn.");
    }

    public function qr(Request $request, Room $room, CourseRegistrationQrCode $qr)
    {
        Access::authorize($room, $request->user());
        $result = $qr->renderUrl(route('eduquiz.room', $room->pin), 'svg');

        return response($result->getString())->header('Content-Type', $result->getMimeType());
    }

    public function control(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $data = $request->validate([
            'action' => ['required', 'in:start,pause,resume,close,reveal,next,finish'],
            'version' => ['required', 'integer', 'min:0'],
        ]);
        $this->play->control($room, $data['action'], (int) $data['version']);

        return response()->noContent();
    }

    public function state(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $phase = $room->phase();
        $question = $room->mode === 'live' && ! in_array($phase, ['lobby', 'finished'], true)
            ? $room->questions[$room->current]
            : null;
        $attemptIds = $this->play->attempts($room)->select('id');
        $members = $room->participants()->count();
        $counts = [];
        $answered = 0;
        $correctCount = 0;
        if ($question) {
            $counts = array_fill(0, count($question['options']), 0);
            $answers = Answer::whereIn('attempt_id', $attemptIds)->where('position', $room->current);
            if (in_array($phase, ['closed', 'revealed'], true)) {
                foreach ($answers->select('id', 'choices', 'correct')->lazyById() as $answer) {
                    $answered++;
                    if ($answer->correct) {
                        $correctCount++;
                    }
                    foreach ($answer->choices as $choice) {
                        $counts[$choice]++;
                    }
                }
            } else {
                $answered = $answers->count();
            }
        }

        $leaders = $room->mode === 'live' && in_array($phase, ['closed', 'revealed', 'finished'], true)
            ? DB::table('eduquiz_session_participants as a')
                ->whereIn('a.id', $attemptIds)
                ->leftJoin('eduquiz_answers as answers', 'answers.attempt_id', '=', 'a.id')
                ->groupBy('a.participant_id', 'a.id')
                ->selectRaw('a.participant_id, a.id as attempt_id, coalesce(sum(answers.correct), 0) as score,
                    count(answers.id) as answered, sum(answers.elapsed_seconds) as seconds')
                ->orderByDesc('score')->orderByDesc('answered')->orderBy('seconds')->orderBy('attempt_id')->limit(10)->get()
                ->map(fn ($row) => ['label' => 'Học viên #'.$row->participant_id, 'score' => (int) $row->score])
            : [];

        $participants = DB::table('eduquiz_participants as p')
            ->where('p.session_id', $room->id)
            ->leftJoin('eduquiz_session_participants as a', function ($join) {
                $join->on('a.participant_id', '=', 'p.id')
                    ->whereRaw('a.id = (select max(a2.id) from eduquiz_session_participants as a2 where a2.participant_id = p.id)');
            })
            ->leftJoin('eduquiz_results as r', 'r.attempt_id', '=', 'a.id')
            ->orderByDesc('p.id')
            ->limit(50)
            ->get([
                'p.id',
                'p.name',
                'p.company',
                'a.attempt',
                'a.finished_at',
                'r.score',
                'r.total',
            ])
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'company' => $row->company,
                'attempt' => $row->attempt ? (int) $row->attempt : 1,
                'finished' => $row->finished_at !== null,
                'score' => $row->score !== null ? (int) $row->score : null,
                'total' => $row->total !== null ? (int) $row->total : count($room->questions),
            ])
            ->values();

        return response()->json([
            'phase' => $phase,
            'mode' => $room->mode,
            'members' => $members,
            'answered' => $answered,
            'total' => count($room->questions),
            'version' => $room->version,
            'now' => now()->toIso8601String(),
            'deadline' => $room->deadline?->toIso8601String(),
            'pausedSeconds' => $phase === 'paused' ? $room->paused_seconds : null,
            'questions' => $question ? [[
                'position' => $room->current,
                'prompt' => $question['prompt'],
                'options' => array_column($question['options'], 'text'),
                'image' => $question['image'] ? route('eduquiz.staff.rooms.image', [$room, $room->current]) : null,
                'correct' => $phase === 'revealed' ? array_keys(array_filter(array_column($question['options'], 'correct'))) : null,
                'explanation' => $phase === 'revealed' ? $question['explanation'] : null,
            ]] : [],
            'counts' => $counts,
            'correctCount' => $question && in_array($phase, ['closed', 'revealed'], true) ? $correctCount : null,
            'correctRate' => $question && in_array($phase, ['closed', 'revealed'], true) && $answered > 0
                ? round((100.0 * $correctCount) / $answered, 1)
                : null,
            'leaders' => $leaders,
            'participants' => $participants,
            'completed' => $phase === 'finished' || $room->mode === 'self'
                ? $this->play->attempts($room)->whereNotNull('finished_at')->count()
                : null,
            'analytics' => $phase === 'finished' || $room->mode === 'self'
                ? $this->analytics->forRoom($room)
                : null,
        ]);
    }

    public function logo(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        abort_unless($room->company_logo && Storage::disk('local')->exists($room->company_logo), 404);

        return Storage::disk('local')->response($room->company_logo);
    }

    public function image(Request $request, Room $room, int $position)
    {
        Access::authorize($room, $request->user());
        $path = $room->questions[$position]['image'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function invite(Request $request, Room $room)
    {
        Access::authorize($room, $request->user());
        $data = $request->validate(['contact' => ['required', 'string', 'max:254']]);
        $contact = filter_var($data['contact'], FILTER_VALIDATE_EMAIL)
            ? Contact::email($data['contact'])
            : Contact::phone($data['contact']);
        $token = Str::random(32);

        DB::transaction(function () use ($room, $contact, $token) {
            $room = Room::lockForUpdate()->findOrFail($room->id);
            abort_unless($room->requires_invite && ! $room->finished_at, 409);
            $exists = DB::table('eduquiz_invitations')->where('session_id', $room->id)->where('contact', $contact)->whereNotNull('used_at')->exists();
            if ($exists) {
                throw ValidationException::withMessages(['contact' => 'Mã mời của liên hệ này đã được sử dụng.']);
            }
            DB::table('eduquiz_invitations')->updateOrInsert(['session_id' => $room->id, 'contact' => $contact], [
                'token_hash' => hash('sha256', $token), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('invite_code', $token);
    }

    public function revokeInvite(Request $request, Room $room, int $invitation)
    {
        Access::authorize($room, $request->user());

        $deleted = DB::table('eduquiz_invitations')
            ->where('id', $invitation)
            ->where('session_id', $room->id)
            ->whereNull('used_at')
            ->delete();

        if (! $deleted) {
            return back()->withErrors(['invite' => 'Không thể thu hồi mã mời này (mã không tồn tại hoặc đã được sử dụng).']);
        }

        return back()->with('notice', 'Đã thu hồi mã mời.');
    }

    public function anonymize(Request $request, Room $room, Privacy $privacy)
    {
        abort_if(Access::instructor($request->user()), 403);
        $privacy->anonymize($room);

        return back()->with('notice', 'Đã xóa thông tin định danh và thu hồi quyền truy cập của học viên.');
    }
}
