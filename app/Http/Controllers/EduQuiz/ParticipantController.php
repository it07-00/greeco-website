<?php

namespace App\Http\Controllers\EduQuiz;

use App\Models\EduQuiz\Room;
use App\Services\EduQuiz\Play;
use App\Services\EduQuiz\Privacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Cookie;

class ParticipantController
{
    public function __construct(private Play $play) {}

    public function entry(Request $request, ?Room $room = null)
    {
        if ($room && $this->play->attempt($room, $this->token($request, $room))) {
            return $this->private(response()->view('eduquiz.participant', ['room' => $room]));
        }

        $privacy = app(Privacy::class);

        return $this->private(response()->view('eduquiz.join', [
            'room' => $room,
            'retentionDays' => $privacy->days(),
            'privacyAgreement' => $privacy->agreement($room?->company_name),
        ]));
    }

    public function join(Request $request, ?Room $room = null)
    {
        $data = $request->validate([
            'pin' => ['required', 'digits:8'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['required', 'string', 'max:40'],
            'job_title' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'invite' => ['nullable', 'string', 'max:64'],
            'consent' => ['accepted'],
        ], [
            'pin.digits' => 'Mã phòng gồm 8 chữ số.',
            'name.required' => 'Nhập họ và tên.',
            'email.required' => 'Nhập email.',
            'email.email' => 'Nhập địa chỉ email hợp lệ.',
            'phone.required' => 'Nhập số điện thoại.',
            'job_title.required' => 'Nhập chức vụ.',
            'consent.accepted' => 'Vui lòng đồng ý với thỏa thuận chia sẻ dữ liệu cá nhân.',
        ]);

        if ($room && $room->pin !== (string) $data['pin']) {
            throw ValidationException::withMessages(['pin' => 'Mã phòng không khớp với liên kết.']);
        }
        $room ??= Room::where('pin', $data['pin'])->first();
        if (! $room) {
            throw ValidationException::withMessages(['pin' => 'Không tìm thấy phòng thi.']);
        }
        if ($room->requires_invite && empty($data['invite'])) {
            return redirect()->route('eduquiz.room', $room->pin)
                ->withInput($request->except(['invite', 'consent']))
                ->withErrors(['invite' => 'Phiên này yêu cầu mã mời từ giảng viên.']);
        }

        $token = $this->play->join($room, $data, $this->token($request, $room));

        return $this->private(redirect()->route('eduquiz.room', $room->pin)->withCookie($this->cookie($request, $room, $token)));
    }

    public function state(Request $request, Room $room): JsonResponse
    {
        $token = $this->token($request, $room);
        $attempt = $this->play->attempt($room, $token);
        abort_unless($attempt, 403);

        if (! $attempt->finished_at && $attempt->deadline && $attempt->deadline <= now()) {
            $this->play->submit($room, $token);
            $attempt->refresh();
        }

        $phase = $room->mode === 'self'
            ? ($attempt->finished_at ? 'finished' : 'open')
            : $room->phase();

        // A finish can commit between route binding and reading the attempt.
        if ($attempt->finished_at) {
            $phase = 'finished';
        }

        $visible = match ($phase) {
            'lobby', 'finished' => [],
            default => $room->mode === 'self' ? array_keys($room->questions) : [$room->current],
        };
        $answers = $attempt->answers()->whereIn('position', $visible)->pluck('choices', 'position');
        $questions = [];
        foreach ($visible as $position) {
            $question = $room->questions[$position];
            $questions[] = [
                'position' => $position,
                'prompt' => $question['prompt'],
                'multiple' => count(array_filter(array_column($question['options'], 'correct'))) > 1,
                'options' => array_column($question['options'], 'text'),
                'image' => $question['image'] ? route('eduquiz.image', [$room->pin, $position]) : null,
                'choices' => $answers->get($position),
                'correct' => $phase === 'revealed' ? array_keys(array_filter(array_column($question['options'], 'correct'))) : null,
                'explanation' => $phase === 'revealed' ? $question['explanation'] : null,
            ];
        }

        $review = [];
        if ($phase === 'finished') {
            $allAnswers = $attempt->answers()->get()->keyBy('position');
            foreach ($room->questions as $position => $question) {
                $answer = $allAnswers->get($position);
                $choices = $answer ? array_values($answer->choices ?? []) : [];
                $review[] = [
                    'position' => $position,
                    'prompt' => $question['prompt'],
                    'options' => array_column($question['options'], 'text'),
                    'image' => $question['image'] ? route('eduquiz.image', [$room->pin, $position]) : null,
                    'choices' => $choices,
                    'correct' => array_keys(array_filter(array_column($question['options'], 'correct'))),
                    'isCorrect' => $answer ? (bool) $answer->correct : false,
                    'answered' => count($choices) > 0,
                    'explanation' => $question['explanation'] ?? null,
                ];
            }
        }

        $participant = $attempt->participant;

        return $this->private(response()->json([
            'phase' => $phase,
            'mode' => $room->mode,
            'total' => count($room->questions),
            'members' => $room->participants()->count(),
            'deadline' => ($room->mode === 'self' ? $attempt->deadline : $room->deadline)?->toIso8601String(),
            'pausedSeconds' => $phase === 'paused' ? $room->paused_seconds : null,
            'now' => now()->toIso8601String(),
            'questions' => $questions,
            'review' => $review,
            'result' => $attempt->finished_at ? $attempt->result?->only('score', 'total', 'elapsed_seconds') : null,
            'feedback' => $participant?->feedback_submitted_at ? [
                'rating' => $participant->feedback_rating,
                'comment' => $participant->feedback_comment,
                'submittedAt' => $participant->feedback_submitted_at->toIso8601String(),
            ] : null,
            'attempt' => $attempt->attempt,
            'attemptLimit' => $room->attempt_limit,
            'retry' => $room->mode === 'self' && $attempt->finished_at && ! $room->finished_at && $attempt->attempt < $room->attempt_limit,
        ]));
    }

    public function answer(Request $request, Room $room)
    {
        $token = $this->token($request, $room);
        abort_unless($token, 403);
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0'],
            'choices' => [$room->mode === 'live' ? 'required' : 'present', 'array', 'max:6'],
            'choices.*' => ['integer', 'between:0,5', 'distinct'],
        ]);
        $choices = array_map('intval', $data['choices']);
        sort($choices, SORT_NUMERIC);
        $this->play->answer($room, $token, (int) $data['position'], $choices);

        return response()->noContent();
    }

    public function submit(Request $request, Room $room)
    {
        $token = $this->token($request, $room);
        abort_unless($token, 403);
        $this->play->submit($room, $token);

        return response()->noContent();
    }

    public function retry(Request $request, Room $room)
    {
        $token = $this->token($request, $room);
        abort_unless($token, 403);
        $token = $this->play->retry($room, $token);

        return response()->noContent()->withCookie($this->cookie($request, $room, $token));
    }

    public function feedback(Request $request, Room $room): JsonResponse
    {
        $attempt = $this->play->attempt($room, $this->token($request, $room));
        abort_unless($attempt, 403);

        if (! $attempt->finished_at && $room->phase() !== 'finished') {
            abort(409, 'Vui lòng hoàn thành bài kiểm tra trước khi gửi đánh giá.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá bài giảng.',
            'rating.integer' => 'Mức đánh giá không hợp lệ.',
            'rating.between' => 'Mức đánh giá từ 1 đến 5 sao.',
            'comment.max' => 'Nội dung góp ý tối đa 2000 ký tự.',
        ]);

        $comment = isset($data['comment']) && trim($data['comment']) !== ''
            ? trim($data['comment'])
            : null;

        $participant = $attempt->participant;
        $participant->update([
            'feedback_rating' => (int) $data['rating'],
            'feedback_comment' => $comment,
            'feedback_submitted_at' => now(),
        ]);

        return $this->private(response()->json([
            'feedback' => [
                'rating' => $participant->feedback_rating,
                'comment' => $participant->feedback_comment,
                'submittedAt' => $participant->feedback_submitted_at->toIso8601String(),
            ],
        ]));
    }

    public function logo(Room $room)
    {
        abort_unless($room->company_logo && Storage::disk('local')->exists($room->company_logo), 404);

        return $this->private(Storage::disk('local')->response($room->company_logo));
    }

    public function image(Request $request, Room $room, int $position)
    {
        $attempt = $this->play->attempt($room, $this->token($request, $room));
        abort_unless($attempt, 403);
        abort_unless(
            $room->mode === 'self'
                || $attempt->finished_at !== null
                || ($room->current === $position && ! in_array($room->phase(), ['lobby', 'finished'], true)),
            404,
        );
        $path = $room->questions[$position]['image'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return $this->private(Storage::disk('local')->response($path));
    }

    private function token(Request $request, Room $room): ?string
    {
        return $request->cookie('eduquiz_'.$room->pin);
    }

    private function cookie(Request $request, Room $room, string $token): Cookie
    {
        return cookie('eduquiz_'.$room->pin, $token, 43200, '/eduquiz/'.$room->pin, null,
            $request->isSecure() || app()->isProduction(), true, false, 'lax');
    }

    private function private($response)
    {
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
