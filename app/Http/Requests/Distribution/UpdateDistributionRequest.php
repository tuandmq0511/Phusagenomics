<?php

namespace App\Http\Requests\Distribution;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Distribution;

class UpdateDistributionRequest extends FormRequest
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
        return [
            'email' => 'required|string|email|unique:distributions,email,'.$this->id.'|max:191',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|regex:/^0[0-9]{9,10}$/',
            'province_id' => 'nullable|string|max:10',
            'province_ids' => [
                'nullable',
                'array',
                function ($attribute, $value, $fail) {
                    if (empty($value) || !is_array($value)) {
                        return;
                    }
                    
                    // Lọc bỏ giá trị rỗng
                    $provinceIds = array_filter($value, function($id) {
                        return !empty($id) && $id !== '0';
                    });
                    
                    if (empty($provinceIds)) {
                        return;
                    }
                    
                    // Kiểm tra từng province_id có trùng với Vùng KV khác không (loại trừ Vùng KV hiện tại)
                    $existingDistributions = Distribution::where('publish', 2)
                        ->where('id', '!=', $this->id)
                        ->whereNotNull('province_ids')
                        ->get();
                    
                    $conflictingProvinces = [];
                    
                    foreach ($provinceIds as $provinceId) {
                        $normalizedProvinceId = str_pad($provinceId, 2, '0', STR_PAD_LEFT);
                        
                        foreach ($existingDistributions as $distribution) {
                            if ($distribution->province_ids && is_array($distribution->province_ids)) {
                                $normalizedExistingIds = array_map(function($id) {
                                    return str_pad($id, 2, '0', STR_PAD_LEFT);
                                }, $distribution->province_ids);
                                
                                if (in_array($normalizedProvinceId, $normalizedExistingIds)) {
                                    $conflictingProvinces[] = [
                                        'province' => $provinceId,
                                        'distribution' => $distribution->name
                                    ];
                                }
                            }
                        }
                    }
                    
                    if (!empty($conflictingProvinces)) {
                        $messages = [];
                        foreach ($conflictingProvinces as $conflict) {
                            $messages[] = "Tỉnh/Thành phố {$conflict['province']} đã được gán cho Vùng KV '{$conflict['distribution']}'";
                        }
                        $fail(implode('. ', $messages));
                    }
                },
            ],
            'province_ids.*' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:500',
            'map' => 'nullable|string',
            'publish' => 'nullable|integer|in:1,2',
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
            'phone.required' => 'Bạn chưa nhập số điện thoại',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số',
            'province_id.string' => 'Mã tỉnh/thành phố phải là dạng ký tự',
            'province_id.max' => 'Mã tỉnh/thành phố tối đa 10 ký tự',
            'province_ids.array' => 'Danh sách tỉnh/thành phố phụ trách phải là mảng',
            'province_ids.*.string' => 'Mỗi mã tỉnh/thành phố phải là dạng ký tự',
            'province_ids.*.max' => 'Mỗi mã tỉnh/thành phố tối đa 10 ký tự',
            'address.string' => 'Địa chỉ phải là dạng ký tự',
            'address.max' => 'Địa chỉ tối đa 500 ký tự',
            'map.string' => 'Bản đồ phải là dạng ký tự',
            'publish.integer' => 'Trạng thái phải là số nguyên',
            'publish.in' => 'Trạng thái chỉ có thể là 1 (ẩn) hoặc 2 (hiển thị)',
        ];
    }
}
