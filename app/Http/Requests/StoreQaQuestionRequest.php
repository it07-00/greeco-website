<?php

namespace App\Http\Requests;

use App\Models\QaQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQaQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'max:191'],
            'company_name' => ['required', 'string', 'max:191'],
            'industrial_park' => ['nullable', 'string', 'max:191'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email:rfc', 'max:191'],
            'topic' => ['required', 'string', Rule::in(array_keys(QaQuestion::TOPICS))],
            'title' => ['required', 'string', 'max:255'],
            'question' => ['required', 'string', 'min:10', 'max:5000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_name.required' => __('Vui lòng nhập họ và tên người gửi.'),
            'company_name.required' => __('Vui lòng nhập tên doanh nghiệp hoặc tổ chức.'),
            'phone.required' => __('Vui lòng nhập số điện thoại hoặc Zalo để nhận phản hồi.'),
            'email.email' => __('Địa chỉ email không hợp lệ.'),
            'topic.required' => __('Vui lòng chọn chủ đề câu hỏi.'),
            'title.required' => __('Vui lòng nhập tiêu đề câu hỏi.'),
            'question.required' => __('Vui lòng nhập nội dung câu hỏi chi tiết.'),
            'question.min' => __('Nội dung câu hỏi cần ít nhất 10 ký tự.'),
            'website.prohibited' => __('Không thể gửi biểu mẫu này.'),
        ];
    }
}
