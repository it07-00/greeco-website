<?php

namespace Tests\Feature;

use App\Models\QaQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_qa_page_renders_and_prefills_industrial_park_from_query_string(): void
    {
        $this->get(route('qa.index', ['kcn' => 'KCN VSIP 1']))
            ->assertOk()
            ->assertSee('Cổng Hỏi đáp Doanh nghiệp & KCN')
            ->assertSee('KCN VSIP 1');

        $this->get(route('qa.index', ['lang' => 'en', 'kcn' => 'VSIP 1 IP']))
            ->assertOk()
            ->assertSee('Enterprise & Industrial Park Q&A Portal')
            ->assertSee('VSIP 1 IP');
    }

    public function test_enterprise_can_submit_question_and_receive_tracking_code(): void
    {
        $response = $this->post(route('qa.store'), [
            'sender_name' => 'Nguyễn Minh Anh',
            'company_name' => 'Công ty TNHH Sản xuất Xanh',
            'industrial_park' => 'KCN Amata',
            'phone' => '0909111222',
            'email' => 'anh@sanxuatxanh.vn',
            'topic' => 'ghg_inventory',
            'title' => 'Doanh nghiệp cơ khí có phải kiểm kê KNK năm 2026 không?',
            'question' => 'Nhà máy chúng tôi tiêu thụ khoảng 1.500 TOE/năm, xin hỏi có thuộc diện kiểm kê bắt buộc không?',
        ]);

        $question = QaQuestion::query()->firstOrFail();

        $response->assertRedirect(website_route('qa.index', ['kcn' => 'KCN Amata']) . '#qa-form-card');
        $this->assertStringStartsWith('HD-', $question->code);
        $this->assertSame('pending', $question->status);
        $this->assertFalse($question->is_public);
        $this->assertSame('KCN Amata', $question->industrial_park);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($question->code)
            ->assertSee('Nguyễn Minh Anh');
    }

    public function test_honeypot_blocks_spam_submissions(): void
    {
        $this->post(route('qa.store'), [
            'sender_name' => 'Spammer',
            'company_name' => 'Spam Corp',
            'phone' => '0900000000',
            'topic' => 'general',
            'title' => 'Spam question',
            'question' => 'This is a spam message trying to bypass the form.',
            'website' => 'https://spam.example.com',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseCount('qa_questions', 0);
    }

    public function test_qa_page_keeps_submitted_questions_private_and_shows_form_only(): void
    {
        QaQuestion::query()->create([
            'code' => 'HD-20261210-PRV1',
            'sender_name' => 'Trần Bình',
            'company_name' => 'Công ty XYZ',
            'phone' => '0911222333',
            'email' => 'secret@xyz.vn',
            'topic' => 'esg',
            'title' => 'Câu hỏi riêng tư doanh nghiệp',
            'question' => 'Nội dung câu hỏi nội bộ.',
            'status' => 'pending',
            'is_public' => false,
        ]);

        $this->get(route('qa.index'))
            ->assertOk()
            ->assertSee('Đặt câu hỏi cho Chuyên gia GREECO')
            ->assertDontSee('Thư viện giải đáp')
            ->assertDontSee('0911222333')
            ->assertDontSee('secret@xyz.vn')
            ->assertDontSee('Câu hỏi riêng tư doanh nghiệp');
    }

    public function test_admin_can_access_qa_questions_resource(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-qa@greeco.vn',
        ]);

        $this->actingAs($admin)
            ->get('/admin/qa-questions')
            ->assertOk();
    }
}
