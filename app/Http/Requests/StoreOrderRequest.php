<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
            'customer_id' => 'nullable|exists:customers,id',
            'fullname' => 'required|string|max:255',
            'phone' => 'required|string|regex:/^0[0-9]{9,10}$/',
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:500',
            'province_id' => 'required|string|max:10',
            'company' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'method' => 'required|in:debt,online,accumulated_fund,promotional_account',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.qty' => 'required|integer|min:1',
            'products.*.price' => 'required|numeric|min:0',
            'vat_invoice' => 'nullable|boolean',
            'tax_company_name' => 'nullable|string|max:255',
            'tax_code' => 'nullable|string|max:50',
            'tax_address' => 'nullable|string|max:500',
            'delivery_type' => 'nullable|in:standard,express',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'fullname' => 'Họ và tên',
            'phone' => 'Số điện thoại',
            'email' => 'Email',
            'address' => 'Địa chỉ',
            'province_id' => 'Tỉnh/Thành phố',
            'company' => 'Tên công ty',
            'description' => 'Ghi chú',
            'method' => 'Phương thức thanh toán',
            'products' => 'Sản phẩm',
            'products.*.product_id' => 'Mã sản phẩm',
            'products.*.qty' => 'Số lượng',
            'products.*.price' => 'Giá',
            'tax_company_name' => 'Tên công ty (VAT)',
            'tax_code' => 'Mã số thuế',
            'tax_address' => 'Địa chỉ xuất hóa đơn',
            'delivery_type' => 'Hình thức vận chuyển',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     */
    public function messages(): array
    {
        return [
            'customer_id.exists' => 'Khách hàng không tồn tại',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số',
            'products.required' => 'Vui lòng chọn ít nhất một sản phẩm',
            'products.min' => 'Vui lòng chọn ít nhất một sản phẩm',
            'products.*.product_id.required' => 'Sản phẩm không hợp lệ',
            'products.*.product_id.exists' => 'Sản phẩm không tồn tại',
            'products.*.qty.required' => 'Vui lòng nhập số lượng',
            'products.*.qty.min' => 'Số lượng phải lớn hơn 0',
            'products.*.price.required' => 'Vui lòng nhập giá',
            'products.*.price.min' => 'Giá phải lớn hơn hoặc bằng 0',
        ];
    }
}

