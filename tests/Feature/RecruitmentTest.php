<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruitmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_recruitment_archive_renders_in_vietnamese_and_english(): void
    {
        $job = JobPosting::query()->create([
            'title' => 'CHUYÊN VIÊN TƯ VẤN ESG',
            'title_en' => 'ESG CONSULTANT',
            'slug' => 'chuyen-vien-tu-van-esg',
            'status' => 'open',
            'quantity' => '02',
            'deadline' => now()->addMonths(2)->toDateString(),
            'department' => 'Phòng Tư vấn ESG',
            'is_active' => true,
        ]);

        $this->get('/tuyen-dung')
            ->assertOk()
            ->assertSee('Danh sách tuyển dụng')
            ->assertSee('CHUYÊN VIÊN TƯ VẤN ESG')
            ->assertSee('Đang tuyển')
            ->assertSee('/tuyen-dung/' . $job->slug);

        $this->get('/tuyen-dung?lang=en')
            ->assertOk()
            ->assertSee('Open Positions')
            ->assertSee('ESG CONSULTANT')
            ->assertSee('Open');
    }

    public function test_job_detail_page_renders_metadata_and_application_form(): void
    {
        $job = JobPosting::query()->create([
            'title' => 'CHUYÊN VIÊN KIỂM KÊ KNK',
            'slug' => 'chuyen-vien-kiem-ke-knk',
            'status' => 'open',
            'quantity' => '03',
            'deadline' => now()->addMonths(3)->toDateString(),
            'salary' => 'Thỏa thuận',
            'work_type' => 'Toàn thời gian cố định',
            'experience' => '2 năm',
            'gender' => 'Nam/Nữ',
            'education' => 'Đại học Môi trường',
            'department' => 'Ban Kiểm kê KNK',
            'description' => 'Thực hiện kiểm kê khí nhà kính theo ISO 14064-1.',
            'requirements' => 'Tốt nghiệp Đại học chuyên ngành liên quan.',
            'benefits' => 'Thưởng dự án và đào tạo chứng chỉ quốc tế.',
            'is_active' => true,
        ]);

        $this->get('/tuyen-dung/' . $job->slug)
            ->assertOk()
            ->assertSee('CHUYÊN VIÊN KIỂM KÊ KNK')
            ->assertSee('Thỏa thuận')
            ->assertSee('Thực hiện kiểm kê khí nhà kính theo ISO 14064-1.')
            ->assertSee('Nộp đơn ứng tuyển');
    }

    public function test_candidate_can_submit_application_with_cv(): void
    {
        Storage::fake('public');

        $job = JobPosting::query()->create([
            'title' => 'CHUYÊN VIÊN TƯ VẤN ESG',
            'slug' => 'chuyen-vien-tu-van-esg',
            'status' => 'open',
            'is_active' => true,
        ]);

        $cv = UploadedFile::fake()->create('nguyen-van-an-cv.pdf', 250, 'application/pdf');

        $response = $this->post('/tuyen-dung/' . $job->slug . '/ung-tuyen', [
            'full_name' => 'Nguyễn Văn An',
            'birth_date' => '15/08/1998',
            'gender' => 'Nam',
            'email' => 'an.nguyen@example.com',
            'phone' => '0909123456',
            'address' => 'Quận 2, TP. HCM',
            'cv' => $cv,
        ]);

        $response->assertRedirect(url('/tuyen-dung/' . $job->slug) . '#apply-form');
        $response->assertSessionHas('recruitment_success');

        $application = JobApplication::query()->first();
        $this->assertNotNull($application);
        $this->assertSame($job->id, $application->job_posting_id);
        $this->assertSame('Nguyễn Văn An', $application->full_name);
        $this->assertSame('new', $application->status);
        Storage::disk('public')->assertExists($application->cv_path);
    }

    public function test_application_validation_rejects_missing_fields_and_invalid_cv(): void
    {
        Storage::fake('public');

        $job = JobPosting::query()->create([
            'title' => 'CHUYÊN VIÊN TƯ VẤN ESG',
            'slug' => 'chuyen-vien-tu-van-esg',
            'status' => 'open',
            'is_active' => true,
        ]);

        $badFile = UploadedFile::fake()->create('malware.exe', 100);

        $this->post('/tuyen-dung/' . $job->slug . '/ung-tuyen', [
            'full_name' => '',
            'email' => 'not-an-email',
            'cv' => $badFile,
        ])->assertSessionHasErrors(['full_name', 'birth_date', 'gender', 'email', 'phone', 'address', 'cv']);

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_inactive_job_posting_returns_404(): void
    {
        $job = JobPosting::query()->create([
            'title' => 'VỊ TRÍ ẨN',
            'slug' => 'vi-tri-an',
            'is_active' => false,
        ]);

        $this->get('/tuyen-dung/' . $job->slug)->assertNotFound();
    }
}
