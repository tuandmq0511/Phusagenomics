<?php
// File: app/Http/Requests/BookingSlot/UpdateBookingSlot.php

namespace App\Http\Requests\BookingSlot;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingSlot extends FormRequest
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
            'phone' => 'required|string|max:20',
            'device_id' => 'required|exists:devices,id',
            'booking_date' => 'required|date',
            'time_slot_ids' => 'present|array',
            'time_slot_ids.*' => 'exists:time_slots,id',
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
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'device_id.required' => 'Vui lòng chọn thiết bị.',
            'device_id.exists' => 'Thiết bị được chọn không tồn tại.',
            'booking_date.required' => 'Ngày đặt là bắt buộc.',
            'booking_date.date' => 'Ngày đặt không đúng định dạng.',
            'time_slot_ids.array' => 'Định dạng khung giờ không hợp lệ.',
            'time_slot_ids.*.exists' => 'Một trong các khung giờ được chọn không tồn tại.',
        ];
    }
}