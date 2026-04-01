<?php
// File: app/Http/Requests/BookingSlot/StoreBookingSlot.php

namespace App\Http\Requests\BookingSlot;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingSlot extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|regex:/^0[0-9]{9,10}$/',
            'device_id' => 'required|exists:devices,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'time_slot_ids' => 'required|array|min:1',
            'time_slot_ids.*' => 'exists:time_slots,id',
            'status' => 'nullable|in:pending,confirmed,cancelled'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tên khách hàng là bắt buộc.',
            'name.max' => 'Tên khách hàng không được vượt quá 255 ký tự.',
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Email không đúng định dạng.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'phone.required' => 'Số điện thoại là bắt buộc.',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số.',
            'device_id.required' => 'Vui lòng chọn thiết bị.',
            'device_id.exists' => 'Thiết bị được chọn không tồn tại.',
            'booking_date.required' => 'Ngày đặt là bắt buộc.',
            'booking_date.date' => 'Ngày đặt không đúng định dạng.',
            'booking_date.after_or_equal' => 'Ngày đặt không được nhỏ hơn hôm nay.',
            'time_slot_ids.required' => 'Vui lòng chọn khung giờ.',
            'time_slot_ids.array' => 'Danh sách khung giờ không hợp lệ.',
            'time_slot_ids.min' => 'Vui lòng chọn ít nhất một khung giờ.',
            'time_slot_ids.*.exists' => 'Một trong các khung giờ được chọn không tồn tại.',
            'status.in' => 'Trạng thái không hợp lệ.'
        ];
    }
}