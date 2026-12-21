<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Filament\Resources\CourseRegistrations\Pages\ListCourseRegistrations;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\JobApplications\Pages\ListJobApplications;
use App\Filament\Resources\JobPostings\Pages\ListJobPostings;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\QaQuestions\Pages\ListQaQuestions;
use App\Filament\Resources\SeoRedirects\Pages\ListSeoRedirects;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Settings\Pages\ListSettings;
use App\Filament\Widgets\LatestContactsWidget;
use App\Filament\Widgets\LatestCourseRegistrationsWidget;
use App\Models\Contact;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseRegistration;
use App\Models\EduQuiz\Attempt;
use App\Models\EduQuiz\Question;
use App\Models\EduQuiz\Quiz;
use App\Models\EduQuiz\Room;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\QaQuestion;
use App\Models\SeoRedirect;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminQuickOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_registrations_support_bulk_confirm_status_updates_quick_modal_tabs_and_bulk_excel(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $course = Course::create([
            'title' => 'Kiểm kê Khí nhà kính ISO 14064',
            'slug' => 'kiem-ke-khi-nha-kinh-iso-14064',
            'price' => '3.500.000đ',
            'is_active' => true,
        ]);

        $reg1 = CourseRegistration::create([
            'course_id' => $course->id,
            'code' => 'REG-BULK-001',
            'company_name' => 'Công ty A',
            'contact_name' => 'Nguyễn Văn A',
            'contact_email' => 'a@greeco.test',
            'contact_phone' => '0901111111',
            'attendee_count' => 2,
            'status' => 'new',
            'is_read' => false,
            'consent_at' => now(),
        ]);

        $reg2 = CourseRegistration::create([
            'course_id' => $course->id,
            'code' => 'REG-BULK-002',
            'company_name' => 'Công ty B',
            'contact_name' => 'Trần Thị B',
            'contact_email' => 'b@greeco.test',
            'contact_phone' => '0902222222',
            'attendee_count' => 1,
            'status' => 'new',
            'is_read' => false,
            'consent_at' => now(),
        ]);

        $reg3 = CourseRegistration::create([
            'course_id' => $course->id,
            'code' => 'REG-BULK-003',
            'company_name' => 'Công ty C',
            'contact_name' => 'Lê Văn C',
            'contact_email' => 'c@greeco.test',
            'contact_phone' => '0903333333',
            'attendee_count' => 1,
            'status' => 'new',
            'is_read' => false,
            'consent_at' => now(),
        ]);

        // Bulk confirm with shared note
        Livewire::test(ListCourseRegistrations::class)
            ->callTableBulkAction('bulk_confirm', [$reg1, $reg2], [
                'admin_notes' => 'Đã gọi xác nhận lịch khai giảng',
            ])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame('confirmed', $reg1->fresh()->status);
        $this->assertTrue($reg1->fresh()->is_read);
        $this->assertStringContainsString('Đã gọi xác nhận lịch khai giảng', (string) $reg1->fresh()->admin_notes);
        $this->assertSame('confirmed', $reg2->fresh()->status);
        $this->assertSame('new', $reg3->fresh()->status);

        // Quick process modal on single row
        Livewire::test(ListCourseRegistrations::class)
            ->callTableAction('quick_process', $reg3, [
                'status' => 'contacted',
                'is_read' => true,
                'admin_notes' => 'Đã gửi báo giá qua email',
            ]);

        $this->assertSame('contacted', $reg3->fresh()->status);
        $this->assertTrue($reg3->fresh()->is_read);
        $this->assertSame('Đã gửi báo giá qua email', $reg3->fresh()->admin_notes);

        // Bulk export selected registrations
        Livewire::test(ListCourseRegistrations::class)
            ->callTableBulkAction('bulk_export_excel', [$reg1, $reg3])
            ->assertFileDownloaded();

        // Filter via status tab
        Livewire::test(ListCourseRegistrations::class)
            ->set('activeTab', 'confirmed')
            ->assertCanSeeTableRecords([$reg1, $reg2])
            ->assertCanNotSeeTableRecords([$reg3]);
    }

    public function test_contacts_qa_questions_and_job_applications_support_bulk_and_quick_operations(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // 1. Contacts bulk mark read & mark_all_read
        $c1 = Contact::create([
            'name' => 'Khách 1',
            'email' => 'k1@greeco.test',
            'phone' => '0911111111',
            'subject' => 'Tư vấn ISO',
            'message' => 'Nội dung 1',
            'is_read' => false,
        ]);
        $c2 = Contact::create([
            'name' => 'Khách 2',
            'email' => 'k2@greeco.test',
            'phone' => '0922222222',
            'subject' => 'Tư vấn ESG',
            'message' => 'Nội dung 2',
            'is_read' => false,
        ]);

        Livewire::test(ListContacts::class)
            ->callTableBulkAction('bulk_mark_read', [$c1]);

        $this->assertTrue($c1->fresh()->is_read);
        $this->assertFalse($c2->fresh()->is_read);

        Livewire::test(ListContacts::class)
            ->callAction('mark_all_read');

        $this->assertTrue($c2->fresh()->is_read);

        // 2. Q&A bulk publish safely skips unanswered questions
        $answeredQ = QaQuestion::create([
            'code' => 'HD-001',
            'sender_name' => 'Anh Minh',
            'company_name' => 'Công ty Thép',
            'topic' => 'ghg_inventory',
            'title' => 'Hỏi về phạm vi kiểm kê',
            'question' => 'Chi tiết câu hỏi 1',
            'answer' => 'Giải đáp chi tiết từ chuyên gia GREECO.',
            'status' => 'answered',
            'is_public' => false,
        ]);
        $unansweredQ = QaQuestion::create([
            'code' => 'HD-002',
            'sender_name' => 'Chị Lan',
            'company_name' => 'Công ty Dệt May',
            'topic' => 'esg',
            'title' => 'Hỏi về lộ trình ESG',
            'question' => 'Chi tiết câu hỏi 2',
            'status' => 'pending',
            'is_public' => false,
        ]);

        Livewire::test(ListQaQuestions::class)
            ->callTableBulkAction('bulk_publish', [$answeredQ, $unansweredQ]);

        $this->assertTrue($answeredQ->fresh()->is_public);
        $this->assertFalse($unansweredQ->fresh()->is_public);

        Livewire::test(ListQaQuestions::class)
            ->callAction('export_excel')
            ->assertFileDownloaded();

        // 3. JobPostings & JobApplications bulk review, extend deadline, Excel export
        $job = JobPosting::create([
            'title' => 'Chuyên viên Tư vấn ESG',
            'slug' => 'chuyen-vien-tu-van-esg',
            'status' => 'closed',
            'deadline' => now()->subDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $newDeadline = now()->addDays(20)->toDateString();
        Livewire::test(ListJobPostings::class)
            ->callTableBulkAction('bulk_extend_deadline', [$job], ['deadline' => $newDeadline]);

        $this->assertSame('open', $job->fresh()->status);
        $this->assertSame($newDeadline, $job->fresh()->deadline?->toDateString());

        $app1 = JobApplication::create([
            'job_posting_id' => $job->id,
            'full_name' => 'Ứng viên 1',
            'email' => 'uv1@greeco.test',
            'phone' => '0933333333',
            'cv_path' => 'cvs/uv1.pdf',
            'status' => 'new',
        ]);
        $app2 = JobApplication::create([
            'job_posting_id' => $job->id,
            'full_name' => 'Ứng viên 2',
            'email' => 'uv2@greeco.test',
            'phone' => '0944444444',
            'cv_path' => 'cvs/uv2.pdf',
            'status' => 'new',
        ]);

        Livewire::test(ListJobApplications::class)
            ->callTableBulkAction('bulk_interviewed', [$app1, $app2]);

        $this->assertSame('interviewed', $app1->fresh()->status);
        $this->assertSame('interviewed', $app2->fresh()->status);

        Livewire::test(ListJobApplications::class)
            ->callAction('export_excel')
            ->assertFileDownloaded();
    }

    public function test_posts_courses_services_redirects_and_settings_support_quick_toggles_replication_and_bulk_actions(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // 1. Posts quick publish, feature toggle, bulk category assign & safe replication
        $postCat = PostCategory::create(['name' => 'Tin ESG', 'slug' => 'tin-esg', 'is_active' => true]);
        $draftPost = Post::create([
            'title' => 'Báo cáo phát triển bền vững 2026',
            'slug' => 'bao-cao-phat-trien-ben-vung-2026',
            'content' => '<p>Nội dung bài viết.</p>',
            'is_published' => false,
            'is_featured' => false,
            'auto_translate_en' => false,
        ]);

        Livewire::test(ListPosts::class)
            ->callTableAction('toggle_publish', $draftPost)
            ->callTableAction('toggle_featured', $draftPost)
            ->callTableBulkAction('bulk_change_category', [$draftPost], ['target_value' => $postCat->id]);

        $draftPost->refresh();
        $this->assertTrue($draftPost->is_published);
        $this->assertNotNull($draftPost->published_at);
        $this->assertTrue($draftPost->is_featured);
        $this->assertSame($postCat->id, $draftPost->post_category_id);

        Livewire::test(ListPosts::class)
            ->callTableAction('quick_replicate', $draftPost);

        $this->assertSame(2, Post::count());
        $replicaPost = Post::whereKeyNot($draftPost->id)->sole();
        $this->assertFalse($replicaPost->is_published);
        $this->assertSame('bao-cao-phat-trien-ben-vung-2026-ban-sao', $replicaPost->slug);

        // 2. Courses bulk activate, category assign, QR export & replication
        $courseCat = CourseCategory::create(['name' => 'Đào tạo ISO', 'slug' => 'dao-tao-iso']);
        $course = Course::create([
            'title' => 'Khóa học ISO 14001',
            'slug' => 'khoa-hoc-iso-14001',
            'price' => '2.000.000đ',
            'is_active' => false,
        ]);

        Livewire::test(ListCourses::class)
            ->callTableBulkAction('bulk_activate', [$course])
            ->callTableBulkAction('bulk_change_category', [$course], ['target_value' => $courseCat->id])
            ->callTableBulkAction('bulk_export_qr', [$course])
            ->assertFileDownloaded();

        $this->assertTrue($course->fresh()->is_active);
        $this->assertSame($courseCat->id, $course->fresh()->course_category_id);

        // 3. Services bulk feature & category change
        $serviceCat = ServiceCategory::create(['name' => 'Tư vấn Xanh', 'slug' => 'tu-van-xanh', 'is_active' => true]);
        $service = Service::create([
            'name' => 'Tư vấn Net Zero',
            'slug' => 'tu-van-net-zero',
            'is_active' => false,
            'is_featured' => false,
        ]);

        Livewire::test(ListServices::class)
            ->callTableBulkAction('bulk_activate', [$service])
            ->callTableBulkAction('bulk_feature', [$service])
            ->callTableBulkAction('bulk_change_category', [$service], ['target_value' => $serviceCat->id]);

        $this->assertTrue($service->fresh()->is_active);
        $this->assertTrue($service->fresh()->is_featured);
        $this->assertSame($serviceCat->id, $service->fresh()->service_category_id);

        // 4. SeoRedirects bulk status code & toggle
        $redirect = SeoRedirect::create([
            'old_url' => '/bai-cu',
            'new_url' => '/bai-moi',
            'status_code' => 302,
            'is_active' => false,
        ]);

        Livewire::test(ListSeoRedirects::class)
            ->callTableBulkAction('bulk_activate', [$redirect])
            ->callTableBulkAction('bulk_set_301', [$redirect]);

        $this->assertTrue($redirect->fresh()->is_active);
        $this->assertSame(301, $redirect->fresh()->status_code);

        // 5. Settings quick modal edit
        $setting = Setting::create([
            'key' => 'hotline_consult',
            'label' => 'Hotline tư vấn',
            'group' => 'contact',
            'type' => 'text',
            'value' => '0900000000',
        ]);

        Livewire::test(ListSettings::class)
            ->callTableAction('quick_edit_value', $setting, [
                'value' => '0988888888',
            ]);

        $this->assertSame('0988888888', $setting->fresh()->value);
    }

    public function test_dashboard_quick_actions_confirm_new_registrations_and_mark_contacts_read_directly(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $course = Course::create([
            'title' => 'Khóa ESG Thực chiến',
            'slug' => 'khoa-esg-thuc-chien',
            'price' => 'Liên hệ',
            'is_active' => true,
        ]);

        $reg = CourseRegistration::create([
            'course_id' => $course->id,
            'code' => 'REG-DASH-QUICK-1',
            'contact_name' => 'Phạm Văn D',
            'contact_email' => 'd@greeco.test',
            'contact_phone' => '0955555555',
            'attendee_count' => 1,
            'status' => 'new',
            'is_read' => false,
            'consent_at' => now(),
        ]);

        $contact = Contact::create([
            'name' => 'Hoàng Thị E',
            'email' => 'e@greeco.test',
            'phone' => '0966666666',
            'subject' => 'Báo giá kiểm kê GHG',
            'message' => 'Cần tư vấn gấp.',
            'is_read' => false,
        ]);

        Livewire::test(LatestCourseRegistrationsWidget::class)
            ->callTableAction('quick_confirm', $reg);

        $this->assertSame('confirmed', $reg->fresh()->status);
        $this->assertTrue($reg->fresh()->is_read);

        Livewire::test(LatestContactsWidget::class)
            ->callTableAction('quick_mark_read', $contact);

        $this->assertTrue($contact->fresh()->is_read);

        // Also test Dashboard header bulk shortcut when new items arrive
        $reg2 = CourseRegistration::create([
            'course_id' => $course->id,
            'code' => 'REG-DASH-QUICK-2',
            'contact_name' => 'Đặng Văn F',
            'contact_email' => 'f@greeco.test',
            'contact_phone' => '0977777777',
            'attendee_count' => 2,
            'status' => 'new',
            'is_read' => false,
            'consent_at' => now(),
        ]);

        Livewire::test(Dashboard::class)
            ->callAction('quick_confirm_all_registrations');

        $this->assertSame('confirmed', $reg2->fresh()->status);
    }

    public function test_eduquiz_admin_supports_bulk_finish_rooms_bulk_assign_course_bulk_update_seconds_and_selected_export(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $course = Course::create([
            'title' => 'Đào tạo An toàn HSE',
            'slug' => 'dao-tao-an-toan-hse',
            'price' => 'Liên hệ',
            'is_active' => true,
        ]);

        $q1 = new Question(['owner_id' => $admin->id]);
        $q1->revise([
            'prompt' => 'Câu hỏi 1?',
            'explanation' => null,
            'seconds' => 30,
        ], [
            ['text' => 'Đáp án A', 'correct' => true],
            ['text' => 'Đáp án B', 'correct' => false],
        ], $admin->id);

        $q2 = new Question(['owner_id' => $admin->id]);
        $q2->revise([
            'prompt' => 'Câu hỏi 2?',
            'explanation' => null,
            'seconds' => 30,
        ], [
            ['text' => 'Đáp án A', 'correct' => false],
            ['text' => 'Đáp án B', 'correct' => true],
        ], $admin->id);

        // Bulk update seconds for selected questions
        $this->post(route('eduquiz.staff.questions.bulk-seconds'), [
            'ids' => [$q1->id, $q2->id],
            'seconds' => 45,
        ])->assertRedirect(route('eduquiz.staff.questions'));

        $this->assertSame(45, (int) $q1->fresh()->seconds);
        $this->assertSame(45, (int) $q2->fresh()->seconds);

        // Create quiz and bulk assign course
        $quiz = Quiz::create([
            'owner_id' => $admin->id,
            'title' => 'Bộ đề HSE cơ bản',
        ]);
        $quiz->questions()->attach([$q1->id => ['position' => 0], $q2->id => ['position' => 1]]);

        $this->post(route('eduquiz.staff.quizzes.bulk-course'), [
            'ids' => [$quiz->id],
            'course_id' => (string) $course->id,
        ])->assertRedirect(route('eduquiz.staff.quizzes'));

        $this->assertSame($course->id, $quiz->fresh()->course_id);

        // Create 2 open rooms and bulk finish them (grading active attempt automatically)
        $snapshot = [$q1->fresh()->load('options')->snapshot()];
        $room1 = Room::create([
            'owner_id' => $admin->id,
            'quiz_id' => $quiz->id,
            'course_id' => $course->id,
            'title' => 'Phòng thi 1',
            'pin' => '11112222',
            'mode' => 'self',
            'status' => 'lobby',
            'questions' => $snapshot,
            'duration_seconds' => 600,
            'attempt_limit' => 1,
            'requires_invite' => false,
        ]);
        $room2 = Room::create([
            'owner_id' => $admin->id,
            'quiz_id' => $quiz->id,
            'course_id' => $course->id,
            'title' => 'Phòng thi 2',
            'pin' => '33334444',
            'mode' => 'live',
            'status' => 'open',
            'questions' => $snapshot,
            'duration_seconds' => 0,
            'attempt_limit' => 1,
            'requires_invite' => false,
        ]);

        $participant1 = $room1->participants()->create([
            'name' => 'Học viên 1',
            'email' => 'hv1@greeco.test',
            'consent_accepted_at' => now(),
        ]);
        $attempt1 = Attempt::create([
            'participant_id' => $participant1->id,
            'attempt' => 1,
            'started_at' => now()->subMinutes(2),
            'deadline' => now()->addMinutes(8),
        ]);

        $this->post(route('eduquiz.staff.rooms.bulk-finish'), [
            'ids' => [$room1->id, $room2->id],
        ])->assertRedirect(route('eduquiz.staff.rooms'));

        $this->assertNotNull($room1->fresh()->finished_at);
        $this->assertNotNull($room2->fresh()->finished_at);
        $this->assertNotNull($attempt1->fresh()->finished_at);

        // Selected results Excel export via ids[]
        $exportResponse = $this->get(route('eduquiz.staff.results.export', [
            'format' => 'xlsx',
            'ids' => [$attempt1->id],
        ]));
        $exportResponse->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $exportResponse->headers->get('Content-Type'));
    }
}
