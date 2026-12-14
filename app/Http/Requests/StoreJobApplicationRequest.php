<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:191'],
            'birth_date' => ['required', 'string', 'max:50'],
            'gender' => ['required', 'string', 'in:Nam,Nữ,Khác'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'cv' => ['required', 'file', 'mimes:doc,docx,pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => __('Vui lòng nhập họ tên đầy đủ.'),
            'birth_date.required' => __('Vui lòng nhập ngày tháng năm sinh.'),
            'gender.required' => __('Vui lòng chọn giới tính.'),
            'email.required' => __('Vui lòng nhập địa chỉ email.'),
            'email.email' => __('Địa chỉ email không hợp lệ.'),
            'phone.required' => __('Vui lòng nhập số điện thoại.'),
            'address.required' => __('Vui lòng nhập địa chỉ.'),
            'cv.required' => __('Vui lòng đính kèm tệp CV của bạn.'),
            'cv.mimes' => __('CV chỉ hỗ trợ các định dạng: doc, docx, pdf, jpg, png.'),
            'cv.max' => __('Kích thước tệp CV tối đa là 5MB.'),
        ];
    }
}
