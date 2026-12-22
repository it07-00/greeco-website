<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\EduQuiz\Attempt;
use App\Models\EduQuiz\Question;
use App\Models\EduQuiz\Quiz;
use App\Models\EduQuiz\Room;
use App\Models\User;
use App\Services\EduQuiz\Access;
use App\Services\EduQuiz\Play;
use App\Services\EduQuiz\Privacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EduQuizTest extends TestCase
{
    use RefreshDatabase;

    private int $joinSequence = 0;

    public function test_admin_can_build_a_quiz_and_publish_a_room_with_a_frozen_question_snapshot(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        foreach (['index', 'questions', 'questions.edit', 'quizzes', 'quizzes.edit', 'courses', 'rooms', 'participants', 'results', 'settings'] as $page) {
            $this->get(route('eduquiz.staff.'.$page))->assertOk();
        }

        $question = $this->question('Kiểm kê khí nhà kính');
        $other = $this->question('Câu số hai');
        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Khóa kiểm kê',
            'questions' => [$other->id, $question->id],
        ])->assertRedirect();
        $quiz = Quiz::sole();
        $this->get(route('eduquiz.staff.quizzes.edit', $quiz))->assertOk();
        $this->post(route('eduquiz.staff.rooms.create'), ['quiz_id' => $quiz->id, 'mode' => 'live'])->assertRedirect();
        $room = Room::sole();
        $this->get(route('eduquiz.staff.rooms.show', $room))->assertOk()->assertSee($room->pin);
        $this->get(route('eduquiz.staff.rooms.qr', $room))->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);
        $this->post(route('eduquiz.staff.questions.save', $question), $this->questionData('Nội dung đã cập nhật'))->assertRedirect();
        $this->assertDatabaseCount('eduquiz_question_revisions', 3);
        $this->assertSame(['Câu số hai', 'Kiểm kê khí nhà kính'], array_column($room->questions, 'prompt'));
        $this->post(route('eduquiz.staff.questions.copy', $other))->assertRedirect();
        $this->assertDatabaseCount('eduquiz_questions', 3);
    }

    public function test_live_controls_protect_answers_and_grade_once_using_the_server_clock(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin);
        $room->update(['questions' => [$room->questions[0], [...$room->questions[0], 'prompt' => 'Câu tiếp theo']]]);
        $this->get(route('eduquiz.room', $room->pin))->assertOk()->assertSee($room->pin);
        $this->getJson(route('eduquiz.state', $room->pin))->assertForbidden();
        $this->postJson(route('eduquiz.staff.rooms.control', $room), ['action' => 'start', 'version' => 0])->assertUnauthorized();

        $this->join($room);
        $this->get(route('eduquiz.room', $room->pin))->assertOk()->assertSee('data-quiz="learner"', false);
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('phase', 'lobby')->assertJsonPath('questions', []);
        $this->control($admin, $room, 'start', 0)->assertNoContent();
        $this->control($admin, $room, 'start', 0)->assertConflict();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('questions.0.correct', null)
            ->assertJsonPath('questions.0.explanation', null)->assertDontSee('viên@example.test');
        $this->control($admin, $room, 'pause', 1)->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertConflict();
        $this->travel(40)->seconds();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('phase', 'paused');
        $this->control($admin, $room, 'resume', 2)->assertNoContent();

        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [4]])->assertUnprocessable();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [0]])->assertConflict();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('questions.0.choices', [1]);
        $this->assertDatabaseCount('eduquiz_answers', 1);

        $this->travel(45)->seconds();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('phase', 'closed');
        $this->control($admin, $room, 'reveal', 3)->assertNoContent();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('questions.0.correct', [1]);
        $this->actingAs($admin)->getJson(route('eduquiz.staff.rooms.state', $room))->assertOk()
            ->assertJsonPath('counts', [0, 1])->assertJsonPath('leaders.0.score', 1);
        Auth::forgetGuards();
        $this->control($admin, $room, 'next', 4)->assertNoContent();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('questions.0.prompt', 'Câu tiếp theo');
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertConflict();
        $this->control($admin, $room, 'close', 5)->assertNoContent();
        $this->control($admin, $room, 'finish', 6)->assertNoContent();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('result.score', 1)->assertJsonPath('result.total', 2);
        $this->assertDatabaseCount('eduquiz_results', 1);
    }

    public function test_deleting_a_quiz_keeps_its_room_and_result_and_removes_it_from_new_room_choices(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin, 'self');
        $quiz = Quiz::findOrFail($room->quiz_id);
        $this->actingAs($admin);
        $question = $this->question($room->questions[0]['prompt']);
        $quiz->questions()->attach($question, ['position' => 0]);
        $this->join($room);
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();

        $this->actingAs($admin)->get(route('eduquiz.staff.quizzes'))->assertOk()->assertSee('Xóa bộ đề');
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertSee('<option value="'.$quiz->id.'"', false);
        $this->delete(route('eduquiz.staff.quizzes.delete', $quiz))->assertRedirect(route('eduquiz.staff.quizzes'));

        $this->get(route('eduquiz.staff.quizzes'))->assertOk()->assertDontSee($quiz->title);
        $this->get(route('eduquiz.staff.questions'))->assertOk()->assertSee($question->prompt);
        $this->get(route('eduquiz.staff.quizzes.edit', $quiz))->assertNotFound();
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertDontSee('<option value="'.$quiz->id.'"', false);
        $this->post(route('eduquiz.staff.rooms.create'), ['quiz_id' => $quiz->id, 'mode' => 'live'])->assertNotFound();
        $this->get(route('eduquiz.staff.rooms.show', $room))->assertOk()->assertSee($room->pin);
        $this->get(route('eduquiz.staff.results.detail', Attempt::sole()))->assertOk();
        $this->assertDatabaseCount('eduquiz_results', 1);
    }

    public function test_deleting_a_used_question_requires_ownership_and_keeps_existing_room_content(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        DB::table('eduquiz_instructors')->insert([['user_id' => $owner->id], ['user_id' => $other->id]]);
        $this->actingAs($owner);
        $question = $this->question('Câu hỏi cần xóa');
        $room = $this->room($owner, 'self', ['questions' => [$question->snapshot()]]);
        $quiz = Quiz::findOrFail($room->quiz_id);
        $quiz->questions()->attach($question, ['position' => 0]);

        $this->actingAs($other)->delete(route('eduquiz.staff.questions.delete', $question))->assertForbidden();
        $this->delete(route('eduquiz.staff.quizzes.delete', $quiz))->assertForbidden();
        $this->actingAs($owner)->get(route('eduquiz.staff.questions'))->assertOk()->assertSee('Xóa câu hỏi');
        $this->delete(route('eduquiz.staff.questions.delete', $question))->assertRedirect(route('eduquiz.staff.questions'));
        $this->get(route('eduquiz.staff.questions'))->assertOk()->assertDontSee($question->prompt);
        $this->get(route('eduquiz.staff.questions.edit', $question))->assertNotFound();
        $this->get(route('eduquiz.staff.quizzes.edit', $quiz))->assertOk()->assertDontSee($question->prompt);
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertDontSee('<option value="'.$quiz->id.'"', false);
        $this->post(route('eduquiz.staff.rooms.create'), ['quiz_id' => $quiz->id, 'mode' => 'live'])->assertSessionHasErrors('quiz_id');
        $this->post(route('eduquiz.staff.quizzes.save'), ['title' => 'Đề mới', 'questions' => [$question->id]])
            ->assertSessionHasErrors('questions');
        $this->assertSame($question->prompt, $room->fresh()->questions[0]['prompt']);
    }

    public function test_deleting_an_open_room_disables_its_pin_and_preserves_scored_answers_and_privacy_retention(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin, 'self', ['title' => 'Phòng cần xóa']);
        $this->join($room);
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();

        $this->actingAs($admin)->post('/quan-ly-eduquiz/phong/'.$room->id, ['_method' => 'DELETE'])
            ->assertRedirect(route('eduquiz.staff.rooms'));
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertDontSee($room->title);
        $this->get(route('eduquiz.staff.rooms.show', $room))->assertNotFound();
        $this->get(route('eduquiz.room', $room->pin))->assertNotFound();
        $this->post(route('eduquiz.join.store'), $this->joinData($room, []))->assertSessionHasErrors('pin');
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNotFound();
        $this->assertDatabaseHas('eduquiz_results', ['score' => 1, 'total' => 1]);
        $this->assertDatabaseHas('eduquiz_quizzes', ['id' => $room->quiz_id, 'deleted_at' => null]);

        $this->get(route('eduquiz.staff.results', ['session' => $room->id]))->assertOk()
            ->assertSee($room->title.' · '.$room->pin.' (đã xóa)')->assertSee('1/1');
        $this->get(route('eduquiz.staff.results.detail', Attempt::sole()))->assertOk()->assertSee('1/1 điểm');
        $this->travel(366)->days();
        app(Privacy::class)->anonymizeDue();
        $this->assertDatabaseHas('eduquiz_participants', ['session_id' => $room->id, 'email' => null]);
        $this->assertDatabaseHas('eduquiz_results', ['score' => 1, 'total' => 1]);
    }

    public function test_deleting_all_rooms_respects_staff_scope_and_covers_open_and_finished_rooms(): void
    {
        $admin = User::factory()->create();
        $instructor = User::factory()->create();
        DB::table('eduquiz_instructors')->insert(['user_id' => $instructor->id]);
        $other = $this->room($admin);
        $this->room($instructor);
        $this->room($instructor, 'live', ['status' => 'finished', 'finished_at' => now()]);

        $this->actingAs($instructor)->delete('/quan-ly-eduquiz/phong/'.$other->id)->assertForbidden();
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertSee('Xóa tất cả phòng thi');
        $this->post('/quan-ly-eduquiz/phong', ['_method' => 'DELETE'])->assertRedirect(route('eduquiz.staff.rooms'));
        $this->assertSame([$other->id], Room::pluck('id')->all());

        $this->actingAs($admin)->delete('/quan-ly-eduquiz/phong')->assertRedirect(route('eduquiz.staff.rooms'));
        $this->assertSame(0, Room::count());
    }

    public function test_deleting_all_library_items_ignores_filters_and_respects_staff_scope(): void
    {
        $admin = User::factory()->create();
        $instructor = User::factory()->create();
        DB::table('eduquiz_instructors')->insert(['user_id' => $instructor->id]);
        $this->actingAs($admin);
        $otherQuestion = $this->question('Câu hỏi quản trị viên');
        $otherQuiz = Quiz::create(['owner_id' => $admin->id, 'title' => 'Đề của quản trị viên']);
        $this->actingAs($instructor);
        $this->question('Câu hỏi tìm thấy');
        $this->question('Câu hỏi ngoài bộ lọc');
        $room = $this->room($instructor);
        Quiz::create(['owner_id' => $instructor->id, 'title' => 'Đề thứ hai']);

        $questions = route('eduquiz.staff.questions', ['q' => 'tìm thấy']);
        $this->get($questions)->assertOk()->assertSee('Xóa tất cả câu hỏi')->assertDontSee('Câu hỏi ngoài bộ lọc');
        $this->get(route('eduquiz.staff.quizzes'))->assertOk()->assertSee('Xóa tất cả bộ đề');
        $this->post(route('eduquiz.staff.quizzes.delete-all', ['course' => 999999]), ['_method' => 'DELETE'])
            ->assertRedirect(route('eduquiz.staff.quizzes'));
        $this->assertSame([$otherQuiz->id], Quiz::pluck('id')->all());
        $this->assertSame(3, Question::count());
        $this->from($questions)->post(route('eduquiz.staff.questions.delete-all', ['q' => 'tìm thấy']), ['_method' => 'DELETE'])
            ->assertRedirect(route('eduquiz.staff.questions'));
        $this->assertSame([$otherQuestion->id], Question::pluck('id')->all());
        $this->get(route('eduquiz.staff.rooms.show', $room))->assertOk()->assertSee($room->pin);

        $this->actingAs($admin)->delete(route('eduquiz.staff.questions.delete-all'))->assertRedirect();
        $this->delete(route('eduquiz.staff.quizzes.delete-all'))->assertRedirect();
        $this->assertSame(0, Question::count());
        $this->assertSame(0, Quiz::count());
    }

    public function test_contact_normalization_prevents_duplicate_participation_without_restoring_unverified_access(): void
    {
        $room = $this->room(User::factory()->create());
        $this->post(route('eduquiz.join.store'), $this->joinData($room, ['email' => '', 'phone' => '', 'job_title' => '']))
            ->assertSessionHasErrors(['email', 'phone', 'job_title']);
        $this->post(route('eduquiz.join.store'), $this->joinData($room, ['email' => 'one@example.test', 'phone' => '0917 297 338']))->assertRedirect();
        $this->assertDatabaseHas('eduquiz_participants', ['phone' => '+84917297338']);
        $this->post(route('eduquiz.join.store'), $this->joinData($room, ['email' => 'two@example.test', 'phone' => '+84 917 297 338']))
            ->assertSessionHasErrors('email')->assertCookieMissing('eduquiz_'.$room->pin);
        $this->getJson(route('eduquiz.state', $room->pin))->assertForbidden();
        $this->assertDatabaseCount('eduquiz_participants', 1);

        $agreement = app(Privacy::class)->defaultAgreement();
        $this->assertStringContainsString('Họ và tên, email, số điện thoại, chức vụ', $agreement);
        $this->assertStringNotContainsString('Thời hạn lưu giữ và bảo mật', $agreement);
        $this->assertStringNotContainsString('Quyền của học viên', $agreement);
    }

    public function test_self_paced_attempts_autosave_and_finalize_after_timeout_with_a_limited_retry(): void
    {
        $room = $this->room(User::factory()->create(), 'self', [
            'attempt_limit' => 2,
            'questions' => [[
                'prompt' => 'Chọn hai phương án',
                'seconds' => 30, 'image' => null, 'explanation' => 'Lời giải',
                'options' => [
                    ['text' => 'A', 'correct' => true],
                    ['text' => 'B', 'correct' => false],
                    ['text' => 'C', 'correct' => true],
                ],
            ]],
        ]);
        $first = $this->join($room);
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('questions.0.multiple', true)
            ->assertJsonPath('questions.0.correct', null)
            ->assertJsonPath('review', []);
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [2]])->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [2, 0]])->assertNoContent();
        $this->getJson(route('eduquiz.state', $room->pin))->assertJsonPath('questions.0.choices', [0, 2]);
        $this->travel(61)->seconds();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => []])->assertConflict();
        app(Play::class)->expireDue();
        $this->getJson(route('eduquiz.state', $room->pin))
            ->assertJsonPath('result.score', 1)
            ->assertJsonPath('result.elapsed_seconds', 60)
            ->assertJsonPath('retry', true)
            ->assertJsonPath('review.0.choices', [0, 2])
            ->assertJsonPath('review.0.correct', [0, 2])
            ->assertJsonPath('review.0.isCorrect', true)
            ->assertJsonPath('review.0.explanation', 'Lời giải');

        $response = $this->postJson(route('eduquiz.retry', $room->pin))->assertNoContent();
        $this->withCookie('eduquiz_'.$room->pin, $first);
        $this->getJson(route('eduquiz.state', $room->pin))->assertForbidden();
        $this->withCookie('eduquiz_'.$room->pin, $response->getCookie('eduquiz_'.$room->pin)->getValue());
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();
        $this->postJson(route('eduquiz.retry', $room->pin))->assertConflict();
        $this->assertDatabaseCount('eduquiz_results', 2);
    }

    public function test_verified_room_requires_an_unused_code_bound_to_the_invited_contact(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin, 'self', ['requires_invite' => true]);
        $this->actingAs($admin)->post(route('eduquiz.staff.rooms.invite', $room), ['contact' => 'HocVien@example.test'])->assertRedirect();
        $code = session('invite_code');
        $this->assertNotEmpty($code);
        Auth::forgetGuards();
        $this->post(route('eduquiz.join.store'), $this->joinData($room, ['invite' => $code]))->assertSessionHasErrors('invite');
        $this->join($room, ['email' => ' HOCVIEN@example.test ', 'invite' => $code]);
        $this->assertDatabaseHas('eduquiz_participants', ['email' => 'hocvien@example.test']);
        $this->assertNotNull(DB::table('eduquiz_invitations')->sole()->used_at);
        $this->assertNotSame($code, DB::table('eduquiz_invitations')->sole()->token_hash);
    }

    public function test_instructors_are_isolated_from_cms_other_instructors_and_settings(): void
    {
        $instructor = User::factory()->create();
        DB::table('eduquiz_instructors')->insert(['user_id' => $instructor->id]);
        $other = User::factory()->create();
        $private = $this->room($other, 'live', ['title' => 'Bộ đề của người khác']);
        $owned = $this->room($instructor);
        $this->actingAs($instructor);
        $this->get('/admin')->assertForbidden();
        $this->get('/giang-vien')->assertRedirect(route('eduquiz.staff.index'));
        $this->get(route('eduquiz.staff.settings'))->assertForbidden();
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertDontSee($private->title);
        $this->getJson(route('eduquiz.staff.rooms.state', $private))->assertForbidden();
        $this->postJson(route('eduquiz.staff.rooms.control', $private), ['action' => 'start', 'version' => 0])->assertForbidden();
        $this->get(route('eduquiz.staff.rooms.show', $owned))->assertOk();
        $this->actingAs($other)->get('/admin')->assertOk();
    }

    public function test_import_reports_and_privacy_apply_to_real_data(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $csv = "question,a,b,c,d,e,f,correct,seconds,explanation\nCâu hỏi,Một,Hai,,,,,B,30,Giải thích\n";
        $this->post(route('eduquiz.staff.questions.import'), [
            'file' => UploadedFile::fake()->createWithContent('cau-hoi.csv', $csv),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('eduquiz_questions', ['prompt' => 'Câu hỏi']);
        $template = $this->get(route('eduquiz.staff.questions.template'))->assertOk()->streamedContent();
        $this->post(route('eduquiz.staff.questions.import'), [
            'file' => UploadedFile::fake()->createWithContent('cau-hoi.xlsx', $template),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('eduquiz_questions', ['prompt' => 'Nhập câu hỏi']);

        $room = $this->room($admin, 'self');
        $this->join($room, ['name' => 'Nguyễn Thị Hương', 'email' => 'huong@example.test']);
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();
        $this->get(route('eduquiz.staff.results', ['q' => 'huong@example.test', 'session' => $room->id]))
            ->assertOk()->assertSee('Nguyễn Thị Hương');
        $this->get(route('eduquiz.staff.results.detail', Attempt::sole()))->assertOk();
        $xlsx = $this->get(route('eduquiz.staff.results.export', ['format' => 'xlsx', 'session' => $room->id]))->assertOk();
        $this->assertStringStartsWith("PK\x03\x04", $xlsx->streamedContent());
        $pdf = $this->get(route('eduquiz.staff.results.export', ['format' => 'pdf', 'session' => $room->id]))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->control($admin, $room, 'finish', 0)->assertNoContent();
        $this->actingAs($admin)->post(route('eduquiz.staff.settings.save'), ['retention_days' => 1])->assertRedirect();
        $this->assertDatabaseHas('eduquiz_settings', ['id' => 1, 'retention_days' => 1]);
        $this->travel(2)->days();
        app(Privacy::class)->anonymizeDue();
        $this->assertDatabaseHas('eduquiz_participants', ['session_id' => $room->id, 'name' => 'Học viên đã ẩn danh', 'email' => null]);
        $this->assertDatabaseHas('eduquiz_session_participants', ['token_hash' => null]);
        $this->assertDatabaseCount('eduquiz_results', 1);
    }

    public function test_participant_profile_privacy_agreement_company_logo_and_anonymization(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->post(route('eduquiz.staff.settings.save'), [
            'retention_days' => 180,
            'privacy_agreement' => 'Thỏa thuận riêng cho {company_name}, lưu giữ {retention_days} ngày.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $question = $this->question('Câu hỏi doanh nghiệp');
        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Đào tạo ESG nội bộ',
            'questions' => [$question->id],
        ])->assertRedirect();
        $quiz = Quiz::sole();

        $this->post(route('eduquiz.staff.rooms.create'), [
            'quiz_id' => $quiz->id,
            'mode' => 'self',
            'duration_minutes' => 15,
            'attempt_limit' => 1,
            'company_name' => 'Công ty Xanh ABC',
            'company_logo' => UploadedFile::fake()->image('abc-logo.png', 240, 80),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $room = Room::sole();
        $this->assertSame('Công ty Xanh ABC', $room->company_name);
        $this->assertNotNull($room->company_logo);
        Storage::disk('local')->assertExists($room->company_logo);

        $this->get(route('eduquiz.staff.rooms.show', $room))
            ->assertOk()
            ->assertSee('Công ty Xanh ABC')
            ->assertSee(route('eduquiz.staff.rooms.logo', $room));
        $this->get(route('eduquiz.staff.rooms.logo', $room))->assertOk();

        Auth::forgetGuards();
        $this->get(route('eduquiz.room', $room->pin))
            ->assertOk()
            ->assertSee('Công ty Xanh ABC')
            ->assertSee(route('eduquiz.logo', $room->pin))
            ->assertSee('Thỏa thuận riêng cho Công ty Xanh ABC, lưu giữ 180 ngày.');
        $this->get(route('eduquiz.logo', $room->pin))->assertOk();

        $this->join($room, [
            'name' => 'Trần Minh Quân',
            'email' => 'quan@abc.test',
            'job_title' => 'Trưởng phòng Môi trường',
            'company' => 'Công ty Xanh ABC',
        ]);

        $this->assertDatabaseHas('eduquiz_participants', [
            'session_id' => $room->id,
            'name' => 'Trần Minh Quân',
            'job_title' => 'Trưởng phòng Môi trường',
            'company' => 'Công ty Xanh ABC',
        ]);
        $this->assertNotNull($room->participants()->sole()->consent_accepted_at);

        $this->get(route('eduquiz.room', $room->pin))
            ->assertOk()
            ->assertSee('Công ty Xanh ABC')
            ->assertSee(route('eduquiz.logo', $room->pin));

        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();

        $this->actingAs($admin)
            ->get(route('eduquiz.staff.results', ['q' => 'Môi trường', 'session' => $room->id]))
            ->assertOk()
            ->assertSee('Trần Minh Quân')
            ->assertSee('Trưởng phòng Môi trường')
            ->assertSee('Công ty Xanh ABC');

        $this->get(route('eduquiz.staff.results.detail', Attempt::sole()))
            ->assertOk()
            ->assertSee('Trưởng phòng Môi trường')
            ->assertSee('Công ty Xanh ABC')
            ->assertSee('Đã đồng ý');

        $this->control($admin, $room, 'finish', 0)->assertNoContent();
        app(Privacy::class)->anonymize($room);
        $this->assertDatabaseHas('eduquiz_participants', [
            'session_id' => $room->id,
            'name' => 'Học viên đã ẩn danh',
            'email' => null,
            'phone' => null,
            'job_title' => null,
            'company' => null,
        ]);
    }

    public function test_per_question_accuracy_highest_score_and_score_distribution_in_reports_room_state_and_exports(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin, 'self', [
            'questions' => [
                [
                    'prompt' => 'Câu hỏi 1 về Scope 2',
                    'seconds' => 30,
                    'explanation' => 'Giải thích 1',
                    'image' => null,
                    'options' => [
                        ['text' => 'Scope 1', 'correct' => false],
                        ['text' => 'Scope 2', 'correct' => true],
                    ],
                ],
                [
                    'prompt' => 'Câu hỏi 2 về Scope 3',
                    'seconds' => 30,
                    'explanation' => 'Giải thích 2',
                    'image' => null,
                    'options' => [
                        ['text' => 'Scope 3', 'correct' => true],
                        ['text' => 'Scope 1', 'correct' => false],
                    ],
                ],
            ],
        ]);

        // Learner A: cannot skip Q1 to answer Q2 directly; must answer Q1 first
        $this->join($room, ['name' => 'Học viên A', 'email' => 'a@example.test', 'job_title' => 'Chuyên viên', 'company' => 'Công ty A']);
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 1, 'choices' => [0]])->assertConflict();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 1, 'choices' => [0]])->assertNoContent();
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();

        // Learner B: 1/2 (50%) - Q1 right, Q2 wrong
        $this->withCookie('eduquiz_'.$room->pin, '');
        $this->join($room, ['name' => 'Học viên B', 'email' => 'b@example.test', 'job_title' => 'Kỹ sư', 'company' => 'Công ty B']);
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 1, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();

        // Learner C: 0/2 (0%) - Q1 wrong, Q2 wrong
        $this->withCookie('eduquiz_'.$room->pin, '');
        $this->join($room, ['name' => 'Học viên C', 'email' => 'c@example.test', 'job_title' => 'Quản lý', 'company' => 'Công ty C']);
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [0]])->assertNoContent();
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 1, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();

        // Check RoomController::state analytics
        $this->actingAs($admin)->getJson(route('eduquiz.staff.rooms.state', $room))
            ->assertOk()
            ->assertJsonPath('analytics.summary.completed', 3)
            ->assertJsonPath('analytics.summary.highest_score', 2)
            ->assertJsonPath('analytics.summary.highest_total', 2)
            ->assertJsonPath('analytics.summary.highest_percent', 100)
            ->assertJsonPath('analytics.summary.average', 50)
            ->assertJsonPath('analytics.summary.median', 50)
            ->assertJsonPath('analytics.questions.questions.0.answered', 3)
            ->assertJsonPath('analytics.questions.questions.0.correct', 2)
            ->assertJsonPath('analytics.questions.questions.0.correct_rate', 66.7)
            ->assertJsonPath('analytics.questions.questions.1.answered', 3)
            ->assertJsonPath('analytics.questions.questions.1.correct', 1)
            ->assertJsonPath('analytics.questions.questions.1.correct_rate', 33.3);

        // Check ReportController::index renders highest score, score distribution, and per-question accuracy
        $this->get(route('eduquiz.staff.results', ['session' => $room->id]))
            ->assertOk()
            ->assertSee('Điểm cao nhất')
            ->assertSee('Phổ điểm')
            ->assertSee('Tỉ lệ đúng từng câu')
            ->assertSee('2/2')
            ->assertSee('100,0%')
            ->assertSee('66,7%')
            ->assertSee('33,3%')
            ->assertSee('Học viên A');

        // Check Excel export has both sheets and analytics data
        $xlsxContent = $this->get(route('eduquiz.staff.results.export', ['format' => 'xlsx', 'session' => $room->id]))
            ->assertOk()
            ->streamedContent();
        $tmp = tempnam(sys_get_temp_dir(), 'eduquiz_xlsx_');
        file_put_contents($tmp, $xlsxContent);
        try {
            $spreadsheet = IOFactory::load($tmp);
            $this->assertSame(['Kết quả', 'Thống kê & Phổ điểm'], $spreadsheet->getSheetNames());
            $this->assertSame('Chức vụ', $spreadsheet->getSheet(0)->getCell('D1')->getValue());
            $this->assertSame('Công ty / Đơn vị', $spreadsheet->getSheet(0)->getCell('E1')->getValue());
            $statsText = json_encode($spreadsheet->getSheet(1)->toArray(), JSON_UNESCAPED_UNICODE);
            $this->assertStringContainsString('PHỔ ĐIỂM', $statsText);
            $this->assertStringContainsString('TỈ LỆ ĐÚNG TỪNG CÂU', $statsText);
            $this->assertStringContainsString('66,7%', $statsText);
            $this->assertStringContainsString('33,3%', $statsText);
        } finally {
            @unlink($tmp);
        }

        // Check PDF export
        $pdf = $this->get(route('eduquiz.staff.results.export', ['format' => 'pdf', 'session' => $room->id]))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_bulk_deleting_questions_quizzes_and_rooms_respects_staff_scope(): void
    {
        $admin = User::factory()->create();
        $instructor = User::factory()->create();
        DB::table('eduquiz_instructors')->insert(['user_id' => $instructor->id]);

        $this->actingAs($admin);
        $adminQ = $this->question('Câu hỏi của admin');
        $adminQuiz = Quiz::create(['owner_id' => $admin->id, 'title' => 'Bộ đề admin']);
        $adminRoom = $this->room($admin, 'self', ['title' => 'Phòng admin']);

        $this->actingAs($instructor);
        $q1 = $this->question('Câu 1 giảng viên');
        $q2 = $this->question('Câu 2 giảng viên');
        $q3 = $this->question('Câu 3 giảng viên');
        $quiz1 = Quiz::create(['owner_id' => $instructor->id, 'title' => 'Đề 1']);
        $quiz2 = Quiz::create(['owner_id' => $instructor->id, 'title' => 'Đề 2']);
        $room1 = $this->room($instructor, 'self', ['title' => 'Phòng 1']);
        $room2 = $this->room($instructor, 'live', ['title' => 'Phòng 2']);

        $this->get(route('eduquiz.staff.questions'))->assertOk()->assertSee('Xóa đã chọn')->assertSee('Xóa tất cả câu hỏi');
        $this->get(route('eduquiz.staff.quizzes'))->assertOk()->assertSee('Xóa đã chọn')->assertSee('Xóa tất cả bộ đề');
        $this->get(route('eduquiz.staff.rooms'))->assertOk()->assertSee('Xóa đã chọn')->assertSee('Xóa tất cả phòng thi');

        // Instructor attempts to bulk-delete own items + admin's items -> only own items are deleted
        $this->delete(route('eduquiz.staff.questions.bulk-delete'), ['ids' => [$q1->id, $q2->id, $adminQ->id]])
            ->assertRedirect(route('eduquiz.staff.questions'))
            ->assertSessionHas('notice', 'Đã xóa 2 câu hỏi đã chọn.');
        $this->assertSame([$adminQ->id, $q3->id], Question::orderBy('id')->pluck('id')->all());

        $this->delete(route('eduquiz.staff.quizzes.bulk-delete'), ['ids' => [$quiz1->id, $adminQuiz->id]])
            ->assertRedirect(route('eduquiz.staff.quizzes'))
            ->assertSessionHas('notice', 'Đã xóa 1 bộ đề đã chọn.');
        $this->assertDatabaseHas('eduquiz_quizzes', ['id' => $adminQuiz->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('eduquiz_quizzes', ['id' => $quiz2->id, 'deleted_at' => null]);
        $this->assertSoftDeleted('eduquiz_quizzes', ['id' => $quiz1->id]);

        $this->delete(route('eduquiz.staff.rooms.bulk-delete'), ['ids' => [$room1->id, $adminRoom->id]])
            ->assertRedirect(route('eduquiz.staff.rooms'))
            ->assertSessionHas('notice', 'Đã xóa 1 phòng thi đã chọn.');
        $this->assertSame([$adminRoom->id, $room2->id], Room::orderBy('id')->pluck('id')->all());
        $this->assertSoftDeleted('eduquiz_sessions', ['id' => $room1->id]);
    }

    public function test_staff_can_create_and_search_courses_and_type_course_name_in_quiz(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->post(route('eduquiz.staff.courses.store'), [
            'title' => 'Kiểm kê GHG ISO 14064',
            'description' => 'Khóa nội bộ doanh nghiệp',
        ])->assertRedirect(route('eduquiz.staff.courses'))->assertSessionHasNoErrors();

        $this->post(route('eduquiz.staff.courses.store'), [
            'title' => 'Báo cáo phát triển bền vững ESG',
        ])->assertRedirect(route('eduquiz.staff.courses'))->assertSessionHasNoErrors();

        $this->get(route('eduquiz.staff.courses', ['q' => 'ISO 14064']))
            ->assertOk()
            ->assertSee('<strong>Kiểm kê GHG ISO 14064</strong>', false)
            ->assertDontSee('<strong>Báo cáo phát triển bền vững ESG</strong>', false);

        $question = $this->question('Câu hỏi khóa mới');
        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Đề kiểm tra CBAM',
            'course_name' => 'Đào tạo cơ chế CBAM',
            'questions' => [$question->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $quiz = Quiz::where('title', 'Đề kiểm tra CBAM')->sole();
        $this->assertNotNull($quiz->course_id);
        $this->assertSame('Đào tạo cơ chế CBAM', $quiz->course->title);
        $this->assertFalse($quiz->course->is_active);

        // Saving another quiz with the same course_name reuses the existing course
        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Đề kiểm tra CBAM lần 2',
            'course_name' => 'đào tạo cơ chế cbam',
            'questions' => [$question->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $quiz2 = Quiz::where('title', 'Đề kiểm tra CBAM lần 2')->sole();
        $this->assertSame($quiz->course_id, $quiz2->course_id);
    }

    public function test_questions_can_link_directly_to_quizzes_on_save_import_and_bulk_attach(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $existingQuiz = Quiz::create(['owner_id' => $admin->id, 'title' => 'Đề ESG có sẵn']);

        // 1. Save question and link directly to existing quiz + create a new quiz
        $this->post(route('eduquiz.staff.questions.save'), [
            ...$this->questionData('Câu hỏi gắn trực tiếp'),
            'sync_quizzes' => '1',
            'quiz_ids' => [$existingQuiz->id],
            'new_quiz_title' => 'Đề tạo nhanh từ câu hỏi',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $question = Question::where('prompt', 'Câu hỏi gắn trực tiếp')->sole();
        $newQuiz = Quiz::where('title', 'Đề tạo nhanh từ câu hỏi')->sole();
        $this->assertSame([$question->id], $existingQuiz->questions()->pluck('eduquiz_questions.id')->all());
        $this->assertSame([$question->id], $newQuiz->questions()->pluck('eduquiz_questions.id')->all());

        $this->get(route('eduquiz.staff.questions.edit', $question))
            ->assertOk()
            ->assertSee('Phương án A')
            ->assertSee('Đề ESG có sẵn');

        // 2. Filter questions by quiz and verify linked pills are displayed
        $this->get(route('eduquiz.staff.questions', ['quiz' => $existingQuiz->id]))
            ->assertOk()
            ->assertSee('Câu hỏi gắn trực tiếp')
            ->assertSee('Đề ESG có sẵn')
            ->assertSee('Đề tạo nhanh từ câu hỏi');

        // 3. Import CSV directly into a new quiz
        $csv = "question,a,b,c,d,e,f,correct,seconds,explanation\nCâu import 1,Đáp A,Đáp B,,,,,A,30,\nCâu import 2,Đáp A,Đáp B,,,,,B,30,\n";
        $this->post(route('eduquiz.staff.questions.import'), [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
            'new_quiz_title' => 'Đề từ file Excel',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $importedQuiz = Quiz::where('title', 'Đề từ file Excel')->sole();
        $this->assertSame(2, $importedQuiz->questions()->count());

        // 4. Bulk-attach selected questions to existing quiz
        $importedIds = $importedQuiz->questions()->pluck('eduquiz_questions.id')->all();
        $this->post(route('eduquiz.staff.questions.bulk-attach'), [
            'ids' => $importedIds,
            'quiz_id' => $existingQuiz->id,
        ])->assertRedirect(route('eduquiz.staff.questions'))
            ->assertSessionHas('notice', 'Đã gắn 2 câu hỏi vào bộ đề "Đề ESG có sẵn".');

        $this->assertSame(3, $existingQuiz->questions()->count());
    }

    public function test_staff_can_create_edit_duplicate_filter_rooms_and_manage_invitations(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $instructor = User::factory()->create();
        DB::table('eduquiz_instructors')->insert(['user_id' => $instructor->id]);
        $this->actingAs($admin);

        $q1 = $this->question('Câu hỏi ban đầu');
        $q2 = $this->question('Câu hỏi bộ đề mới');

        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Bộ đề gốc',
            'questions' => [$q1->id],
        ])->assertRedirect();
        $quiz1 = Quiz::where('title', 'Bộ đề gốc')->sole();

        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Bộ đề thay thế',
            'questions' => [$q2->id],
        ])->assertRedirect();
        $quiz2 = Quiz::where('title', 'Bộ đề thay thế')->sole();

        // Create room with custom title & custom course name
        $this->post(route('eduquiz.staff.rooms.create'), [
            'quiz_id' => $quiz1->id,
            'title' => 'Phòng thi tùy chỉnh đợt 1',
            'course_name' => 'Khóa đào tạo ESG nội bộ',
            'mode' => 'live',
            'company_name' => 'Công ty Alpha',
            'company_logo' => UploadedFile::fake()->image('alpha.png', 200, 80),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $room = Room::sole();
        $originalPin = $room->pin;
        $originalLogo = $room->company_logo;
        $this->assertSame('Phòng thi tùy chỉnh đợt 1', $room->title);
        $this->assertSame('Khóa đào tạo ESG nội bộ', $room->course_title);
        $this->assertSame('Công ty Alpha', $room->company_name);
        Storage::disk('local')->assertExists($originalLogo);

        // Search & filter rooms
        $this->get(route('eduquiz.staff.rooms', ['q' => 'Alpha', 'mode' => 'live', 'status' => 'open']))
            ->assertOk()
            ->assertSee('Phòng thi tùy chỉnh đợt 1');
        $this->get(route('eduquiz.staff.rooms', ['mode' => 'self']))
            ->assertOk()
            ->assertDontSee('Phòng thi tùy chỉnh đợt 1');

        // Ownership isolation: instructor cannot edit, update, duplicate, or revoke invites on admin's room
        $this->actingAs($instructor)->get(route('eduquiz.staff.rooms.edit', $room))->assertForbidden();
        $this->post(route('eduquiz.staff.rooms.update', $room), ['title' => 'Hack'])->assertForbidden();
        $this->post(route('eduquiz.staff.rooms.copy', $room))->assertForbidden();

        // Update question in bank, then edit room in lobby with 0 participants:
        // switch to self mode, switch quiz, refresh questions, replace logo, enable invite, regenerate PIN
        $this->actingAs($admin);
        $this->get(route('eduquiz.staff.rooms.edit', $room))->assertOk()->assertSee('Điều chỉnh thông tin phòng thi');
        $this->post(route('eduquiz.staff.rooms.update', $room), [
            'title' => 'Phòng thi đã điều chỉnh',
            'course_name' => 'Khóa đào tạo CBAM mới',
            'company_name' => 'Công ty Beta',
            'company_logo' => UploadedFile::fake()->image('beta.png', 200, 80),
            'quiz_id' => $quiz2->id,
            'mode' => 'self',
            'duration_minutes' => 25,
            'attempt_limit' => 3,
            'requires_invite_present' => '1',
            'requires_invite' => '1',
            'regenerate_pin' => '1',
        ])->assertRedirect(route('eduquiz.staff.rooms.show', $room))->assertSessionHasNoErrors();

        $room->refresh();
        $this->assertSame('Phòng thi đã điều chỉnh', $room->title);
        $this->assertSame('Khóa đào tạo CBAM mới', $room->course_title);
        $this->assertSame('Công ty Beta', $room->company_name);
        $this->assertSame('self', $room->mode);
        $this->assertSame(1500, $room->duration_seconds);
        $this->assertSame(3, $room->attempt_limit);
        $this->assertTrue($room->requires_invite);
        $this->assertSame($quiz2->id, $room->quiz_id);
        $this->assertSame(['Câu hỏi bộ đề mới'], array_column($room->questions, 'prompt'));
        $this->assertNotSame($originalPin, $room->pin);
        $this->assertNotSame($originalLogo, $room->company_logo);
        Storage::disk('local')->assertMissing($originalLogo);
        Storage::disk('local')->assertExists($room->company_logo);

        // Duplicate room copies logo separately and creates fresh PIN
        $this->post(route('eduquiz.staff.rooms.copy', $room))->assertRedirect();
        $copy = Room::where('id', '!=', $room->id)->sole();
        $this->assertSame('Bản sao · Phòng thi đã điều chỉnh', $copy->title);
        $this->assertNotSame($room->pin, $copy->pin);
        $this->assertNotSame($room->company_logo, $copy->company_logo);
        Storage::disk('local')->assertExists($copy->company_logo);

        // Manage invitations: create 2 invites, revoke unused one, use the other, ensure used cannot be revoked
        $this->post(route('eduquiz.staff.rooms.invite', $room), ['contact' => 'revoke@example.test'])->assertRedirect();
        $revokeId = DB::table('eduquiz_invitations')->where('contact', 'revoke@example.test')->value('id');
        $this->get(route('eduquiz.staff.rooms.show', $room))->assertOk()->assertSee('revoke@example.test');
        $this->delete(route('eduquiz.staff.rooms.invite.delete', [$room, $revokeId]))
            ->assertRedirect()
            ->assertSessionHas('notice', 'Đã thu hồi mã mời.');
        $this->assertDatabaseMissing('eduquiz_invitations', ['id' => $revokeId]);

        $this->post(route('eduquiz.staff.rooms.invite', $room), ['contact' => 'used@example.test'])->assertRedirect();
        $usedCode = session('invite_code');
        $usedId = DB::table('eduquiz_invitations')->where('contact', 'used@example.test')->value('id');

        Auth::forgetGuards();
        $this->join($room, ['name' => 'Học viên Mời', 'email' => 'used@example.test', 'invite' => $usedCode]);

        $this->actingAs($admin)->delete(route('eduquiz.staff.rooms.invite.delete', [$room, $usedId]))
            ->assertSessionHasErrors('invite');
        $this->assertDatabaseHas('eduquiz_invitations', ['id' => $usedId]);

        // Verify live participants roster in host state
        $this->getJson(route('eduquiz.staff.rooms.state', $room))
            ->assertOk()
            ->assertJsonPath('participants.0.name', 'Học viên Mời')
            ->assertJsonPath('participants.0.finished', false);

        // After participant joined, structural fields (mode, pin, quiz) stay locked while display & logo removal work
        $pinBefore = $room->pin;
        $this->post(route('eduquiz.staff.rooms.update', $room), [
            'title' => 'Tên sau khi có học viên',
            'course_name' => '',
            'company_name' => 'Công ty Gamma',
            'remove_company_logo' => '1',
            'mode' => 'live',
            'quiz_id' => $quiz1->id,
            'duration_minutes' => 30,
            'attempt_limit' => 2,
            'requires_invite_present' => '1',
            'regenerate_pin' => '1',
        ])->assertRedirect(route('eduquiz.staff.rooms.show', $room))->assertSessionHasNoErrors();

        $room->refresh();
        $this->assertSame('Tên sau khi có học viên', $room->title);
        $this->assertNull($room->course_id);
        $this->assertNull($room->course_title);
        $this->assertSame('Công ty Gamma', $room->company_name);
        $this->assertNull($room->company_logo);
        $this->assertFalse($room->requires_invite);
        $this->assertSame('self', $room->mode);
        $this->assertSame($pinBefore, $room->pin);
        $this->assertSame($quiz2->id, $room->quiz_id);
        $this->assertSame(1800, $room->duration_seconds);
        $this->assertSame(2, $room->attempt_limit);
    }

    public function test_staff_can_duplicate_and_search_quizzes_manage_internal_courses_and_instructors(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Create internal course, update it, then delete it
        $this->post(route('eduquiz.staff.courses.store'), [
            'title' => 'Khóa nội bộ A',
            'description' => 'Mô tả ban đầu',
        ])->assertRedirect(route('eduquiz.staff.courses'));

        $internalCourse = Course::where('title', 'Khóa nội bộ A')->sole();
        $this->post(route('eduquiz.staff.courses.update', $internalCourse), [
            'title' => 'Khóa nội bộ A (đã sửa)',
            'description' => 'Mô tả mới',
        ])->assertRedirect(route('eduquiz.staff.courses'))->assertSessionHasNoErrors();
        $this->assertSame('Khóa nội bộ A (đã sửa)', $internalCourse->fresh()->title);

        // Active public website course cannot be edited or deleted from EduQuiz
        $publicCourse = Course::create([
            'title' => 'Khóa công khai Website',
            'slug' => 'khoa-cong-khai-website',
            'price' => 'Liên hệ',
            'is_active' => true,
            'is_indexable' => true,
        ]);
        $this->post(route('eduquiz.staff.courses.update', $publicCourse), ['title' => 'Đổi tên'])->assertForbidden();
        $this->delete(route('eduquiz.staff.courses.delete', $publicCourse))->assertForbidden();

        // Duplicate & search quizzes
        $q1 = $this->question('Câu 1 nhân bản');
        $q2 = $this->question('Câu 2 nhân bản');
        $this->post(route('eduquiz.staff.quizzes.save'), [
            'title' => 'Bộ đề gốc ESG',
            'course_id' => $internalCourse->id,
            'questions' => [$q2->id, $q1->id],
        ])->assertRedirect();
        $quiz = Quiz::where('title', 'Bộ đề gốc ESG')->sole();

        $this->post(route('eduquiz.staff.quizzes.copy', $quiz))->assertRedirect();
        $copy = Quiz::where('title', 'Bản sao · Bộ đề gốc ESG')->sole();
        $this->assertSame([$q2->id, $q1->id], $copy->questions()->pluck('eduquiz_questions.id')->all());
        $this->assertSame($internalCourse->id, $copy->course_id);

        $this->get(route('eduquiz.staff.quizzes', ['q' => 'Bản sao']))
            ->assertOk()
            ->assertSee('Bản sao · Bộ đề gốc ESG');

        // Delete internal course succeeds and keeps quizzes intact
        $this->delete(route('eduquiz.staff.courses.delete', $internalCourse))->assertRedirect(route('eduquiz.staff.courses'));
        $this->assertDatabaseMissing('courses', ['id' => $internalCourse->id]);
        $this->assertNull($quiz->fresh()->course_id);

        // Admin can create and delete an instructor account from settings
        $this->post(route('eduquiz.staff.instructors.store'), [
            'name' => 'Giảng viên Mới',
            'email' => 'GV.Moi@greeco.test',
            'password' => 'MatKhauAnToan123!',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $instructor = User::where('email', 'gv.moi@greeco.test')->sole();
        $this->assertTrue(Access::instructor($instructor));

        // Instructor cannot create/delete instructors
        $this->actingAs($instructor)->post(route('eduquiz.staff.instructors.store'), [
            'name' => 'Hack',
            'email' => 'hack@greeco.test',
            'password' => 'MatKhauAnToan123!',
        ])->assertForbidden();

        // Admin deletes instructor with no owned data
        $this->actingAs($admin)->delete(route('eduquiz.staff.instructors.delete', $instructor))
            ->assertRedirect()
            ->assertSessionHas('notice', 'Đã xóa tài khoản giảng viên.');
        $this->assertDatabaseMissing('users', ['id' => $instructor->id]);
    }

    public function test_deleting_results_single_bulk_and_filtered_all_respects_scope_and_cleans_orphan_participants(): void
    {
        $admin = User::factory()->create();
        $instructor = User::factory()->create();
        DB::table('eduquiz_instructors')->insert(['user_id' => $instructor->id]);

        $adminRoom = $this->room($admin, 'self', ['title' => 'Phòng Admin', 'attempt_limit' => 2]);
        $instRoom1 = $this->room($instructor, 'self', ['title' => 'Phòng GV 1']);
        $instRoom2 = $this->room($instructor, 'self', ['title' => 'Phòng GV 2']);

        // Admin room learner completes 2 attempts
        $this->join($adminRoom, ['name' => 'Học viên 2 lượt', 'email' => 'two@example.test']);
        $this->postJson(route('eduquiz.answer', $adminRoom->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.submit', $adminRoom->pin))->assertNoContent();
        $retryCookie = $this->postJson(route('eduquiz.retry', $adminRoom->pin))->assertNoContent()->getCookie('eduquiz_'.$adminRoom->pin);
        $this->withCredentials()->withCookie('eduquiz_'.$adminRoom->pin, $retryCookie->getValue());
        $this->postJson(route('eduquiz.submit', $adminRoom->pin))->assertNoContent();

        $adminAttempts = Attempt::whereHas('participant', fn ($q) => $q->where('session_id', $adminRoom->id))
            ->orderBy('attempt')
            ->get();
        $this->assertCount(2, $adminAttempts);

        // Instructor room 1 has 2 learners, room 2 has 1 learner
        $this->join($instRoom1, ['name' => 'HV GV1 A', 'email' => 'gv1a@example.test']);
        $this->postJson(route('eduquiz.submit', $instRoom1->pin))->assertNoContent();
        $this->withCookie('eduquiz_'.$instRoom1->pin, '');
        $this->join($instRoom1, ['name' => 'HV GV1 B', 'email' => 'gv1b@example.test']);
        $this->postJson(route('eduquiz.submit', $instRoom1->pin))->assertNoContent();
        $this->join($instRoom2, ['name' => 'HV GV2', 'email' => 'gv2@example.test']);
        $this->postJson(route('eduquiz.submit', $instRoom2->pin))->assertNoContent();

        $inst1Attempts = Attempt::whereHas('participant', fn ($q) => $q->where('session_id', $instRoom1->id))->pluck('id')->all();
        $inst2Attempt = Attempt::whereHas('participant', fn ($q) => $q->where('session_id', $instRoom2->id))->sole();

        // Instructor cannot delete admin's attempt (403 on single, ignored on bulk)
        $this->actingAs($instructor);
        $this->delete(route('eduquiz.staff.results.delete', $adminAttempts[1]))->assertForbidden();
        $this->delete(route('eduquiz.staff.results.bulk-delete'), [
            'ids' => [$adminAttempts[0]->id, $inst1Attempts[0]],
        ])->assertRedirect();
        $this->assertDatabaseHas('eduquiz_session_participants', ['id' => $adminAttempts[0]->id]);
        $this->assertDatabaseMissing('eduquiz_session_participants', ['id' => $inst1Attempts[0]]);
        $this->assertDatabaseMissing('eduquiz_participants', ['email' => 'gv1a@example.test']);

        // Filtered delete-all on instRoom1 leaves instRoom2 and adminRoom untouched
        $this->delete(route('eduquiz.staff.results.delete-all', ['session' => $instRoom1->id]))->assertRedirect();
        $this->assertDatabaseMissing('eduquiz_participants', ['session_id' => $instRoom1->id]);
        $this->assertDatabaseHas('eduquiz_session_participants', ['id' => $inst2Attempt->id]);

        // Unfiltered delete-all by instructor deletes remaining instructor results but NOT admin's
        $this->delete(route('eduquiz.staff.results.delete-all'))->assertRedirect();
        $this->assertDatabaseMissing('eduquiz_session_participants', ['id' => $inst2Attempt->id]);
        $this->assertDatabaseHas('eduquiz_session_participants', ['id' => $adminAttempts[0]->id]);

        // Admin deletes attempt 2 -> participant still exists because attempt 1 remains
        $this->actingAs($admin);
        $this->get(route('eduquiz.staff.results'))->assertOk()->assertSee('Xóa đã chọn')->assertSee('Xóa tất cả kết quả');
        $this->delete(route('eduquiz.staff.results.delete', $adminAttempts[1]), ['redirect_to' => 'session'])
            ->assertRedirect(route('eduquiz.staff.results', ['session' => $adminRoom->id]));
        $this->assertDatabaseHas('eduquiz_participants', ['email' => 'two@example.test']);

        // Deleting last remaining attempt removes orphan participant so learner email can re-register
        $this->delete(route('eduquiz.staff.results.delete', $adminAttempts[0]))->assertRedirect();
        $this->assertDatabaseMissing('eduquiz_participants', ['email' => 'two@example.test']);
        $this->assertDatabaseCount('eduquiz_results', 0);
        $this->assertDatabaseCount('eduquiz_answers', 0);
    }

    public function test_learner_can_submit_post_quiz_feedback_and_admin_can_view_and_export_it(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin, 'self');
        $this->join($room, ['name' => 'Nguyễn Lan Anh', 'email' => 'lananh@example.test']);

        $this->get(route('eduquiz.room', $room->pin))
            ->assertOk()
            ->assertSee('data-feedback-modal', false)
            ->assertSee('qr-zalo.jpg', false)
            ->assertSee('qr-facebook.jpg', false);

        // Cannot submit feedback before finishing the quiz
        $this->postJson(route('eduquiz.feedback', $room->pin), [
            'rating' => 5,
            'comment' => 'Chưa nộp bài',
        ])->assertConflict();

        // Finish quiz
        $this->postJson(route('eduquiz.answer', $room->pin), ['position' => 0, 'choices' => [1]])->assertNoContent();
        $this->postJson(route('eduquiz.submit', $room->pin))->assertNoContent();
        $this->getJson(route('eduquiz.state', $room->pin))
            ->assertOk()
            ->assertJsonPath('phase', 'finished')
            ->assertJsonPath('feedback', null);

        // Invalid rating rejected
        $this->postJson(route('eduquiz.feedback', $room->pin), ['rating' => 6])->assertUnprocessable();
        $this->postJson(route('eduquiz.feedback', $room->pin), ['rating' => 0])->assertUnprocessable();

        // Submit valid feedback
        $this->postJson(route('eduquiz.feedback', $room->pin), [
            'rating' => 5,
            'comment' => 'Bài giảng rất dễ hiểu và thực tế.',
        ])
            ->assertOk()
            ->assertJsonPath('feedback.rating', 5)
            ->assertJsonPath('feedback.comment', 'Bài giảng rất dễ hiểu và thực tế.');

        $this->getJson(route('eduquiz.state', $room->pin))
            ->assertOk()
            ->assertJsonPath('feedback.rating', 5)
            ->assertJsonPath('feedback.comment', 'Bài giảng rất dễ hiểu và thực tế.');

        $attempt = Attempt::sole();

        // Admin sees compact star badge in results table, full analytics in dedicated feedbacks tab, and details in attempt view
        $this->actingAs($admin)
            ->get(route('eduquiz.staff.results'))
            ->assertOk()
            ->assertSee('Đánh giá bài giảng')
            ->assertSee('★ 5/5');

        $this->actingAs($admin)
            ->get(route('eduquiz.staff.feedbacks', ['session' => $room->id]))
            ->assertOk()
            ->assertSee('Điểm hài lòng trung bình')
            ->assertSee('Phân bố mức đánh giá (1 – 5 sao)')
            ->assertSee('Nguyễn Lan Anh')
            ->assertSee('Bài giảng rất dễ hiểu và thực tế.');

        $this->actingAs($admin)
            ->get(route('eduquiz.staff.feedbacks', ['session' => $room->id, 'rating' => 'low']))
            ->assertOk()
            ->assertDontSee('Bài giảng rất dễ hiểu và thực tế.');

        $this->actingAs($admin)
            ->get(route('eduquiz.staff.feedbacks', ['session' => $room->id, 'rating' => '5', 'with_comment' => 1]))
            ->assertOk()
            ->assertSee('Bài giảng rất dễ hiểu và thực tế.');

        $this->actingAs($admin)
            ->get(route('eduquiz.staff.rooms.show', $room))
            ->assertOk()
            ->assertSee('Xem đánh giá bài giảng');

        $this->actingAs($admin)
            ->get(route('eduquiz.staff.results.detail', $attempt))
            ->assertOk()
            ->assertSee('Đánh giá bài giảng của học viên')
            ->assertSee('★ 5/5 sao')
            ->assertSee('Bài giảng rất dễ hiểu và thực tế.');

        // Excel export includes feedback columns
        $xlsxResponse = $this->actingAs($admin)
            ->get(route('eduquiz.staff.results.export', ['format' => 'xlsx']))
            ->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'eduquiz_fb_');
        file_put_contents($tmp, $xlsxResponse->streamedContent());
        try {
            $spreadsheet = IOFactory::load($tmp);
            $rows = $spreadsheet->getSheet(0)->toArray();
            $this->assertSame('Đánh giá (sao)', $rows[0][14]);
            $this->assertSame('Góp ý bài giảng', $rows[0][15]);
            $this->assertSame('5/5', $rows[1][14]);
            $this->assertSame('Bài giảng rất dễ hiểu và thực tế.', $rows[1][15]);
        } finally {
            @unlink($tmp);
        }
    }

    public function test_quiz_join_and_participant_pages_include_mobile_viewport_and_autosave_hooks(): void
    {
        $admin = User::factory()->create();
        $room = $this->room($admin, 'self');

        $this->get(route('eduquiz.room', $room->pin))
            ->assertOk()
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('inputmode="numeric"', false);

        $this->join($room);

        $this->get(route('eduquiz.room', $room->pin))
            ->assertOk()
            ->assertSee('viewport-fit=cover', false)
            ->assertSee('data-save-status', false)
            ->assertSee('data-stage-progress', false)
            ->assertSee('class="stage-dock"', false);
    }

    private function question(string $prompt): Question
    {
        $this->post(route('eduquiz.staff.questions.save'), $this->questionData($prompt))->assertRedirect()->assertSessionHasNoErrors();

        return Question::where('prompt', $prompt)->sole();
    }

    private function questionData(string $prompt): array
    {
        return ['prompt' => $prompt, 'seconds' => 30, 'options' => [['text' => 'Scope 1'], ['text' => 'Scope 2', 'correct' => '1']]];
    }

    private function room(User $owner, string $mode = 'live', array $attributes = []): Room
    {
        $quiz = Quiz::create(['owner_id' => $owner->id, 'title' => 'Ôn tập GHG Protocol']);

        return Room::create([
            'owner_id' => $owner->id, 'quiz_id' => $quiz->id,
            'title' => $quiz->title, 'pin' => (string) (12345678 + Room::count()),
            'mode' => $mode, 'attempt_limit' => 1, 'duration_seconds' => 60,
            'requires_invite' => false, 'questions' => [[
                'prompt' => 'Điện mua được hạch toán vào phạm vi nào?',
                'seconds' => 30, 'explanation' => 'Điện mua thuộc Scope 2.', 'image' => null,
                'options' => [['text' => 'Scope 1', 'correct' => false], ['text' => 'Scope 2', 'correct' => true]],
            ]],
            ...$attributes,
        ]);
    }

    private function joinData(Room $room, array $extra): array
    {
        $seq = ++$this->joinSequence;
        $phone = '091'.str_pad((string) (1000000 + $seq), 7, '0', STR_PAD_LEFT);

        return [...[
            'name' => 'Học viên',
            'email' => 'vien@example.test',
            'phone' => $phone,
            'job_title' => 'Chuyên viên',
            'pin' => $room->pin,
            'consent' => '1',
        ], ...$extra];
    }

    private function join(Room $room, array $extra = []): string
    {
        $name = 'eduquiz_'.$room->pin;
        $response = $this->post(route('eduquiz.room.join', $room->pin), $this->joinData($room, $extra))
            ->assertRedirect(route('eduquiz.room', $room->pin))->assertSessionHasNoErrors()->assertCookie($name);
        $cookie = $response->getCookie($name);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->withCredentials()->withCookie($name, $cookie->getValue());

        return $cookie->getValue();
    }

    private function control(User $owner, Room $room, string $action, int $version): TestResponse
    {
        $response = $this->actingAs($owner)->postJson(route('eduquiz.staff.rooms.control', $room), compact('action', 'version'));
        Auth::forgetGuards();

        return $response;
    }
}
