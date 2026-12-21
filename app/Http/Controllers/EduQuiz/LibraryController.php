<?php

namespace App\Http\Controllers\EduQuiz;

use App\Models\Course;
use App\Models\EduQuiz\Question;
use App\Models\EduQuiz\Quiz;
use App\Models\User;
use App\Services\EduQuiz\Access;
use App\Services\EduQuiz\CourseResolver;
use App\Services\EduQuiz\QuestionInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LibraryController
{
    public function __construct(
        private QuestionInput $input,
        private CourseResolver $courses,
    ) {}

    public function questions(Request $request)
    {
        $query = Access::scope(Question::query(), $request->user())
            ->with(['quizzes:id,title'])
            ->withCount('options')
            ->latest('id');
        if ($search = $request->string('q')->trim()->limit(150)->value()) {
            $query->whereLike('prompt', '%'.$search.'%');
        }
        if ($quizId = $request->integer('quiz')) {
            $query->whereHas('quizzes', fn ($q) => $q->where('eduquiz_quizzes.id', $quizId));
        }

        return view('eduquiz.admin.questions', [
            'questions' => $query->paginate(20)->withQueryString(),
            'quizzes' => Access::scope(Quiz::query(), $request->user())->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function editQuestion(Request $request, ?Question $question = null)
    {
        if ($question) {
            Access::authorize($question, $request->user());
        }

        $owner = $question ? User::findOrFail($question->owner_id) : $request->user();
        $quizzes = Access::scope(Quiz::query(), $owner)->orderBy('title')->get(['id', 'title']);

        return view('eduquiz.admin.question', [
            'question' => $question?->load(['options', 'quizzes:id,title']),
            'quizzes' => $quizzes,
            'selectedQuizIds' => $question ? $question->quizzes->pluck('id')->all() : ($request->integer('quiz') ? [$request->integer('quiz')] : []),
            'revisions' => $question
                ? DB::table('eduquiz_question_revisions')->where('question_id', $question->id)
                    ->leftJoin('users', 'users.id', '=', 'eduquiz_question_revisions.editor_id')
                    ->latest('eduquiz_question_revisions.id')
                    ->select('content', 'eduquiz_question_revisions.created_at', 'users.name')->paginate(10)
                : collect(),
        ]);
    }

    public function saveQuestion(Request $request, ?Question $question = null)
    {
        if ($question) {
            Access::authorize($question, $request->user());
        }
        $request->validate([
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'options' => ['required', 'array', 'max:6'],
            'quiz_ids' => ['nullable', 'array'],
            'quiz_ids.*' => ['integer'],
            'new_quiz_title' => ['nullable', 'string', 'max:255'],
        ]);
        [$attributes, $options] = $this->input->validate($request->all());
        if ($image = $request->file('image')) {
            $attributes['image'] = $image->store('eduquiz/questions', 'local');
            abort_unless($attributes['image'], 500, 'Không lưu được ảnh.');
        } elseif ($request->boolean('remove_image')) {
            $attributes['image'] = null;
        }

        $isNew = ! $question;
        $question ??= new Question(['owner_id' => $request->user()->id]);
        try {
            $question->revise($attributes, $options, $request->user()->id);

            if ($request->has('sync_quizzes') || $request->filled('quiz_ids') || $request->filled('new_quiz_title')) {
                $targetQuizIds = array_map('intval', $request->input('quiz_ids', []));
                if ($newTitle = trim((string) $request->input('new_quiz_title', ''))) {
                    $createdQuiz = Quiz::create([
                        'owner_id' => $question->owner_id,
                        'title' => $newTitle,
                    ]);
                    $targetQuizIds[] = $createdQuiz->id;
                }
                $this->syncQuestionQuizzes($question, array_values(array_unique($targetQuizIds)), $isNew);
            }
        } catch (\Throwable $exception) {
            if ($image) {
                Storage::disk('local')->delete($attributes['image']);
            }
            throw $exception;
        }

        return redirect()->route('eduquiz.staff.questions.edit', $question)->with('notice', 'Đã lưu câu hỏi và lịch sử chỉnh sửa.');
    }

    public function duplicate(Request $request, Question $question)
    {
        Access::authorize($question, $request->user());
        $snapshot = $question->snapshot();
        $options = $snapshot['options'];
        unset($snapshot['options']);
        $snapshot['prompt'] = mb_substr('Bản sao · '.$snapshot['prompt'], 0, 2500);
        $copy = new Question(['owner_id' => $request->user()->id]);
        $copy->revise($snapshot, $options, $request->user()->id);

        return redirect()->route('eduquiz.staff.questions.edit', $copy)->with('notice', 'Đã nhân bản câu hỏi.');
    }

    public function deleteQuestion(Request $request, Question $question)
    {
        Access::authorize($question, $request->user());
        $question->delete();

        return redirect()->route('eduquiz.staff.questions')->with('notice', 'Đã xóa câu hỏi.');
    }

    public function deleteAllQuestions(Request $request)
    {
        $count = Access::scope(Question::query(), $request->user())->delete();

        return redirect()->route('eduquiz.staff.questions')->with('notice', "Đã xóa {$count} câu hỏi.");
    }

    public function bulkDeleteQuestions(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Chọn ít nhất một câu hỏi để xóa.',
        ]);

        $count = Access::scope(Question::query(), $request->user())
            ->whereIn('id', $data['ids'])
            ->delete();

        return redirect()->route('eduquiz.staff.questions')->with('notice', "Đã xóa {$count} câu hỏi đã chọn.");
    }

    public function bulkAttachQuestions(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'quiz_id' => ['required', 'integer'],
        ], [
            'ids.required' => 'Chọn ít nhất một câu hỏi.',
            'quiz_id.required' => 'Chọn bộ đề cần gắn.',
        ]);

        $quiz = Quiz::findOrFail($data['quiz_id']);
        Access::authorize($quiz, $request->user());

        $owner = User::findOrFail($quiz->owner_id);
        $validQuestionIds = Access::scope(Question::query(), $owner)
            ->whereIn('id', $data['ids'])
            ->pluck('id')
            ->all();

        $added = $this->attachQuestionsToQuiz($quiz, $validQuestionIds);

        return redirect()->route('eduquiz.staff.questions')
            ->with('notice', "Đã gắn {$added} câu hỏi vào bộ đề \"{$quiz->title}\".");
    }

    public function bulkUpdateSeconds(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'seconds' => ['required', 'integer', 'between:5,600'],
        ], [
            'ids.required' => 'Chọn ít nhất một câu hỏi để cập nhật thời gian.',
            'seconds.required' => 'Chọn hoặc nhập thời gian trả lời.',
            'seconds.between' => 'Thời gian mỗi câu phải từ 5 đến 600 giây.',
        ]);

        $count = Access::scope(Question::query(), $request->user())
            ->whereIn('id', $data['ids'])
            ->update(['seconds' => (int) $data['seconds']]);

        return redirect()->route('eduquiz.staff.questions')
            ->with('notice', "Đã cập nhật thời gian trả lời ({$data['seconds']} giây) cho {$count} câu hỏi.");
    }

    public function image(Request $request, Question $question)
    {
        Access::authorize($question, $request->user());
        abort_unless($question->image && Storage::disk('local')->exists($question->image), 404);

        return Storage::disk('local')->response($question->image);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'extensions:xlsx,csv', 'max:3072'],
            'quiz_id' => ['nullable', 'integer'],
            'new_quiz_title' => ['nullable', 'string', 'max:255'],
        ]);
        $file = $request->file('file');
        $rows = $this->input->read($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        $editor = $request->user()->id;

        $targetQuiz = null;
        if ($request->filled('quiz_id')) {
            $targetQuiz = Quiz::findOrFail($request->integer('quiz_id'));
            Access::authorize($targetQuiz, $request->user());
        }

        $createdIds = [];
        DB::transaction(function () use ($rows, $editor, $request, &$targetQuiz, &$createdIds) {
            foreach ($rows as [$attributes, $options]) {
                $q = new Question(['owner_id' => $targetQuiz ? $targetQuiz->owner_id : $editor]);
                $q->revise($attributes, $options, $editor);
                $createdIds[] = $q->id;
            }

            if (! $targetQuiz && ($newTitle = trim((string) $request->input('new_quiz_title', '')))) {
                $targetQuiz = Quiz::create([
                    'owner_id' => $editor,
                    'title' => $newTitle,
                ]);
            }

            if ($targetQuiz && $createdIds) {
                $this->attachQuestionsToQuiz($targetQuiz, $createdIds);
            }
        });

        $message = 'Đã nhập '.count($rows).' câu hỏi'
            .($targetQuiz ? ' và gắn vào bộ đề "'.$targetQuiz->title.'".' : '.');

        return back()->with('notice', $message);
    }

    public function template()
    {
        return response()->streamDownload(fn () => $this->input->template()->save('php://output'), 'eduquiz-cau-hoi-mau.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function quizzes(Request $request)
    {
        $quizzes = Access::scope(Quiz::query(), $request->user())->with('course')->withCount('questions')->latest('id');
        if ($request->integer('course')) {
            $quizzes->where('course_id', $request->integer('course'));
        }
        if ($search = $request->string('q')->trim()->limit(150)->value()) {
            $quizzes->whereLike('title', '%'.$search.'%');
        }

        return view('eduquiz.admin.quizzes', [
            'quizzes' => $quizzes->paginate(20)->withQueryString(),
            'courses' => Course::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function courses(Request $request)
    {
        $quizzes = Access::scope(Quiz::query(), $request->user())->selectRaw('count(*)')->whereColumn('course_id', 'courses.id');
        $query = Course::select('id', 'title', 'description', 'is_active')
            ->addSelect(['quiz_count' => $quizzes])
            ->orderBy('title');

        if ($search = $request->string('q')->trim()->limit(150)->value()) {
            $query->whereLike('title', '%'.$search.'%');
        }

        return view('eduquiz.admin.courses', [
            'courses' => $query->paginate(30)->withQueryString(),
        ]);
    }

    public function storeCourse(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Nhập tên khóa đào tạo.',
        ]);

        $title = trim($data['title']);
        $existing = $this->courses->findByTitle($title);
        if ($existing) {
            return redirect()->route('eduquiz.staff.courses', ['q' => $existing->title])
                ->with('notice', 'Khóa đào tạo đã tồn tại trong danh sách.');
        }

        $course = $this->courses->createInternal($title, filled($data['description'] ?? null) ? trim($data['description']) : null);

        return redirect()->route('eduquiz.staff.courses')
            ->with('notice', 'Đã thêm khóa đào tạo "'.$course->title.'".');
    }

    public function updateCourse(Request $request, Course $course)
    {
        abort_if($course->is_active, 403, 'Chỉ có thể chỉnh sửa khóa đào tạo nội bộ EduQuiz tại đây.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'title.required' => 'Nhập tên khóa đào tạo.',
        ]);

        $title = trim($data['title']);
        $existing = $this->courses->findByTitle($title);
        if ($existing && $existing->id !== $course->id) {
            throw ValidationException::withMessages(['title' => 'Tên khóa đào tạo đã tồn tại.']);
        }

        $course->update([
            'title' => $title,
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
        ]);

        return redirect()->route('eduquiz.staff.courses')->with('notice', 'Đã cập nhật khóa đào tạo "'.$course->title.'".');
    }

    public function deleteCourse(Request $request, Course $course)
    {
        abort_if($course->is_active, 403, 'Không thể xóa khóa đào tạo đang hiển thị trên website.');

        $title = $course->title;
        $course->delete();

        return redirect()->route('eduquiz.staff.courses')->with('notice', 'Đã xóa khóa đào tạo "'.$title.'".');
    }

    public function editQuiz(Request $request, ?Quiz $quiz = null)
    {
        if ($quiz) {
            Access::authorize($quiz, $request->user());
        }

        $courses = Course::orderBy('title')->get(['id', 'title']);
        $selectedCourseTitle = $quiz?->course?->title;
        if ($selectedCourseTitle === null && $request->integer('course')) {
            $selectedCourseTitle = $courses->firstWhere('id', $request->integer('course'))?->title;
        }

        return view('eduquiz.admin.quiz', [
            'quiz' => $quiz?->load('questions:id,prompt', 'course:id,title'),
            'questions' => Access::scope(Question::query(), $this->quizOwner($request, $quiz))->latest('id')->get(['id', 'prompt']),
            'courses' => $courses,
            'selectedCourseTitle' => $selectedCourseTitle,
        ]);
    }

    public function saveQuiz(Request $request, ?Quiz $quiz = null)
    {
        if ($quiz) {
            Access::authorize($quiz, $request->user());
        }
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'questions' => ['required', 'array', 'min:1', 'max:100'],
            'questions.*' => ['required', 'integer', 'distinct'],
        ]);

        $courseId = $data['course_id'] ?? null;
        if (array_key_exists('course_name', $data)) {
            $courseName = trim((string) ($data['course_name'] ?? ''));
            $courseId = $courseName !== ''
                ? $this->courses->resolveOrCreate($courseName)->id
                : null;
        }

        $ids = array_values($data['questions']);
        $questions = Access::scope(Question::query(), $this->quizOwner($request, $quiz))
            ->whereKey($ids)->orderBy('id')->lockForUpdate();

        $ownerId = $request->user()->id;
        $quiz = DB::transaction(function () use ($data, $courseId, $ids, $quiz, $questions, $ownerId) {
            $quiz = $quiz ? Quiz::lockForUpdate()->findOrFail($quiz->id) : new Quiz(['owner_id' => $ownerId]);
            // Keep question validation and attachment atomic against deletion from the bank.
            if ($questions->get(['id'])->count() !== count($ids)) {
                throw ValidationException::withMessages(['questions' => 'Có câu hỏi không còn khả dụng.']);
            }
            $quiz->fill(['title' => $data['title'], 'course_id' => $courseId])->save();
            $positions = [];
            foreach ($ids as $position => $id) {
                $positions[$id] = ['position' => $position];
            }

            // Rebuild positions together to support swaps under the unique index.
            $quiz->questions()->detach();
            $quiz->questions()->attach($positions);

            return $quiz;
        }, 3);

        return redirect()->route('eduquiz.staff.quizzes.edit', $quiz)->with('notice', 'Đã lưu bộ đề.');
    }

    public function duplicateQuiz(Request $request, Quiz $quiz)
    {
        Access::authorize($quiz, $request->user());

        $copy = DB::transaction(function () use ($request, $quiz) {
            $questionIds = DB::table('eduquiz_quiz_questions')
                ->where('quiz_id', $quiz->id)
                ->orderBy('position')
                ->pluck('question_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $copy = Quiz::create([
                'owner_id' => $request->user()->id,
                'course_id' => $quiz->course_id,
                'title' => mb_substr('Bản sao · '.$quiz->title, 0, 255),
            ]);

            if ($questionIds) {
                $this->writeQuizQuestionOrder($copy->id, $questionIds);
            }

            return $copy;
        }, 3);

        return redirect()->route('eduquiz.staff.quizzes.edit', $copy)->with('notice', 'Đã nhân bản bộ đề.');
    }

    public function deleteQuiz(Request $request, Quiz $quiz)
    {
        Access::authorize($quiz, $request->user());
        $quiz->delete();

        return redirect()->route('eduquiz.staff.quizzes')->with('notice', 'Đã xóa bộ đề.');
    }

    public function deleteAllQuizzes(Request $request)
    {
        $count = Access::scope(Quiz::query(), $request->user())->delete();

        return redirect()->route('eduquiz.staff.quizzes')->with('notice', "Đã xóa {$count} bộ đề.");
    }

    public function bulkDeleteQuizzes(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Chọn ít nhất một bộ đề để xóa.',
        ]);

        $count = Access::scope(Quiz::query(), $request->user())
            ->whereIn('id', $data['ids'])
            ->delete();

        return redirect()->route('eduquiz.staff.quizzes')->with('notice', "Đã xóa {$count} bộ đề đã chọn.");
    }

    public function bulkAssignCourse(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'course_id' => ['required', 'string'],
        ], [
            'ids.required' => 'Chọn ít nhất một bộ đề.',
            'course_id.required' => 'Chọn khóa đào tạo cần gán.',
        ]);

        $targetCourseId = null;
        $courseLabel = 'Chưa gán khóa đào tạo';
        if ($data['course_id'] !== 'none') {
            $course = Course::findOrFail((int) $data['course_id']);
            $targetCourseId = $course->id;
            $courseLabel = $course->title;
        }

        $count = Access::scope(Quiz::query(), $request->user())
            ->whereIn('id', $data['ids'])
            ->update(['course_id' => $targetCourseId]);

        return redirect()->route('eduquiz.staff.quizzes')
            ->with('notice', $targetCourseId
                ? "Đã gán {$count} bộ đề vào khóa \"{$courseLabel}\"."
                : "Đã gỡ liên kết khóa đào tạo khỏi {$count} bộ đề.");
    }

    private function syncQuestionQuizzes(Question $question, array $targetQuizIds, bool $onlyAttach = false): void
    {
        $ownerQuizzes = Quiz::where('owner_id', $question->owner_id)->get(['id']);
        $allowedIds = $ownerQuizzes->pluck('id')->all();
        $targetSet = array_values(array_intersect($targetQuizIds, $allowedIds));

        DB::transaction(function () use ($question, $allowedIds, $targetSet, $onlyAttach) {
            foreach ($allowedIds as $quizId) {
                $shouldHave = in_array($quizId, $targetSet, true);
                if (! $shouldHave && $onlyAttach) {
                    continue;
                }

                $quiz = Quiz::lockForUpdate()->find($quizId);
                if (! $quiz) {
                    continue;
                }

                $currentIds = DB::table('eduquiz_quiz_questions')
                    ->where('quiz_id', $quiz->id)
                    ->orderBy('position')
                    ->pluck('question_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $hasNow = in_array($question->id, $currentIds, true);
                if ($shouldHave && ! $hasNow) {
                    $currentIds[] = $question->id;
                    $this->writeQuizQuestionOrder($quiz->id, $currentIds);
                } elseif (! $shouldHave && $hasNow) {
                    $currentIds = array_values(array_filter($currentIds, fn ($id) => $id !== $question->id));
                    $this->writeQuizQuestionOrder($quiz->id, $currentIds);
                }
            }
        }, 3);
    }

    private function attachQuestionsToQuiz(Quiz $quiz, array $questionIds): int
    {
        if (! $questionIds) {
            return 0;
        }

        return DB::transaction(function () use ($quiz, $questionIds) {
            $quiz = Quiz::lockForUpdate()->findOrFail($quiz->id);
            $currentIds = DB::table('eduquiz_quiz_questions')
                ->where('quiz_id', $quiz->id)
                ->orderBy('position')
                ->pluck('question_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $added = 0;
            foreach ($questionIds as $id) {
                $id = (int) $id;
                if (! in_array($id, $currentIds, true)) {
                    $currentIds[] = $id;
                    $added++;
                }
            }

            if ($added > 0) {
                $this->writeQuizQuestionOrder($quiz->id, $currentIds);
            }

            return $added;
        }, 3);
    }

    private function writeQuizQuestionOrder(int $quizId, array $questionIds): void
    {
        DB::table('eduquiz_quiz_questions')->where('quiz_id', $quizId)->delete();
        $rows = [];
        foreach (array_values($questionIds) as $position => $questionId) {
            $rows[] = [
                'quiz_id' => $quizId,
                'question_id' => $questionId,
                'position' => $position,
            ];
        }
        if ($rows) {
            DB::table('eduquiz_quiz_questions')->insert($rows);
        }
    }

    private function quizOwner(Request $request, ?Quiz $quiz): User
    {
        return $quiz && $quiz->owner_id !== $request->user()->id
            ? User::findOrFail($quiz->owner_id)
            : $request->user();
    }
}
