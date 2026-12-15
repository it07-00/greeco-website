<?php

namespace App\Http\Controllers\EduQuiz;

use App\Models\EduQuiz\Question;
use App\Models\EduQuiz\Quiz;
use App\Models\EduQuiz\Room;
use App\Models\User;
use App\Services\EduQuiz\Access;
use App\Services\EduQuiz\Privacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $rooms = Access::scope(Room::query(), $user);
        $attemptsQuery = DB::table('eduquiz_session_participants as a')
            ->join('eduquiz_participants as p', 'p.id', '=', 'a.participant_id')
            ->join('eduquiz_sessions as s', 's.id', '=', 'p.session_id');

        if (Access::instructor($user)) {
            $attemptsQuery->where('s.owner_id', $user->id);
        }

        $totalRooms = (clone $rooms)->count();
        $openRooms = (clone $rooms)->whereNull('finished_at')->count();
        $totalAttempts = (clone $attemptsQuery)->count();
        $completedAttempts = (clone $attemptsQuery)->whereNotNull('a.finished_at')->count();

        return view('eduquiz.admin.index', [
            'stats' => [
                [
                    'label' => 'Ngân hàng câu hỏi',
                    'value' => Access::scope(Question::query(), $user)->count(),
                    'sub' => 'Câu hỏi trắc nghiệm hiện có',
                    'href' => route('eduquiz.staff.questions'),
                ],
                [
                    'label' => 'Bộ đề thi',
                    'value' => Access::scope(Quiz::query(), $user)->count(),
                    'sub' => 'Đề thi đã biên soạn',
                    'href' => route('eduquiz.staff.quizzes'),
                ],
                [
                    'label' => 'Phiên đang mở',
                    'value' => $openRooms,
                    'sub' => 'Tổng cộng '.$totalRooms.' phiên đã tạo',
                    'href' => route('eduquiz.staff.rooms'),
                ],
                [
                    'label' => 'Lượt làm bài',
                    'value' => $totalAttempts,
                    'sub' => $completedAttempts.' lượt đã hoàn thành',
                    'href' => route('eduquiz.staff.results'),
                ],
            ],
            'rooms' => $rooms->withCount('participants')->latest('id')->limit(6)->get(),
        ]);
    }

    public function settings(Request $request, Privacy $privacy)
    {
        abort_if(Access::instructor($request->user()), 403);

        $instructors = DB::table('eduquiz_instructors')
            ->join('users', 'users.id', '=', 'eduquiz_instructors.user_id')
            ->orderBy('users.name')
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'questions_count' => DB::table('eduquiz_questions')
                    ->selectRaw('count(*)')
                    ->whereColumn('owner_id', 'users.id')
                    ->whereNull('deleted_at'),
                'quizzes_count' => DB::table('eduquiz_quizzes')
                    ->selectRaw('count(*)')
                    ->whereColumn('owner_id', 'users.id')
                    ->whereNull('deleted_at'),
                'rooms_count' => DB::table('eduquiz_sessions')
                    ->selectRaw('count(*)')
                    ->whereColumn('owner_id', 'users.id')
                    ->whereNull('deleted_at'),
            ])
            ->get();

        return view('eduquiz.admin.settings', [
            'retentionDays' => $privacy->days(),
            'privacyAgreement' => $privacy->rawAgreement() ?? '',
            'defaultAgreement' => $privacy->defaultAgreement(),
            'instructors' => $instructors,
        ]);
    }

    public function saveSettings(Request $request)
    {
        abort_if(Access::instructor($request->user()), 403);
        $data = $request->validate([
            'retention_days' => ['required', 'integer', 'between:1,3650'],
            'privacy_agreement' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['privacy_agreement'] = filled($data['privacy_agreement'] ?? null)
            ? trim($data['privacy_agreement'])
            : null;
        DB::table('eduquiz_settings')->updateOrInsert(['id' => 1], $data);

        return back()->with('notice', 'Đã lưu cài đặt lưu giữ và thỏa thuận dữ liệu.');
    }

    public function storeInstructor(Request $request)
    {
        abort_if(Access::instructor($request->user()), 403);

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email', '')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ], [
            'name.required' => 'Nhập họ và tên giảng viên.',
            'email.unique' => 'Email này đã tồn tại trong hệ thống.',
            'password.min' => 'Mật khẩu giảng viên cần tối thiểu 12 ký tự.',
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            DB::table('eduquiz_instructors')->insert(['user_id' => $user->id]);
        });

        return back()->with('notice', 'Đã tạo tài khoản giảng viên.');
    }

    public function deleteInstructor(Request $request, User $user)
    {
        abort_if(Access::instructor($request->user()), 403);
        abort_unless(Access::instructor($user), 404);

        $ownsData = Question::withTrashed()->where('owner_id', $user->id)->exists()
            || Quiz::withTrashed()->where('owner_id', $user->id)->exists()
            || Room::withTrashed()->where('owner_id', $user->id)->exists();

        if ($ownsData) {
            return back()->withErrors([
                'instructor' => 'Không thể xóa tài khoản giảng viên đang sở hữu câu hỏi, bộ đề hoặc phòng thi.',
            ]);
        }

        DB::transaction(function () use ($user) {
            $user->delete();
        });

        return back()->with('notice', 'Đã xóa tài khoản giảng viên.');
    }
}
