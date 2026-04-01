<?php

namespace App\Http\Requests\Location;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocation extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('id');
        
        return [
            'province_code' => 'required|exists:provinces,code|unique:locations,province_code,'.$id,
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'province_code.required' => 'Vui lòng chọn tỉnh/thành phố',
            'province_code.exists' => 'Tỉnh/thành phố không hợp lệ',
            'province_code.unique' => 'Địa điểm này đã tồn tại trong hệ thống',
        ];
    }
}

