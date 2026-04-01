<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerCatalogueRequest extends FormRequest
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
        $rules = [
            'name' => 'required|string',
            'debt_payment_days' => 'nullable|integer|min:0|max:365',
        ];

        // Thêm validation cho cấu hình cộng tiền đối tác
        if($this->name == 'TK Đối Tác'){
            $rules['monthly_credit_amount'] = 'nullable|numeric|min:0';
            $rules['monthly_credit_enabled'] = 'nullable|boolean';
            $rules['monthly_credit_day'] = 'nullable|integer|min:1|max:31';
            $rules['monthly_credit_time'] = 'nullable|date_format:H:i';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Bạn chưa nhập Nhóm thành viên',
            'name.string' => 'Nhóm thành viên phải là dạng ký tự',
            'debt_payment_days.integer' => 'Số ngày thanh toán công nợ phải là số nguyên',
            'debt_payment_days.min' => 'Số ngày thanh toán công nợ không được nhỏ hơn 0',
            'debt_payment_days.max' => 'Số ngày thanh toán công nợ không được lớn hơn 365',
            'monthly_credit_amount.numeric' => 'Số tiền cộng hàng tháng phải là số',
            'monthly_credit_amount.min' => 'Số tiền cộng hàng tháng không được nhỏ hơn 0',
            'monthly_credit_enabled.boolean' => 'Trạng thái bật/tắt phải là true hoặc false',
            'monthly_credit_day.integer' => 'Ngày cộng tiền phải là số nguyên',
            'monthly_credit_day.min' => 'Ngày cộng tiền không được nhỏ hơn 1',
            'monthly_credit_day.max' => 'Ngày cộng tiền không được lớn hơn 31',
            'monthly_credit_time.date_format' => 'Giờ cộng tiền phải có định dạng HH:MM',
        ];
    }
}
