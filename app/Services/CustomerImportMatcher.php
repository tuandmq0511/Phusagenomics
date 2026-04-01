<?php

namespace App\Services;

use App\Models\Customer;

/**
 * Tìm khách hàng trong hệ thống từ dữ liệu import (Excel báo giá / đơn tay)
 * để gắn customer_id và hiển thị mã KH khi tạo đơn.
 */
class CustomerImportMatcher
{
    /**
     * Tìm khách hàng trùng với dữ liệu import (ưu tiên phone, rồi email).
     *
     * @param array $customerData Mảng từ extractCustomer() (fullname, phone, email, ...)
     * @return \App\Models\Customer|null
     */
    public static function match(array $customerData): ?Customer
    {
        if (empty($customerData) || !is_array($customerData)) {
            return null;
        }

        $phone = isset($customerData['phone']) ? self::normalizePhone((string) $customerData['phone']) : '';
        $email = isset($customerData['email']) ? trim((string) $customerData['email']) : '';

        if ($phone !== '') {
            $customer = Customer::where('publish', 2)
                ->whereRaw("REPLACE(REPLACE(REPLACE(COALESCE(phone,''), ' ', ''), '\t', ''), '-', '') = ?", [$phone])
                ->first();
            if ($customer) {
                return $customer;
            }
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $customer = Customer::where('publish', 2)->where('email', $email)->first();
            if ($customer) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * Chuyển Customer model thành mảng cho select dropdown (id, name, code, phone).
     *
     * @param \App\Models\Customer $customer
     * @return array
     */
    public static function toSelectPayload(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name ?? '',
            'code' => $customer->code ?? '',
            'phone' => $customer->phone ?? '',
            'email' => $customer->email ?? '',
            'address' => $customer->address ?? '',
            'province_id' => $customer->province_id ?? null,
            'ward_id' => $customer->ward_id ?? null,
            'vat_company' => $customer->vat_company ?? '',
            'tax_id' => $customer->tax_id ?? '',
            'tax_address' => $customer->tax_address ?? '',
            'customer_type' => $customer->customer_type ?? 'personal',
        ];
    }

    protected static function normalizePhone(string $phone): string
    {
        return preg_replace('/[\s\-]+/', '', trim($phone));
    }
}
