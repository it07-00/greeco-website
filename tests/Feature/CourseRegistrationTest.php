<?php

namespace Tests\Feature;

use App\Filament\Resources\CourseRegistrations\Pages\CreateCourseRegistration;
use App\Filament\Resources\CourseRegistrations\Pages\EditCourseRegistration;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\User;
use App\Services\CourseRegistrationQrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourseRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_course_registration_form_is_available(): void
    {
        $course = $this->createCourse();

        $response = $this->get(route('course-registration.create', $course));

        $response
            ->assertOk()
            ->assertSee('Thông tin đăng ký')
            ->assertSee($course->title)
            ->assertSee('Tên công ty')
            ->assertSee('Số lượng học viên dự kiến')
            ->assertSee('Thông tin người đại diện liên hệ')
            ->assertSee('Email nhận hóa đơn');
    }

    public function test_inactive_course_cannot_receive_registrations(): void
    {
        $course = $this->createCourse(['is_active' => false]);

        $this->get(route('course-registration.create', $course))->assertNotFound();
        $this->post(route('course-registration.store', $course), [])->assertNotFound();
    }

    public function test_company_registration_stores_single_representative_and_expected_headcount_without_upfront_roster(): void
    {
        $course = $this->createCourse();

        $response = $this->post(route('course-registration.store', $course), [
            'registration_type' => 'company',
            'company_name' => 'Công ty TNHH Xanh',
            'company_address' => '123 Đường Xanh, TP.HCM',
            'tax_code' => '0312345678',
            'attendee_count' => 12,
            'contact_name' => 'Nguyễn Văn A',
            'contact_job_title' => 'Trưởng phòng Nhân sự & HSE',
            'contact_email' => 'a@example.com',
            'contact_phone' => '0901000001',
            'invoice_email' => 'invoice@example.com',
            'consultation_question' => 'Xin báo giá cho đoàn 12 kỹ sư nhà máy.',
            'source' => 'qr',
            'consent' => '1',
        ]);

        $registration = CourseRegistration::query()->sole();

        $response->assertRedirect(route('course-registration.success', $registration));
        $this->assertSame($course->id, $registration->course_id);
        $this->assertSame('company', $registration->registration_type);
        $this->assertSame('Công ty TNHH Xanh', $registration->company_name);
        $this->assertSame('Nguyễn Văn A', $registration->contact_name);
        $this->assertSame('Trưởng phòng Nhân sự & HSE', $registration->contact_job_title);
        $this->assertSame('a@example.com', $registration->contact_email);
        $this->assertSame('0901000001', $registration->contact_phone);
        $this->assertSame(12, $registration->attendee_count);
        $this->assertSame('qr', $registration->source);
        $this->assertSame('new', $registration->status);
        $this->assertNotNull($registration->consent_at);
        // Corporate roster is finalized at quotation stage, so no upfront attendee rows are required
        $this->assertCount(0, $registration->attendees);

        $this->get(route('course-registration.success', $registration))
            ->assertOk()
            ->assertSee($registration->code)
            ->assertSee($course->title)
            ->assertSee('Nguyễn Văn A (Trưởng phòng Nhân sự &amp; HSE)', false)
            ->assertSee('12 người')
            ->assertSee('thống nhất danh sách học viên tham dự chính thức');
    }

    public function test_company_expected_attendee_count_must_be_within_valid_range(): void
    {
        $course = $this->createCourse();

        $response = $this->from(route('course-registration.create', $course))
            ->post(route('course-registration.store', $course), [
                'registration_type' => 'company',
                'company_name' => 'Công ty TNHH Xanh',
                'company_address' => '123 Đường Xanh, TP.HCM',
                'tax_code' => '0312345678',
                'attendee_count' => 250,
                'contact_name' => 'Nguyễn Văn A',
                'contact_email' => 'a@example.com',
                'contact_phone' => '0901000001',
                'invoice_email' => 'invoice@example.com',
                'source' => 'website',
                'consent' => '1',
            ]);

        $response
            ->assertRedirect(route('course-registration.create', $course))
            ->assertSessionHasErrors('attendee_count');

        $this->assertDatabaseCount('course_registrations', 0);
    }

    public function test_course_qr_can_be_rendered_and_downloaded(): void
    {
        $course = $this->createCourse();

        $this->get(route('course-registration.qr', [
            'course' => $course,
            'format' => 'png',
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('course-registration.qr', [
            'course' => $course,
            'format' => 'svg',
            'download' => 1,
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader(
                'Content-Disposition',
                'attachment; filename="qr-dang-ky-khoa-hoc-kiem-thu.svg"'
            );
    }

    public function test_shared_registration_page_lists_active_courses_in_a_select(): void
    {
        $activeCourse = $this->createCourse([
            'title' => 'Khóa học dành cho QR chung',
            'slug' => 'khoa-hoc-danh-cho-qr-chung',
        ]);
        $inactiveCourse = $this->createCourse([
            'title' => 'Khóa học đang ẩn khỏi QR chung',
            'slug' => 'khoa-hoc-dang-an-khoi-qr-chung',
            'is_active' => false,
        ]);

        $this->get(route('course-registration.index'))
            ->assertOk()
            ->assertSee('name="course"', false)
            ->assertSee($activeCourse->title)
            ->assertSee('value="'.$activeCourse->slug.'"', false)
            ->assertDontSee($inactiveCourse->title);
    }

    public function test_shared_registration_page_redirects_to_the_selected_course_with_qr_source(): void
    {
        $course = $this->createCourse([
            'slug' => 'khoa-hoc-duoc-chon-tu-qr-chung',
        ]);

        $this->get(route('course-registration.index', [
            'course' => $course->slug,
        ]))->assertRedirect(route('course-registration.create', [
            'course' => $course,
            'source' => 'qr',
        ]));
    }

    public function test_shared_qr_points_to_the_course_selection_page(): void
    {
        $qrCode = app(CourseRegistrationQrCode::class);

        $this->assertStringEndsWith('/dang-ky-khoa-hoc/', $qrCode->selectionUrl());

        $this->get(route('course-registration.selection-qr', [
            'format' => 'png',
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('course-registration.selection-qr', [
            'format' => 'svg',
            'download' => 1,
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertHeader(
                'Content-Disposition',
                'attachment; filename="qr-chung-dang-ky-khoa-hoc.svg"'
            );
    }

    public function test_individual_registration_succeeds_without_company_fields_and_records_attendee(): void
    {
        $course = $this->createCourse([
            'slug' => 'khoa-hoc-ca-nhan',
        ]);

        $response = $this->post(route('course-registration.store', $course), [
            'registration_type' => 'individual',
            'contact_name' => 'Trần Minh Quân',
            'contact_job_title' => 'Chuyên viên môi trường',
            'contact_email' => 'quan@example.com',
            'contact_phone' => '0909123456',
            'consultation_question' => 'Tôi muốn hỏi về lịch học cuối tuần.',
            'source' => 'website',
            'consent' => '1',
        ]);

        $registration = CourseRegistration::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('course-registration.success', $registration));
        $this->assertSame('individual', $registration->registration_type);
        $this->assertNull($registration->company_name);
        $this->assertNull($registration->tax_code);
        $this->assertSame('Trần Minh Quân', $registration->contact_name);
        $this->assertSame(1, $registration->attendee_count);
        $this->assertCount(1, $registration->attendees);

        $this->get(route('course-registration.success', $registration))
            ->assertOk()
            ->assertSee('Trần Minh Quân')
            ->assertSee($registration->code);
    }

    public function test_upgraded_form_renders_quick_switcher_estimated_tuition_and_representative_fields(): void
    {
        $course = $this->createCourse([
            'title' => 'Kiểm kê Khí nhà kính ISO 14064-1',
            'slug' => 'kiem-ke-ghg-14064',
            'price' => '2.500.000đ',
        ]);
        $otherCourse = $this->createCourse([
            'title' => 'Báo cáo Phát triển Bền vững ESG',
            'slug' => 'bao-cao-esg-2026',
            'price' => '3.200.000đ',
        ]);

        $this->get(route('course-registration.create', $course))
            ->assertOk()
            ->assertSee('Đổi khóa học khác')
            ->assertSee($otherCourse->title)
            ->assertSee('Họ và tên người đại diện')
            ->assertSee('Dùng email người đại diện')
            ->assertSee('Tạm tính')
            ->assertSee('2.500.000đ');

        $this->get(route('course-registration.index'))
            ->assertOk()
            ->assertSee('Tìm nhanh khóa học');
    }

    public function test_registration_normalizes_inputs_and_rejects_invalid_tax_code_or_phone(): void
    {
        $course = $this->createCourse([
            'slug' => 'khoa-hoc-chuan-hoa-du-lieu',
        ]);

        $this->from(route('course-registration.create', $course))
            ->post(route('course-registration.store', $course), [
                'registration_type' => 'company',
                'company_name' => 'Công ty Kiểm thử',
                'company_address' => 'TP. Hồ Chí Minh',
                'tax_code' => '???',
                'attendee_count' => 3,
                'contact_name' => 'Nguyễn Văn A',
                'contact_email' => 'a@example.com',
                'contact_phone' => 'so-dien-thoai-sai',
                'invoice_email' => 'invoice@example.com',
                'source' => 'website',
                'consent' => '1',
            ])
            ->assertRedirect(route('course-registration.create', $course))
            ->assertSessionHasErrors(['tax_code', 'contact_phone']);

        $response = $this->post(route('course-registration.store', $course), [
            'registration_type' => 'company',
            'company_name' => '  Công ty TNHH Chuẩn Hóa  ',
            'company_address' => '  150 Đường 38-CL, TP.HCM  ',
            'tax_code' => ' 0312 345 678-001 ',
            'attendee_count' => 8,
            'contact_name' => '  Lê Minh Tâm  ',
            'contact_job_title' => '  Trưởng phòng ESG  ',
            'contact_email' => '  TAM.LE@EXAMPLE.COM  ',
            'contact_phone' => ' +84   909 111 222 ',
            'invoice_email' => '  KETOAN@EXAMPLE.COM ',
            'source' => 'website',
            'consent' => '1',
        ]);

        $registration = CourseRegistration::query()->sole();
        $response->assertRedirect(route('course-registration.success', $registration));

        $this->assertSame('Công ty TNHH Chuẩn Hóa', $registration->company_name);
        $this->assertSame('0312345678-001', $registration->tax_code);
        $this->assertSame('Lê Minh Tâm', $registration->contact_name);
        $this->assertSame('Trưởng phòng ESG', $registration->contact_job_title);
        $this->assertSame('tam.le@example.com', $registration->contact_email);
        $this->assertSame('+84 909 111 222', $registration->contact_phone);
        $this->assertSame('ketoan@example.com', $registration->invoice_email);
        $this->assertSame(8, $registration->attendee_count);

        $this->get(route('course-registration.success', $registration))
            ->assertOk()
            ->assertSee('Lê Minh Tâm (Trưởng phòng ESG)')
            ->assertSee('In / Lưu phiếu xác nhận');
    }

    public function test_admin_keeps_expected_headcount_until_finalized_attendees_are_added_post_quotation(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $course = $this->createCourse([
            'title' => 'Đào tạo Kiểm kê KNK Admin',
            'slug' => 'dao-tao-kiem-ke-knk-admin',
        ]);

        // Step 1: Create corporate inquiry in Admin with 10 expected learners and 0 finalized attendees
        Livewire::test(CreateCourseRegistration::class)
            ->fillForm([
                'course_id' => $course->id,
                'registration_type' => 'company',
                'source' => 'website',
                'status' => 'contacted',
                'is_read' => true,
                'company_name' => 'Công ty Đăng Ký Qua Hotline',
                'tax_code' => '0319998887',
                'company_address' => 'Quận 1, TP.HCM',
                'contact_name' => 'Nguyễn Hồng Nhung',
                'contact_job_title' => 'HR Manager',
                'contact_phone' => '0918111222',
                'contact_email' => 'nhung@example.com',
                'invoice_email' => 'ketoan@example.com',
                'attendee_count' => 10,
                'attendees' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $registration = CourseRegistration::query()->sole();
        $this->assertSame(10, $registration->attendee_count);
        $this->assertSame(0, $registration->attendees()->count());

        // Step 2: After quotation is finalized, Admin adds the 2 official participants -> attendee_count syncs to 2
        Livewire::test(EditCourseRegistration::class, ['record' => $registration->getRouteKey()])
            ->fillForm([
                'status' => 'confirmed',
                'attendees' => [
                    [
                        'full_name' => 'Nguyễn Hồng Nhung',
                        'job_title' => 'HR Manager',
                        'email' => 'nhung@example.com',
                        'phone' => '0918111222',
                    ],
                    [
                        'full_name' => 'Phạm Quốc Bảo',
                        'job_title' => 'HSE Engineer',
                        'email' => 'bao@example.com',
                        'phone' => '0918333444',
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('confirmed', $registration->fresh()->status);
        $this->assertSame(2, $registration->fresh()->attendee_count);
        $this->assertSame(2, $registration->attendees()->count());
    }

    private function createCourse(array $attributes = []): Course
    {
        return Course::query()->create(array_merge([
            'title' => 'Khóa học kiểm thử',
            'slug' => 'khoa-hoc-kiem-thu',
            'description' => 'Mô tả khóa học kiểm thử.',
            'price' => 'Liên hệ',
            'is_active' => true,
            'sort_order' => 0,
        ], $attributes));
    }
}
