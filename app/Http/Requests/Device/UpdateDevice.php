<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDevice extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('devices', 'name')->ignore($this->route('device')),
            ],
            'price' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive,maintenance',
            'lab_ids' => 'required|array|min:1',
            'lab_ids.*' => 'required|exists:labs,id',
            'description' => 'nullable|string|max:500',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'Tên thiết bị là bắt buộc',
            'name.unique' => 'Tên thiết bị đã tồn tại',
            'name.max' => 'Tên thiết bị không được vượt quá 255 ký tự',
            'price.required' => 'Giá phòng Lab là bắt buộc',
            'price.integer' => 'Giá phòng Lab phải là số nguyên',
            'price.min' => 'Giá phòng Lab không được âm',
            'status.required' => 'Trạng thái là bắt buộc',
            'status.in' => 'Trạng thái không hợp lệ',
            'lab_ids.required' => 'Phòng Lab là bắt buộc',
            'lab_ids.array' => 'Phòng Lab phải là một mảng',
            'lab_ids.min' => 'Phải chọn ít nhất một Phòng Lab',
            'lab_ids.*.exists' => 'Phòng Lab không tồn tại',
            'description.max' => 'Mô tả không được vượt quá 500 ký tự',
        ];
    }
}