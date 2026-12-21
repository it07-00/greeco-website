<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->route('course')?->is_active, 404);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $isIndividual = $this->input('registration_type') === 'individual';

        $merged = [
            'registration_type' => $isIndividual ? 'individual' : 'company',
            'source' => $this->input('source') === 'qr' ? 'qr' : 'website',
        ];

        if ($isIndividual) {
            $merged['attendee_count'] = 1;
        } elseif ($this->filled('attendee_count')) {
            $merged['attendee_count'] = (int) $this->input('attendee_count');
        }

        // Backward-compatibility fallback if an older client submits attendees[0] without contact_*
        $firstAttendee = is_array($this->input('attendees.0')) ? $this->input('attendees.0') : null;
        foreach ([
            'contact_name' => 'full_name',
            'contact_job_title' => 'job_title',
            'contact_email' => 'email',
            'contact_phone' => 'phone',
        ] as $contactField => $legacyKey) {
            if (! $this->filled($contactField) && filled($firstAttendee[$legacyKey] ?? null)) {
                $this->merge([$contactField => $firstAttendee[$legacyKey]]);
            }
        }

        foreach (['company_name', 'company_address', 'contact_name', 'contact_job_title', 'consultation_question'] as $textField) {
            if (is_string($this->input($textField))) {
                $trimmed = trim($this->input($textField));
                $merged[$textField] = $trimmed !== '' ? $trimmed : null;
            }
        }

        if (is_string($this->input('tax_code'))) {
            $cleanTax = preg_replace('/\s+/u', '', trim($this->input('tax_code')));
            $merged['tax_code'] = $cleanTax !== '' ? $cleanTax : null;
        }

        foreach (['contact_email', 'invoice_email'] as $emailField) {
            if (is_string($this->input($emailField))) {
                $cleanEmail = mb_strtolower(trim($this->input($emailField)));
                $merged[$emailField] = $cleanEmail !== '' ? $cleanEmail : null;
            }
        }

        if (is_string($this->input('contact_phone'))) {
            $cleanPhone = preg_replace('/\s+/u', ' ', trim($this->input('contact_phone')));
            $merged['contact_phone'] = $cleanPhone !== '' ? $cleanPhone : null;
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        return [
            'registration_type' => ['required', 'in:company,individual'],
            'company_name' => ['required_if:registration_type,company', 'nullable', 'string', 'max:191'],
            'company_address' => ['required_if:registration_type,company', 'nullable', 'string', 'max:1000'],
            'tax_code' => ['required_if:registration_type,company', 'nullable', 'string', 'max:50', 'regex:/^[0-9A-Za-z.-]{8,30}$/'],
            'attendee_count' => ['required', 'integer', 'min:1', 'max:200'],
            'contact_name' => ['required', 'string', 'max:191'],
            'contact_job_title' => ['nullable', 'string', 'max:191'],
            'contact_email' => ['required', 'email:rfc', 'max:191'],
            'contact_phone' => ['required', 'string', 'max:50', 'regex:/^[0-9+\s().-]{8,25}$/'],
            'invoice_email' => ['required_if:registration_type,company', 'nullable', 'email:rfc', 'max:191'],
            'consultation_question' => ['nullable', 'string', 'max:5000'],
            'source' => ['required', 'in:website,qr'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required_if' => __('Vui lòng nhập tên công ty.'),
            'company_address.required_if' => __('Vui lòng nhập địa chỉ công ty.'),
            'tax_code.required_if' => __('Vui lòng nhập mã số thuế.'),
            'tax_code.regex' => __('Mã số thuế chưa đúng định dạng (VD: 0312345678 hoặc 0312345678-001).'),
            'attendee_count.required' => __('Vui lòng nhập số lượng học viên dự kiến.'),
            'attendee_count.min' => __('Số lượng học viên tối thiểu là 1 người.'),
            'attendee_count.max' => __('Số lượng học viên dự kiến tối đa mỗi lượt là 200 người.'),
            'contact_name.required' => __('Vui lòng nhập họ tên người đại diện / người đăng ký.'),
            'contact_email.required' => __('Vui lòng nhập địa chỉ email liên hệ.'),
            'contact_email.email' => __('Địa chỉ email liên hệ không hợp lệ.'),
            'contact_phone.required' => __('Vui lòng nhập số điện thoại liên hệ.'),
            'contact_phone.regex' => __('Số điện thoại liên hệ chưa đúng định dạng.'),
            'invoice_email.required_if' => __('Vui lòng nhập email nhận hóa đơn / báo giá.'),
            'invoice_email.email' => __('Email nhận hóa đơn không hợp lệ.'),
            'consent.accepted' => __('Bạn cần đồng ý cung cấp thông tin để hoàn tất đăng ký.'),
            'website.prohibited' => __('Không thể gửi biểu mẫu này.'),
        ];
    }
}
