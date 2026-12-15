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

        return view('eduquiz.admin.index', [
            'counts' => [
                'Câu hỏi' => Access::scope(Question::query(), $user)->count(),
                'Bộ đề' => Access::scope(Quiz::query(), $user)->count(),
                'Phiên đang mở' => (clone $rooms)->whereNull('finished_at')->count(),
            ],
            'rooms' => $rooms->latest('id')->limit(5)->get(),
        ]);
    }

    public function settings(Request $request, Privacy $privacy)
    {
        abort_if(Access::instructor($request->user()), 403);

        return view('eduquiz.admin.settings', [
            'retentionDays' => $privacy->days(),
            'privacyAgreement' => $privacy->rawAgreement() ?? '',
            'defaultAgreement' => $privacy->defaultAgreement(),
            'instructors' => DB::table('eduquiz_instructors')
                ->join('users', 'users.id', '=', 'eduquiz_instructors.user_id')
                ->orderBy('users.name')
                ->get(['users.id', 'users.name', 'users.email']),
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
