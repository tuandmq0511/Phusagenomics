<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class EditProfileRequest extends FormRequest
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

        $id = Auth::guard('customer')->user()->id;
        return [
            'email' => 'required|string|email|unique:customers,email,'.$id.'|max:191',
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'phone' => 'required|string|regex:/^0[0-9]{9,10}$/',
            'province_id' => 'nullable|string|max:10',
            'ward_id' => 'nullable|string|max:10',
            'vat_company' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'tax_address' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'current_password' => 'required|string',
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
            'name.max' => 'Họ Tên tối đa 255 ký tự',
            'address.required' => 'Bạn chưa nhập vào địa chỉ',
            'address.string' => 'Địa chỉ phải là dạng ký tự',
            'address.max' => 'Địa chỉ tối đa 500 ký tự',
            'phone.required' => 'Bạn chưa nhập số điện thoại',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số.',
            'province.string' => 'Tỉnh/Thành phố phải là dạng ký tự',
            'province.max' => 'Tỉnh/Thành phố tối đa 100 ký tự',
            'ward_id.string' => 'Phường/Xã phải là dạng ký tự',
            'ward_id.max' => 'Phường/Xã tối đa 10 ký tự',
            'vat_company.string' => 'Tên công ty phải là dạng ký tự',
            'vat_company.max' => 'Tên công ty tối đa 255 ký tự',
            'tax_id.string' => 'Mã số thuế phải là dạng ký tự',
            'tax_id.max' => 'Mã số thuế tối đa 50 ký tự',
            'tax_address.string' => 'Địa chỉ đăng ký thuế phải là dạng ký tự',
            'tax_address.max' => 'Địa chỉ đăng ký thuế tối đa 500 ký tự',
            'avatar.image' => 'File phải là hình ảnh',
            'avatar.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, gif',
            'avatar.max' => 'Kích thước file tối đa 2MB',
            'current_password.required' => 'Bạn chưa nhập mật khẩu xác nhận',
            'current_password.string' => 'Mật khẩu xác nhận phải là dạng ký tự',
        ];
    }
}
