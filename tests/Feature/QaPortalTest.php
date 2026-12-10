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
            ->assertSee('Cổng Hỏi đáp Doanh nghiệp & KCN', false)
            ->assertSee('KCN VSIP 1');

        $this->get(route('qa.index', ['lang' => 'en', 'kcn' => 'VSIP 1 IP']))
            ->assertOk()
            ->assertSee('Enterprise & Industrial Park Q&A Portal', false)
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

        $response->assertRedirect(route('qa.index', ['kcn' => 'KCN Amata']) . '#qa-form-card');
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

    public function test_only_public_answered_questions_appear_and_contact_info_stays_private(): void
    {
        QaQuestion::query()->create([
            'code' => 'HD-20261210-PUB1',
            'sender_name' => 'Lê Hoàng',
            'company_name' => 'Công ty ABC',
            'industrial_park' => 'KCN Cát Lái',
            'phone' => '0988777666',
            'email' => 'secret@abc.vn',
            'topic' => 'esg',
            'title' => 'Tiêu chuẩn lập báo cáo ESG cho doanh nghiệp xuất khẩu',
            'question' => 'Doanh nghiệp xuất khẩu sang EU nên áp dụng khung báo cáo ESG nào?',
            'answer' => 'Doanh nghiệp nên tham khảo chuẩn GRI kết hợp ESRS để đáp ứng yêu cầu đối tác EU.',
            'answered_by' => 'TS. Chuyên gia GREECO',
            'answered_at' => now(),
            'status' => 'answered',
            'is_public' => true,
        ]);

        QaQuestion::query()->create([
            'code' => 'HD-20261210-PRV1',
            'sender_name' => 'Trần Bình',
            'company_name' => 'Công ty XYZ',
            'phone' => '0911222333',
            'topic' => 'esg',
            'title' => 'Câu hỏi riêng tư chưa duyệt công khai',
            'question' => 'Nội dung câu hỏi nội bộ chưa được duyệt công khai.',
            'status' => 'pending',
            'is_public' => false,
        ]);

        $this->get(route('qa.index'))
            ->assertOk()
            ->assertSee('Tiêu chuẩn lập báo cáo ESG cho doanh nghiệp xuất khẩu')
            ->assertSee('Doanh nghiệp nên tham khảo chuẩn GRI kết hợp ESRS')
            ->assertSee('KCN Cát Lái')
            ->assertDontSee('0988777666')
            ->assertDontSee('secret@abc.vn')
            ->assertDontSee('Câu hỏi riêng tư chưa duyệt công khai');
    }

    public function test_admin_can_access_qa_questions_resource(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-qa@greeco.vn',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/qa-questions')
            ->assertOk();
    }
}
