<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\CustomerCodeRule;

class UpdateCustomerRequest extends FormRequest
{
    /**
     * Determine if the customer is authorized to make this request.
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
        $id = $this->route('id');
        return [
            'email' => 'required|string|email|unique:customers,email,'.$id.'|max:191',
            'name' => 'required|string|max:255',
            'customer_catalogue_id' => 'gt:0',
            'customer_type' => 'required|in:personal,company,university,research_institute',
            'code' => ['nullable', new CustomerCodeRule($id)],
            'custom_code' => 'nullable|boolean',
            'password' => 'nullable|string|min:6',
            're_password' => 'nullable|string|same:password',
            'phone' => 'nullable|string|regex:/^0[0-9]{9,10}$/',
            'address' => 'nullable|string|max:500',
            'province_id' => 'nullable|string|max:10',
            'ward_id' => 'nullable|string|max:10',
            'vat_company' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'tax_address' => 'nullable|string|max:500',
            'accumulated_fund_amount' => 'nullable|numeric|min:0',
            'promotional_account_amount' => 'nullable|numeric|min:0',
            'balance_adjustment_note' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Bạn chưa nhập vào email.',
            'email.email' => 'Email chưa đúng định dạng. Ví dụ: abc@gmail.com',
            'email.unique' => 'Email đã tồn tại. Hãy chọn email khác',
            'email.string' => 'Email phải là dạng ký tự',
            'email.max' => 'Độ dài email tối đa 191 ký tự',
            'name.required' => 'Bạn chưa nhập Họ Tên',
            'name.string' => 'Họ Tên phải là dạng ký tự',
            'customer_catalogue_id.gt' => 'Bạn chưa chọn nhóm thành viên',
            'customer_type.required' => 'Bạn chưa chọn loại khách hàng',
            'customer_type.in' => 'Loại khách hàng không hợp lệ',
            'code.string' => 'Mã khách hàng phải là dạng ký tự',
            'code.max' => 'Mã khách hàng tối đa 20 ký tự',
            'code.unique' => 'Mã khách hàng đã tồn tại. Hãy chọn mã khác hoặc để trống để tự động tạo',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự',
            're_password.same' => 'Mật khẩu nhập lại không khớp',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số',
        ];
    }
}
