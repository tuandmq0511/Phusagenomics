<?php

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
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
        $parentId = $this->input('parent_id');
        $isReply = $parentId && $parentId != 0;
        
        $rules = [
            'fullname' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|regex:/^0[0-9]{9,10}$/',
            'gender' => 'required|in:Nam,Nữ',
            'description' => 'required|string|min:10|max:1000',
            'reviewable_type' => 'required|string',
            'reviewable_id' => 'required|integer|exists:products,id',
        ];
        
        // Xử lý parent_id: nếu là 0 hoặc null thì không cần kiểm tra exists
        // Nếu có giá trị và khác 0 thì mới kiểm tra exists
        if ($isReply) {
            $rules['parent_id'] = 'required|integer|exists:reviews,id';
        } else {
            $rules['parent_id'] = 'nullable|integer';
        }

        // Nếu là reply (có parent_id > 0), không bắt buộc score
        // Nếu là review mới (parent_id = 0 hoặc null), bắt buộc score
        if ($isReply) {
            $rules['score'] = 'nullable|integer|min:1|max:5';
        } else {
            $rules['score'] = 'required|integer|min:1|max:5';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'fullname.required' => 'Vui lòng nhập họ tên',
            'fullname.max' => 'Họ tên không được vượt quá 255 ký tự',
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không đúng định dạng',
            'email.max' => 'Email không được vượt quá 255 ký tự',
            'phone.required' => 'Vui lòng nhập số điện thoại',
            'phone.regex' => 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 số',
            'gender.required' => 'Vui lòng chọn giới tính',
            'gender.in' => 'Giới tính không hợp lệ',
            'score.required' => 'Vui lòng chọn điểm đánh giá',
            'score.integer' => 'Điểm đánh giá phải là số nguyên',
            'score.min' => 'Điểm đánh giá tối thiểu là 1',
            'score.max' => 'Điểm đánh giá tối đa là 5',
            'description.required' => 'Vui lòng nhập nội dung đánh giá',
            'description.min' => 'Nội dung đánh giá phải có ít nhất 10 ký tự',
            'description.max' => 'Nội dung đánh giá không được vượt quá 1000 ký tự',
            'reviewable_type.required' => 'Loại đối tượng đánh giá không hợp lệ',
            'reviewable_id.required' => 'Đối tượng đánh giá không hợp lệ',
            'reviewable_id.exists' => 'Sản phẩm không tồn tại',
        ];
    }
}

