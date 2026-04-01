<?php

namespace App\Rules\Promotion;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VoucherRule implements ValidationRule
{
    protected $voucherData;

    public function __construct($voucherData)
    {
        $this->voucherData = $voucherData;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->voucherData) {
            $fail('Dữ liệu voucher không hợp lệ.');
            return;
        }

        // Kiểm tra discountValue
        if (!isset($this->voucherData['discountValue']) || empty($this->voucherData['discountValue'])) {
            $fail('Giá trị giảm giá không được để trống.');
            return;
        }

        if (!is_numeric($this->voucherData['discountValue']) || $this->voucherData['discountValue'] <= 0) {
            $fail('Giá trị giảm giá phải là số dương.');
            return;
        }

        // Kiểm tra discountType
        if (!isset($this->voucherData['discountType']) || !in_array($this->voucherData['discountType'], ['percent', 'cash'])) {
            $fail('Loại giảm giá không hợp lệ.');
            return;
        }

        // Kiểm tra maxDiscountValue nếu là percent
        if ($this->voucherData['discountType'] === 'percent') {
            if (isset($this->voucherData['maxDiscountValue']) && !empty($this->voucherData['maxDiscountValue'])) {
                if (!is_numeric($this->voucherData['maxDiscountValue']) || $this->voucherData['maxDiscountValue'] <= 0) {
                    $fail('Giới hạn giảm giá tối đa phải là số dương.');
                    return;
                }
            }
        }

        // Kiểm tra usage_limit
        if (isset($this->voucherData['usage_limit']) && !empty($this->voucherData['usage_limit'])) {
            if (!is_numeric($this->voucherData['usage_limit']) || $this->voucherData['usage_limit'] < 0) {
                $fail('Số lần sử dụng tối đa phải là số không âm.');
                return;
            }
        }

        // Kiểm tra used_count
        if (isset($this->voucherData['used_count']) && !empty($this->voucherData['used_count'])) {
            if (!is_numeric($this->voucherData['used_count']) || $this->voucherData['used_count'] < 0) {
                $fail('Số lần đã sử dụng phải là số không âm.');
                return;
            }
        }

        // Kiểm tra used_count không được lớn hơn usage_limit
        if (isset($this->voucherData['usage_limit']) && isset($this->voucherData['used_count'])) {
            if ($this->voucherData['usage_limit'] > 0 && $this->voucherData['used_count'] > $this->voucherData['usage_limit']) {
                $fail('Số lần đã sử dụng không được lớn hơn số lần sử dụng tối đa.');
                return;
            }
        }
    }
}
