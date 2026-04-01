<?php

namespace App\Http\Requests\Slide;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSlideRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Lấy toàn bộ setting từ request để giữ lại tất cả các trường, kể cả các trường mới
        $setting = $this->input('setting', []);
        
        // Xử lý width: loại bỏ "px", dấu chấm/phẩy phân cách hàng nghìn và chuyển đổi sang integer
        if (isset($setting['width'])) {
            // Nếu đã là integer, giữ nguyên
            if (is_int($setting['width']) || (is_numeric($setting['width']) && (int)$setting['width'] == $setting['width'])) {
                $setting['width'] = (int)$setting['width'];
            } elseif (is_string($setting['width'])) {
                // Loại bỏ tất cả ký tự không phải số, dấu chấm và dấu phẩy
                $width = preg_replace('/[^0-9.,]/', '', $setting['width']);
                if ($width && trim($width) !== '') {
                    // Loại bỏ dấu phẩy (phân cách hàng nghìn)
                    $width = str_replace(',', '', $width);
                    // Nếu có dấu chấm, kiểm tra xem là phân cách hàng nghìn hay số thập phân
                    if (strpos($width, '.') !== false) {
                        $parts = explode('.', $width);
                        // Nếu có nhiều hơn 1 dấu chấm → chắc chắn là phân cách hàng nghìn
                        if (count($parts) > 2) {
                            // Phân cách hàng nghìn: loại bỏ tất cả dấu chấm
                            $width = str_replace('.', '', $width);
                        } elseif (count($parts) == 2) {
                            // Nếu phần sau dấu chấm có đúng 3 chữ số → phân cách hàng nghìn
                            // Nếu có ít hơn 3 chữ số → số thập phân
                            if (strlen($parts[1]) == 3) {
                                // Phân cách hàng nghìn: loại bỏ dấu chấm
                                $width = str_replace('.', '', $width);
                            } else {
                                // Số thập phân: giữ lại phần nguyên
                                $width = $parts[0];
                            }
                        }
                    }
                    $setting['width'] = (int) $width;
                } else {
                    // Nếu rỗng hoặc không hợp lệ, set null
                    $setting['width'] = null;
                }
            } else {
                // Nếu không phải string hoặc integer, set null
                $setting['width'] = null;
            }
        }

        // Xử lý height: loại bỏ "px", dấu chấm/phẩy phân cách hàng nghìn và chuyển đổi sang integer
        if (isset($setting['height'])) {
            // Nếu đã là integer, giữ nguyên
            if (is_int($setting['height']) || (is_numeric($setting['height']) && (int)$setting['height'] == $setting['height'])) {
                $setting['height'] = (int)$setting['height'];
            } elseif (is_string($setting['height'])) {
                // Loại bỏ tất cả ký tự không phải số, dấu chấm và dấu phẩy
                $height = preg_replace('/[^0-9.,]/', '', $setting['height']);
                if ($height && trim($height) !== '') {
                    // Loại bỏ dấu phẩy (phân cách hàng nghìn)
                    $height = str_replace(',', '', $height);
                    // Nếu có dấu chấm, kiểm tra xem là phân cách hàng nghìn hay số thập phân
                    if (strpos($height, '.') !== false) {
                        $parts = explode('.', $height);
                        // Nếu có nhiều hơn 1 dấu chấm → chắc chắn là phân cách hàng nghìn
                        if (count($parts) > 2) {
                            // Phân cách hàng nghìn: loại bỏ tất cả dấu chấm
                            $height = str_replace('.', '', $height);
                        } elseif (count($parts) == 2) {
                            // Nếu phần sau dấu chấm có đúng 3 chữ số → phân cách hàng nghìn
                            // Nếu có ít hơn 3 chữ số → số thập phân
                            if (strlen($parts[1]) == 3) {
                                // Phân cách hàng nghìn: loại bỏ dấu chấm
                                $height = str_replace('.', '', $height);
                            } else {
                                // Số thập phân: giữ lại phần nguyên
                                $height = $parts[0];
                            }
                        }
                    }
                    $setting['height'] = (int) $height;
                } else {
                    // Nếu rỗng hoặc không hợp lệ, set null
                    $setting['height'] = null;
                }
            } else {
                // Nếu không phải string hoặc integer, set null
                $setting['height'] = null;
            }
        }

        // Xử lý animationDelay
        if (isset($setting['animationDelay']) && is_string($setting['animationDelay'])) {
            $delay = preg_replace('/[^0-9]/', '', $setting['animationDelay']); // Loại bỏ tất cả ký tự không phải số
            $setting['animationDelay'] = $delay ? (int) $delay : null;
        }

        // Xử lý animationSpeed
        if (isset($setting['animationSpeed']) && is_string($setting['animationSpeed'])) {
            $speed = preg_replace('/[^0-9]/', '', $setting['animationSpeed']); // Loại bỏ tất cả ký tự không phải số
            $setting['animationSpeed'] = $speed ? (int) $speed : null;
        }

        // Merge lại setting đã xử lý - giữ lại TẤT CẢ các trường, kể cả các trường mới không được validate
        // Điều này đảm bảo các trường như display_anhquangcao, anhquangcao, width_anhquangcao, height_anhquangcao được lưu
        $this->merge(['setting' => $setting]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'keyword' => 'required|string|max:255|unique:slides,keyword,'.$this->id,
            // Validation cho hình ảnh
            'slide.image' => 'nullable|array',
            'slide.image.*' => 'nullable|string',
            'slide.name.*' => 'nullable|string|max:255',
            'slide.description.*' => 'nullable|string',
            'slide.canonical.*' => 'nullable|url',
            'slide.alt.*' => 'nullable|string|max:255',
            // Validation cho video
            'slide.video' => 'nullable|array',
            'slide.video.*' => 'nullable|string',
            'slide.video_name.*' => 'nullable|string|max:255',
            'slide.video_description.*' => 'nullable|string',
            'slide.video_canonical.*' => 'nullable|url',
            'slide.video_alt.*' => 'nullable|string|max:255',
            'slide.video_poster.*' => 'nullable|string',
            // Validation cho settings
            'setting.width' => 'nullable|integer|min:100|max:2000',
            'setting.height' => 'nullable|integer|min:100|max:2000',
            'setting.animation' => 'nullable|string|in:fade,cube,coverflow,flip,cards,creative',
            'setting.arrow' => 'nullable|string|in:accept',
            'setting.navigate' => 'nullable|string|in:hide,dots,thumbnails',
            'setting.autoplay' => 'nullable|string|in:accept',
            'setting.pauseHover' => 'nullable|string|in:accept',
            'setting.animationDelay' => 'nullable|integer|min:1000|max:10000',
            'setting.animationSpeed' => 'nullable|integer|min:100|max:2000',
            'short_code' => 'nullable|string|max:1000',
        ];
    }
    
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $slide = $this->input('slide');
            $hasImage = isset($slide['image']) && is_array($slide['image']) && !empty(array_filter($slide['image']));
            $hasVideo = isset($slide['video']) && is_array($slide['video']) && !empty(array_filter($slide['video']));
            
            if (!$hasImage && !$hasVideo) {
                $validator->errors()->add('slide.media', 'Bạn phải chọn ít nhất một hình ảnh hoặc video cho slide');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Bạn chưa nhập tên của Slide',
            'keyword.required' => 'Bạn chưa nhập từ khóa của slide',
            'slide.image.required' => 'Bạn chưa chọn hình ảnh nào cho slide'
        ];
    }
}
