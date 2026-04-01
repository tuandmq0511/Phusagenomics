<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

class StoreCartRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Chuẩn bị dữ liệu trước khi validate: TK khuyến mãi / thanh toán nội bộ không xuất VAT
     * → nếu chưa có vat_invoice thì gán '0' để validation không báo lỗi (khi radio bị disabled không gửi lên).
     */
    protected function prepareForValidation(): void
    {
        $method = $this->input('method');
        $vatInvoice = $this->input('vat_invoice');
        if (in_array($method, ['promotional_account', 'internal'], true)) {
            if ($vatInvoice === null || $vatInvoice === '') {
                $this->merge(['vat_invoice' => '0']);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        // ✅ Lấy danh sách rowIds được chọn từ request
        $selectedRowIds = [];
        $selectedCartItemsRaw = $this->input('selected_cart_items', '');
        
        // Debug: Log giá trị nhận được
        \Log::info('StoreCartRequest - selected_cart_items raw:', ['value' => $selectedCartItemsRaw, 'type' => gettype($selectedCartItemsRaw)]);
        
        if (!empty($selectedCartItemsRaw)) {
            if (is_string($selectedCartItemsRaw)) {
                $decoded = json_decode($selectedCartItemsRaw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $selectedRowIds = $decoded;
                } else {
                    \Log::warning('StoreCartRequest - JSON decode failed:', ['error' => json_last_error_msg(), 'raw' => $selectedCartItemsRaw]);
                }
            } elseif (is_array($selectedCartItemsRaw)) {
                $selectedRowIds = $selectedCartItemsRaw;
            }
        }
        
        \Log::info('StoreCartRequest - selectedRowIds:', ['selectedRowIds' => $selectedRowIds, 'count' => count($selectedRowIds)]);
        
        // ✅ Kiểm tra xem có sản phẩm nào được chọn bắt buộc giao hàng Express không
        $cartService = app(\App\Services\CartService::class);
        $requireExpressDelivery = $cartService->hasRequireExpressDelivery(!empty($selectedRowIds) ? $selectedRowIds : null);
        
        \Log::info('StoreCartRequest - requireExpressDelivery:', ['requireExpressDelivery' => $requireExpressDelivery, 'selectedRowIds' => $selectedRowIds]);
        
        $rules = [
            'delivery_type' => [
                'required',
                'in:standard,express',
                function ($attribute, $value, $fail) use ($requireExpressDelivery) {
                    if ($requireExpressDelivery && $value !== 'express') {
                        $fail('Giỏ hàng của bạn có sản phẩm bắt buộc giao hàng Express. Vui lòng chọn hình thức giao hàng Express.');
                    }
                },
            ],
            'vat_invoice' => [
                'required',
                'in:0,1',
                function ($attribute, $value, $fail) {
                    // Đảm bảo phải chọn 1 trong 2: 0 (không cần) hoặc 1 (cần)
                    if ($value !== '0' && $value !== '1' && $value !== 0 && $value !== 1) {
                        $fail('Bạn phải chọn một trong hai: "Tôi cần xuất hóa đơn VAT" hoặc "Tôi KHÔNG cần xuất hóa đơn VAT".');
                    }
                },
            ],
            'tax_company_name' => [
                'nullable',
                'required_if:vat_invoice,1',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    $vatInvoice = $this->input('vat_invoice');
                    // Chỉ validate khi chọn "Cần xuất hóa đơn VAT" (value = '1' hoặc 1)
                    if (($vatInvoice === '1' || $vatInvoice === 1) && empty($value)) {
                        $fail(__('messages.cart.tax_company_name_required'));
                    }
                },
            ],
            'tax_code' => [
                'nullable',
                'required_if:vat_invoice,1',
                'string',
                'max:50',
                'regex:/^[0-9]{10}(-[0-9]{3})?$/',
                function ($attribute, $value, $fail) {
                    $vatInvoice = $this->input('vat_invoice');
                    // Chỉ validate khi chọn "Cần xuất hóa đơn VAT" (value = '1' hoặc 1)
                    if (($vatInvoice === '1' || $vatInvoice === 1) && empty($value)) {
                        $fail(__('messages.cart.tax_code_required'));
                    }
                },
            ],
            'tax_address' => [
                'nullable',
                'required_if:vat_invoice,1',
                'string',
                'max:500',
                function ($attribute, $value, $fail) {
                    $vatInvoice = $this->input('vat_invoice');
                    // Chỉ validate khi chọn "Cần xuất hóa đơn VAT" (value = '1' hoặc 1)
                    if (($vatInvoice === '1' || $vatInvoice === 1) && empty($value)) {
                        $fail(__('messages.cart.tax_address_required'));
                    }
                },
            ],
            'method' => 'required|in:online,debt,accumulated_fund,promotional_account,internal',
        ];
        
        // Kiểm tra xem có phải layout 2 cột không
        // Dựa vào checkbox "Giao hàng tới địa chỉ khác" hoặc có shipping_* fields trong request
        $differentShippingAddress = $this->input('different_shipping_address');
        $hasShippingFields = $this->has('shipping_fullname') || $this->has('shipping_email');
        $hasPaymentFields = $this->has('payment_fullname') || $this->has('payment_email');
        // Layout 2 cột khi: checkbox được check HOẶC có shipping fields HOẶC có payment fields
        $isTwoColumnLayout = $differentShippingAddress || $hasShippingFields || $hasPaymentFields;
        
        Log::info('StoreCartRequest validation', [
            'different_shipping_address' => $differentShippingAddress,
            'hasPaymentFields' => $hasPaymentFields,
            'isTwoColumnLayout' => $isTwoColumnLayout,
            'requireExpressDelivery' => $requireExpressDelivery,
            'request_keys' => array_keys($this->all())
        ]);
        
        if ($isTwoColumnLayout) {
            // Layout 2 cột: validation cho payment và shipping fields
            $rules['payment_fullname'] = 'required|string|max:255';
            $rules['payment_phone'] = ['required', 'regex:/^0[0-9]{9,10}$/'];
            $rules['payment_email'] = 'required|email:rfc,dns';
            $rules['payment_address'] = 'required|string|max:500';
            $rules['payment_province_id'] = 'required|exists:provinces,code';
            $rules['payment_ward_id'] = 'required|exists:wards,code';
            $rules['payment_company'] = 'nullable|string|max:255';
            
            $rules['shipping_fullname'] = 'required|string|max:255';
            $rules['shipping_phone'] = ['required', 'regex:/^0[0-9]{9,10}$/'];
            $rules['shipping_email'] = 'required|email:rfc,dns';
            $rules['shipping_address'] = 'required|string|max:500';
            $rules['shipping_province_id'] = 'required|exists:provinces,code';
            $rules['shipping_ward_id'] = 'required|exists:wards,code';
            $rules['shipping_company'] = 'nullable|string|max:255';
        } else {
            // Layout 1 cột: validation cho các field chính
            $rules['fullname'] = 'required|string|max:255';
            $rules['email'] = 'required|email:rfc,dns';
            $rules['phone'] = ['required', 'regex:/^0[0-9]{9,10}$/'];
            $rules['address'] = 'required|string|max:500';
            $rules['province_id'] = 'required|exists:provinces,code';
            $rules['ward_id'] = 'required|exists:wards,code';
            $rules['company'] = 'nullable|string|max:255';
        }
        
        return $rules;
    }

    public function messages(): array
    {
        return [
            // Thông tin thanh toán
            'fullname.required' => 'Bạn chưa nhập Họ Tên.',
            'fullname.string' => 'Họ Tên phải là chuỗi ký tự.',
            'fullname.max' => 'Họ Tên không được vượt quá 255 ký tự.',
            'email.required' => 'Bạn chưa nhập Email.',
            'email.email' => 'Email không đúng định dạng.',
            'phone.required' => 'Bạn chưa nhập Số điện thoại.',
            'phone.regex' => 'Số điện thoại không đúng định dạng (VD: 0912345678).',
            'address.required' => 'Bạn chưa nhập địa chỉ.',
            'address.string' => 'Địa chỉ phải là chuỗi ký tự.',
            'address.max' => 'Địa chỉ không được vượt quá 500 ký tự.',
            'province_id.required' => 'Bạn chưa chọn Tỉnh/Thành phố.',
            'province_id.exists' => 'Tỉnh/Thành phố không hợp lệ.',
            'ward_id.required' => 'Bạn chưa chọn Phường/Xã.',
            'ward_id.exists' => 'Phường/Xã không hợp lệ.',
            'company.string' => 'Tên công ty/Cơ quan phải là chuỗi ký tự.',
            'company.max' => 'Tên công ty/Cơ quan không được vượt quá 255 ký tự.',
            
            // Thông tin thanh toán (khi có địa chỉ giao hàng khác)
            'payment_fullname.required' => 'Bạn chưa nhập Họ Tên người thanh toán.',
            'payment_fullname.string' => 'Họ Tên người thanh toán phải là chuỗi ký tự.',
            'payment_fullname.max' => 'Họ Tên người thanh toán không được vượt quá 255 ký tự.',
            'payment_email.required' => 'Bạn chưa nhập Email người thanh toán.',
            'payment_email.email' => 'Email người thanh toán không đúng định dạng.',
            'payment_phone.required' => 'Bạn chưa nhập Số điện thoại người thanh toán.',
            'payment_phone.regex' => 'Số điện thoại người thanh toán không đúng định dạng (VD: 0912345678).',
            'payment_address.required' => 'Bạn chưa nhập địa chỉ thanh toán.',
            'payment_address.string' => 'Địa chỉ thanh toán phải là chuỗi ký tự.',
            'payment_address.max' => 'Địa chỉ thanh toán không được vượt quá 500 ký tự.',
            'payment_province_id.required' => 'Bạn chưa chọn Tỉnh/Thành phố thanh toán.',
            'payment_province_id.exists' => 'Tỉnh/Thành phố thanh toán không hợp lệ.',
            'payment_ward_id.required' => 'Bạn chưa chọn Phường/Xã thanh toán.',
            'payment_ward_id.exists' => 'Phường/Xã thanh toán không hợp lệ.',
            'payment_company.string' => 'Tên công ty/Cơ quan người thanh toán phải là chuỗi ký tự.',
            'payment_company.max' => 'Tên công ty/Cơ quan người thanh toán không được vượt quá 255 ký tự.',
            
            // Thông tin giao hàng
            'shipping_fullname.required' => 'Bạn chưa nhập Họ Tên người nhận.',
            'shipping_fullname.string' => 'Họ Tên người nhận phải là chuỗi ký tự.',
            'shipping_fullname.max' => 'Họ Tên người nhận không được vượt quá 255 ký tự.',
            'shipping_email.required' => 'Bạn chưa nhập Email người nhận.',
            'shipping_email.email' => 'Email người nhận không đúng định dạng.',
            'shipping_phone.required' => 'Bạn chưa nhập Số điện thoại người nhận.',
            'shipping_phone.regex' => 'Số điện thoại người nhận không đúng định dạng (VD: 0912345678).',
            'shipping_address.required' => 'Bạn chưa nhập địa chỉ giao hàng.',
            'shipping_address.string' => 'Địa chỉ giao hàng phải là chuỗi ký tự.',
            'shipping_address.max' => 'Địa chỉ giao hàng không được vượt quá 500 ký tự.',
            'shipping_province_id.required' => __('messages.cart.shipping_province_required'),
            'shipping_province_id.exists' => 'Tỉnh/Thành phố giao hàng không hợp lệ.',
            'shipping_ward_id.required' => __('messages.cart.shipping_ward_required'),
            'shipping_ward_id.exists' => 'Phường/Xã giao hàng không hợp lệ.',
            'shipping_company.string' => 'Tên công ty/Cơ quan người nhận phải là chuỗi ký tự.',
            'shipping_company.max' => 'Tên công ty/Cơ quan người nhận không được vượt quá 255 ký tự.',
            
            // Hình thức giao hàng
            'delivery_type.required' => 'Bạn chưa chọn hình thức giao hàng.',
            'delivery_type.in' => 'Hình thức giao hàng không hợp lệ.',
            'delivery_type.*' => 'Giỏ hàng của bạn có sản phẩm bắt buộc giao hàng Express. Vui lòng chọn hình thức giao hàng Express.',
            
            // Hóa đơn VAT
            'vat_invoice.required' => 'Bạn phải chọn một trong hai: "Tôi cần xuất hóa đơn VAT" hoặc "Tôi KHÔNG cần xuất hóa đơn VAT".',
            'vat_invoice.in' => 'Lựa chọn hóa đơn VAT không hợp lệ. Vui lòng chọn lại.',
            'tax_company_name.required' => __('messages.cart.tax_company_name_required'),
            'tax_company_name.required_if' => __('messages.cart.tax_company_name_required'),
            'tax_company_name.string' => __('messages.cart.tax_company_name_string'),
            'tax_company_name.max' => __('messages.cart.tax_company_name_max'),
            'tax_code.required' => __('messages.cart.tax_code_required'),
            'tax_code.required_if' => __('messages.cart.tax_code_required'),
            'tax_code.string' => __('messages.cart.tax_code_string'),
            'tax_code.max' => __('messages.cart.tax_code_max'),
            'tax_code.regex' => __('messages.cart.tax_code_invalid'),
            'tax_address.required' => __('messages.cart.tax_address_required'),
            'tax_address.required_if' => __('messages.cart.tax_address_required'),
            'tax_address.string' => __('messages.cart.tax_address_string'),
            'tax_address.max' => __('messages.cart.tax_address_max'),
            
            // Phương thức thanh toán
            'method.required' => 'Bạn chưa chọn phương thức thanh toán.',
            'method.in' => 'Phương thức thanh toán không hợp lệ.',
        ];
    }
}
