<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Support\Facades\Log;

class OrderPaymentController extends Controller
{
    public function updateMethod(Order $order, Request $request)
    {
        $method = $request->input('method');
        // map allowed methods theo config payment.method (name keys)
        $allowed = array_keys(array_column(__('payment.method'), 'title', 'name'));
        if (!in_array($method, $allowed)) {
            return response()->json(['success' => false, 'message' => __('messages.order_payment.invalid_method')], 422);
        }

        // Lưu phương thức cũ để so sánh
        $oldMethod = $order->method;

        // Xử lý logic theo từng phương thức thanh toán
        switch ($method) {
            case 'online':
                $order->method = $method;
                // ✅ FIX: Nếu đơn hàng đã được confirm (đã chuyển vào QL sản xuất), 
                // thì coi như đã thanh toán để xuất hiện trong báo cáo doanh thu
                if ($order->confirm === 'confirm') {
                    // Đơn hàng đã được xác nhận và chuyển vào sản xuất, coi như đã thanh toán
                    $order->payment = 'paid';
                } elseif ($order->payment !== 'paid') {
                    // Đơn hàng chưa confirm, giữ nguyên logic cũ
                    $order->payment = 'unpaid';
                }
                // Xóa debt_payment_deadline nếu có
                $order->debt_payment_deadline = null;
                break;

            case 'debt':
                // Kiểm tra customer có được phép công nợ không
                if (!$order->customer_id) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.no_customer_for_debt')
                    ], 422);
                }

                $customer = Customer::with('customer_catalogues')->find($order->customer_id);
                if (!$customer || !$customer->customer_catalogues) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.customer_group_required_for_debt')
                    ], 422);
                }

                $debtDays = (int) ($customer->customer_catalogues->debt_payment_days ?? 0);
                if ($debtDays <= 0) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.group_not_allowed_debt')
                    ], 422);
                }

                $order->method = $method;
                $order->payment = 'debt';
                $order->debt_payment_deadline = now()->addDays($debtDays);
                break;

            case 'accumulated_fund':
                if (!$order->customer_id) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.no_customer_for_fund')
                    ], 422);
                }
                $order->method = $method;
                $order->payment = 'fund';
                $order->debt_payment_deadline = null;
                // Giữ nguyên vat_invoice (quỹ tích lũy có thể xuất VAT)
                break;

            case 'promotional_account':
                if (!$order->customer_id) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.no_customer_for_promotional')
                    ], 422);
                }
                $order->method = $method;
                $order->payment = 'promotional';
                $order->debt_payment_deadline = null;
                // Không xuất VAT với TK khuyến mãi - xóa thông tin VAT
                $order->vat_invoice = 0;
                $order->vat_invoice_deadline = null;
                $order->tax_company_name = null;
                $order->tax_code = null;
                $order->tax_address = null;
                break;

            case 'internal':
                // Kiểm tra customer có được phép thanh toán nội bộ không
                if (!$order->customer_id) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.no_customer_for_internal')
                    ], 422);
                }

                $customer = Customer::with('customer_catalogues')->find($order->customer_id);
                if (!$customer || !$customer->customer_catalogues) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.customer_group_required_for_internal')
                    ], 422);
                }

                $isInternalGroup = stripos($customer->customer_catalogues->name, 'TK Nội Bộ') !== false || stripos($customer->customer_catalogues->name, 'nội bộ') !== false;
                if (!$isInternalGroup) {
                    return response()->json([
                        'success' => false,
                        'message' => __('messages.order_payment.group_not_allowed_internal')
                    ], 422);
                }

                $debtDays = (int) ($customer->customer_catalogues->debt_payment_days ?? 0);
                $order->method = $method;
                $order->payment = 'internal';
                $order->debt_payment_deadline = $debtDays > 0 ? now()->addDays($debtDays) : null;
                break;

            default:
                $order->method = $method;
                break;
        }

        // Log sự kiện thay đổi phương thức thanh toán
        Log::info('Order payment method changed', [
            'order_id' => $order->id,
            'order_code' => $order->code,
            'customer_id' => $order->customer_id,
            'old_method' => $oldMethod,
            'new_method' => $method,
            'payment_status' => $order->payment,
            'debt_payment_deadline' => $order->debt_payment_deadline
        ]);

        $order->save();

        return response()->json([
            'success' => true,
            'message' => __('messages.order_payment.method_updated')
        ]);
    }

    public function storeTransaction(Order $order, Request $request)
    {
        // Ở đây hệ thống gốc có thể có bảng transactions; để an toàn, lưu vào cột JSON notes của order
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'content' => 'nullable|string',
            'date' => 'nullable|date',
            'collector' => 'nullable|string|max:255',
        ]);
        
        // Kiểm tra đơn hàng đã bị hủy chưa
        if ($order->confirm === 'cancle') {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.cannot_add_payment_cancelled_order')
            ], 400);
        }
        
        // Lấy thông tin giao dịch hiện tại
        $logs = $order->notes ? (is_array($order->notes) ? $order->notes : json_decode($order->notes, true)) : [];
        $payments = collect($logs)->where('type', 'payment')->values();
        $paidAmount = $payments->sum(function($i){ return (float)($i['amount'] ?? 0); });
        
        // Tính toán tổng tiền phải trả
        $cartTotal = (int)($order->cart['cartTotal'] ?? 0);
        $discount = (int)($order->promotion['discount'] ?? 0);
        $shipping = (int)($order->shipping ?? 0);
        $vatAmount = (float)($order->vat_amount ?? 0);
        // ✅ Tổng thanh toán = cartTotal (đã trừ discount) + VAT + Phí giao hàng
        $totalPayable = max($cartTotal + $vatAmount + $shipping, 0);
        
        // Kiểm tra số tiền không vượt quá số tiền còn lại
        $remainingAmount = $totalPayable - $paidAmount;
        if ($remainingAmount <= 0) {
            return response()->json([
                'success' => false,
                'message' => __('messages.order_payment.already_fully_paid')
            ], 400);
        }
        if ($validated['amount'] > $remainingAmount) {
            return response()->json([
                'success' => false,
                'message' => __('messages.error.payment_amount_exceeds_remaining', ['amount' => number_format($remainingAmount)])
            ], 400);
        }
        
        // Thêm giao dịch mới vào logs
        $transactionDate = $validated['date'] ? \Carbon\Carbon::parse($validated['date'])->format('m/d/Y') : now()->format('m/d/Y');
        $newPayment = [
            'type' => 'payment',
            'date' => $transactionDate,
            'action_date' => now()->format('d/m/Y H:i'),
            'amount' => (float) $validated['amount'],
            'content' => $validated['content'] ?? '',
            'collector' => $validated['collector'] ?? '',
            'by' => currentAdminUser()->name ?? 'Admin'
        ];
        
        $logs[] = $newPayment;
        $order->notes = json_encode($logs);

        // Cập nhật trạng thái thanh toán nếu đã thanh toán đủ
        $newPaidAmount = $paidAmount + $validated['amount'];
        if ($newPaidAmount >= $totalPayable) {
            $order->payment = 'paid';
            // Nếu đơn chưa bị hủy, đảm bảo confirm không ở trạng thái pending
            if ($order->confirm === 'pending') {
                $order->confirm = 'confirm';
            }
        }

        $order->save();
        return response()->json(['success' => true, 'logs' => $logs]);
    }
}




