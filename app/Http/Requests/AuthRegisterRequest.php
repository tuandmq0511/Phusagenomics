<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuthRegisterRequest extends FormRequest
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
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:191',
            'phone' => 'required|regex:/^0[0-9]{9,10}$/',
            'customer_type' => 'required|in:personal,company,research_institute,university',
            'company' => 'nullable|string|max:191',
            'vat_company' => 'required_if:customer_type,company,research_institute,university|nullable|string|max:191',
            'tax_id' => 'required_if:customer_type,company,research_institute,university|nullable|string|max:50',
            'tax_address' => 'required_if:customer_type,company,research_institute,university|nullable|string|max:500',
            'address' => 'required|string|max:255',
            'province_id' => 'required|string|exists:provinces,code',
            'ward_id' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    // Không cho phép giá trị '0' hoặc rỗng
                    if ($value == '0' || empty($value)) {
                        $fail(__('messages.customer_register.ward_custom_empty'));
                        return;
                    }
                    
                    // Kiểm tra ward có tồn tại không
                    $ward = \App\Models\Ward::where('code', $value)->first();
                    if (!$ward) {
                        $fail(__('messages.customer_register.ward_invalid'));
                        return;
                    }
                    
                    // Kiểm tra ward có thuộc về province đã chọn không
                    $provinceId = $this->input('province_id');
                    if ($provinceId && $ward->province_code != $provinceId) {
                        $fail(__('messages.customer_register.ward_province_mismatch'));
                    }
                },
            ],
            'email' => 'required|email|string|unique:customers|max:191',
            'password' => 'required|string|min:6',
            're_password' => 'required|string|same:password',
            'terms' => 'required|accepted',
            'customer_catalogue_id' => 'exists:customer_catalogues,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'name.required' => __('messages.customer_register.name_required'),
            'name.string' => __('messages.customer_register.name_string'),
            'name.max' => __('messages.customer_register.name_max'),

            'phone.required' => __('messages.customer_register.phone_required'),
            'phone.regex' => __('messages.customer_register.phone_regex'),

            'customer_type.required' => __('messages.customer_register.customer_type_required'),
            'customer_type.in' => __('messages.customer_register.customer_type_in'),

            'company.max' => __('messages.customer_register.company_max'),

            'vat_company.required_if' => __('messages.customer_register.vat_company_required_if'),
            'vat_company.max' => __('messages.customer_register.vat_company_max'),

            'tax_id.required_if' => __('messages.customer_register.tax_id_required_if'),
            'tax_id.max' => __('messages.customer_register.tax_id_max'),

            'tax_address.required_if' => __('messages.customer_register.tax_address_required_if'),
            'tax_address.max' => __('messages.customer_register.tax_address_max'),

            'address.required' => __('messages.customer_register.address_required'),
            'address.string' => __('messages.customer_register.address_string'),
            'address.max' => __('messages.customer_register.address_max'),

            'province_id.required' => __('messages.customer_register.province_id_required'),
            'province_id.exists' => __('messages.customer_register.province_id_exists'),

            'ward_id.required' => __('messages.customer_register.ward_id_required'),

            'email.required' => __('messages.customer_register.email_required'),
            'email.email' => __('messages.customer_register.email_email'),
            'email.unique' => __('messages.customer_register.email_unique'),
            'email.string' => __('messages.customer_register.email_string'),
            'email.max' => __('messages.customer_register.email_max'),

            'password.required' => __('messages.customer_register.password_required'),
            'password.min' => __('messages.customer_register.password_min'),

            're_password.required' => __('messages.customer_register.re_password_required'),
            're_password.same' => __('messages.customer_register.re_password_same'),

            'terms.required' => __('messages.customer_register.terms_required'),
            'terms.accepted' => __('messages.customer_register.terms_accepted'),

            'customer_catalogue_id.exists' => __('messages.customer_register.customer_catalogue_id_exists'),
        ];
    }
    
}