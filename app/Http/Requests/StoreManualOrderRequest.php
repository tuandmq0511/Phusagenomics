<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreManualOrderRequest extends FormRequest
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
            'fullname' => 'required|string|max:255',
            'phone' => ['required', 'string', 'regex:/^0[0-9]{9,10}$/'],
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:500',
            'province_id' => 'required|exists:provinces,code',
            'district_id' => 'nullable',
            'ward_id' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (empty($value) || $value === '') {
                        $fail('Bạn chưa chọn Phường/Xã.');
                        return;
                    }
                    $ward = \App\Models\Ward::where('code', $value)->first();
                    if (!$ward) {
                        $fail('Phường/Xã không hợp lệ.');
                    }
                },
            ],
            'company' => 'nullable|string|max:255',
            'customer_type' => 'nullable|in:personal,company,university,research_institute',
            'description' => 'nullable|string|max:2000',
            'customer_id' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    // Chỉ validate exists khi có giá trị (không rỗng)
                    if (!empty($value) && $value !== '') {
                        $customer = \App\Models\Customer::find($value);
                        if (!$customer) {
                            $fail('Khách hàng không tồn tại.');
                        }
                    }
                },
            ],
            'distribution_id' => 'nullable|exists:distributions,id',
            'method' => 'required|in:debt,online,accumulated_fund,promotional_account',
            'accumulated_fund_amount' => 'nullable|numeric|min:0',
            'delivery_type' => 'nullable|in:standard,express',
            'custom_shipping' => 'nullable|numeric|min:0|max:10000000',
            'promotion.discount_percent' => 'nullable|numeric|min:0|max:100',
            'promotion.discount' => 'nullable|numeric|min:0',
            'vat_invoice' => 'nullable|boolean',
            'tax_company_name' => 'nullable|string|max:255',
            'tax_code' => 'nullable|string|max:50',
            'tax_address' => 'nullable|string|max:500',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required',
            'products.*.name' => 'required|string|max:255',
            'products.*.qty' => 'required|integer|min:1|max:999',
            'products.*.price' => 'required|numeric|min:0',
            'products.*.image' => ['nullable', 'array'],
            'products.*.image.*' => ['nullable', 'file', 'image', 'max:5120'],
            'products.*.po_code' => 'nullable|string|max:100',
            'products.*.mo_ta' => 'nullable|string|max:2000',
            'products.*.is_free' => 'nullable|boolean',
            'products.*.product_catalogue_id' => 'required|exists:product_catalogues,id', // ✅ Bắt buộc chọn nhóm sản phẩm
            'different_shipping_address' => 'nullable|boolean',
            'shipping_fullname' => 'required_if:different_shipping_address,1|nullable|string|max:255',
            'shipping_phone' => [
                'required_if:different_shipping_address,1',
                'nullable',
                function ($attribute, $value, $fail) {
                    // Chỉ validate regex khi có giá trị và checkbox được checked
                    $differentShipping = $this->input('different_shipping_address');
                    if ($differentShipping == 1 && !empty($value) && $value !== '') {
                        if (!preg_match('/^0[0-9]{9,10}$/', $value)) {
                            $fail('Số điện thoại người nhận phải bắt đầu bằng 0 và có 10-11 số');
                        }
                    }
                },
            ],
            'shipping_email' => 'required_if:different_shipping_address,1|nullable|email:rfc,dns',
            'shipping_address' => 'required_if:different_shipping_address,1|nullable|string|max:500',
            'shipping_company' => 'nullable|string|max:255',
            'shipping_province_id' => [
                'required_if:different_shipping_address,1',
                function ($attribute, $value, $fail) {
                    // Chỉ validate exists khi có giá trị và checkbox được checked
                    $differentShipping = $this->input('different_shipping_address');
                    if ($differentShipping == 1 && !empty($value) && $value !== '') {
                        $province = \App\Models\Province::where('code', $value)->first();
                        if (!$province) {
                            $fail('Tỉnh/Thành phố giao hàng không hợp lệ.');
                        }
                    }
                },
            ],
            'shipping_ward_id' => [
                'required_if:different_shipping_address,1',
                'nullable',
                'string',
                function ($attribute, $value, $fail) {
                    // Chỉ validate exists khi có giá trị (không rỗng)
                    if (!empty($value) && $value !== '') {
                        $ward = \App\Models\Ward::where('code', $value)->first();
                        if (!$ward) {
                            $fail('Phường/Xã giao hàng không hợp lệ.');
                        }
                    }
                },
            ],
            'price_quote_id' => 'nullable|integer|exists:price_quotes,id',
        ];
    }

    public function messages(): array
    {
        return [
            'fullname.required' => 'Vui lòng nhập họ và tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'address.required' => 'Vui lòng nhập địa chỉ.',
            'province_id.required' => 'Vui lòng chọn Tỉnh/Thành phố.',
            'province_id.exists' => 'Tỉnh/Thành phố không hợp lệ.',
            'ward_id.required' => 'Bạn chưa chọn Phường/Xã.',
            'ward_id.exists' => 'Phường/Xã không hợp lệ.',
            'method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'method.in' => 'Phương thức thanh toán không hợp lệ.',
            'products.required' => 'Vui lòng thêm ít nhất một sản phẩm.',
            'products.*.id.required' => 'Thiếu thông tin sản phẩm.',
            'products.*.name.required' => 'Vui lòng nhập tên sản phẩm.',
            'products.*.name.max' => 'Tên sản phẩm không được vượt quá 255 ký tự.',
            'products.*.qty.required' => 'Vui lòng nhập số lượng.',
            'products.*.qty.integer' => 'Số lượng phải là số nguyên.',
            'products.*.qty.max' => 'Số lượng không được vượt quá 999.',
            'products.*.qty.min' => 'Số lượng tối thiểu là 1.',
            'products.*.price.min' => 'Giá sản phẩm phải lớn hơn hoặc bằng 0.',
            'products.*.image.*.image' => 'Mỗi file phải là ảnh (JPEG, PNG, GIF, WebP).',
            'products.*.image.*.max' => 'Mỗi ảnh không được vượt quá 5MB.',
            'products.*.po_code.max' => 'Mã PO tối đa 100 ký tự.',
            'products.*.product_catalogue_id.required' => 'Vui lòng chọn nhóm sản phẩm.',
            'products.*.product_catalogue_id.exists' => 'Nhóm sản phẩm không hợp lệ.',
            'custom_shipping.numeric' => 'Phí vận chuyển phải là số.',
            'custom_shipping.min' => 'Phí vận chuyển không được âm.',
            'custom_shipping.max' => 'Phí vận chuyển không được vượt quá 10,000,000 VNĐ.',
            'promotion.discount_percent.numeric' => 'Phần trăm giảm giá phải là số.',
            'promotion.discount_percent.min' => 'Phần trăm giảm giá không được âm.',
            'promotion.discount_percent.max' => 'Phần trăm giảm giá không được vượt quá 100%.',
            'promotion.discount.numeric' => 'Số tiền giảm giá phải là số.',
            'promotion.discount.min' => 'Số tiền giảm giá không được âm.',
            'shipping_fullname.required_if' => 'Bạn chưa nhập Họ Tên người nhận.',
            'shipping_phone.required_if' => 'Bạn chưa nhập Số điện thoại người nhận.',
            'shipping_phone.regex' => 'Số điện thoại người nhận phải bắt đầu bằng 0 và có 10-11 số',
            'shipping_email.required_if' => 'Bạn chưa nhập Email người nhận.',
            'shipping_email.email' => 'Email người nhận không đúng định dạng.',
            'shipping_address.required_if' => 'Bạn chưa nhập địa chỉ giao hàng.',
            'shipping_address.max' => 'Địa chỉ giao hàng không được vượt quá 500 ký tự.',
            'shipping_province_id.required_if' => 'Bạn chưa chọn Tỉnh/Thành phố giao hàng.',
            'shipping_province_id.exists' => 'Tỉnh/Thành phố giao hàng không hợp lệ.',
            'shipping_ward_id.required_if' => 'Bạn chưa chọn Phường/Xã giao hàng.',
            'shipping_ward_id.exists' => 'Phường/Xã giao hàng không hợp lệ.',
        ];
    }
}

