<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class RecoverCustomerPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules()
    {
        return [
            'password' => 'required|string',
            'new_password' => 'required|string|min:8', // Đảm bảo mật khẩu mới có ít nhất 8 ký tự
            're_new_password' => 'required|same:new_password',
        ];
    }

    public function messages()
    {
        return [
            'password.required' => __('messages.auth_customer.validation.password_required'),
            'new_password.required' => __('messages.auth_customer.validation.new_password_required'),
            'new_password.min' => __('messages.auth_customer.validation.new_password_min', ['min' => 8]),
            're_new_password.required' => __('messages.auth_customer.validation.re_new_password_required'),
            're_new_password.same' => __('messages.auth_customer.validation.re_new_password_same'),
        ];
    }
}
