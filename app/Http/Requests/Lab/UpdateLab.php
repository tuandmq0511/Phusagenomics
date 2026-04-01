<?php

namespace App\Http\Requests\Lab;

use Illuminate\Foundation\Http\FormRequest;


class UpdateLab extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
            'address' => 'nullable|string|max:500',
            'google_maps_url' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Tên phòng Lab là bắt buộc',
            'name.max' => 'Tên phòng Lab không được vượt quá 255 ký tự',
            'location_id.required' => 'Địa điểm là bắt buộc',
            'location_id.exists' => 'Địa điểm không tồn tại',
            'address.max' => 'Địa chỉ không được vượt quá 500 ký tự',
            'google_maps_url.url' => 'URL Google Maps không hợp lệ',
            'google_maps_url.max' => 'URL Google Maps không được vượt quá 500 ký tự'
        ];
    }
}