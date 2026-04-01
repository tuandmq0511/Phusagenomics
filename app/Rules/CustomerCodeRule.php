<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Repositories\CustomerRepository;

class CustomerCodeRule implements ValidationRule
{
    protected $customerId;
    protected $customerRepository;

    public function __construct($customerId = null)
    {
        $this->customerId = $customerId;
        $this->customerRepository = app(CustomerRepository::class);
    }

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Nếu không có giá trị, bỏ qua validation (để tự động tạo)
        if (empty($value)) {
            return;
        }

        // Kiểm tra format mã khách hàng
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            $fail('Mã khách hàng chỉ được chứa chữ cái, số, dấu gạch ngang và gạch dưới.');
            return;
        }

        // Kiểm tra độ dài
        if (strlen($value) < 3 || strlen($value) > 20) {
            $fail('Mã khách hàng phải có từ 3 đến 20 ký tự.');
            return;
        }

        // Kiểm tra trùng lặp
        $existingCustomer = $this->customerRepository->findByCode($value);
        
        if ($existingCustomer) {
            // Nếu đang edit và mã trùng với chính customer đó thì OK
            if ($this->customerId && $existingCustomer->id == $this->customerId) {
                return;
            }
            
            $fail('Mã khách hàng "' . $value . '" đã tồn tại. Vui lòng chọn mã khác.');
        }
    }
}
