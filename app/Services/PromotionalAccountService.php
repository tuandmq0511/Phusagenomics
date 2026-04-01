<?php

namespace App\Services;

use App\Models\PromotionalAccount;
use App\Models\PromotionalAccountTransaction;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromotionalAccountService
{
    /**
     * Lấy hoặc tạo tài khoản khuyến mãi cho khách hàng
     */
    public function getOrCreateAccount($customerId)
    {
        $account = PromotionalAccount::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->first();

        if (!$account) {
            $account = PromotionalAccount::create([
                'customer_id' => $customerId,
                'balance' => 0,
                'total_deposited' => 0,
                'total_spent' => 0,
                'total_bonus' => 0,
            ]);
        }

        return $account;
    }

    /**
     * Lấy số dư tài khoản khuyến mãi
     */
    public function getBalance($customerId)
    {
        $account = PromotionalAccount::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->first();

        return $account ? (float)$account->balance : 0;
    }
    
    /**
     * Thanh toán đơn hàng bằng TK Khuyến mãi
     * @param int $customerId ID khách hàng
     * @param int $orderId ID đơn hàng
     * @param float $amount Số tiền cần thanh toán
     * @param bool $useTransaction Có sử dụng transaction riêng hay không (mặc định true, false nếu đã có transaction bên ngoài)
     * @return array
     */
    public function payForOrder($customerId, $orderId, $amount, $useTransaction = true)
    {
        $transactionStarted = false;
        
        try {
            // Chỉ tạo transaction nếu được yêu cầu
            if ($useTransaction) {
                DB::beginTransaction();
                $transactionStarted = true;
            }

            $customer = Customer::findOrFail($customerId);
            $order = Order::findOrFail($orderId);
            $account = $this->getOrCreateAccount($customerId);

            // Kiểm tra số dư
            if ((float)$account->balance + 0.0001 < (float)$amount) {
                throw new \Exception('Số dư TK Khuyến mãi không đủ. Số dư hiện tại: ' . number_format($account->balance) . ' VNĐ');
            }

            $balanceBefore = $account->balance;
            $balanceAfter = $balanceBefore - $amount;

            // Tạo giao dịch thanh toán
            $transaction = PromotionalAccountTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => PromotionalAccountTransaction::generateTransactionCode(),
                'type' => 'payment',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => "Thanh toán đơn hàng #{$order->code}: " . number_format($amount) . " VNĐ",
                'order_id' => $orderId
            ]);

            // Cập nhật TK Khuyến mãi
            $account->update([
                'balance' => $balanceAfter,
                'total_spent' => $account->total_spent + $amount
            ]);

            // Cập nhật notes của đơn hàng để ghi nhận thanh toán (cột "đã thanh toán" trong Quản lý đơn hàng)
            $logs = $order->notes ?? [];
            if (!is_array($logs)) {
                $logs = $logs ? json_decode($logs, true) : [];
            }
            $logs[] = [
                'type' => 'payment',
                'date' => now()->format('m/d/Y'),
                'amount' => (float) $amount,
                'method' => 'promotional_account',
                'content' => 'Thanh toán bằng TK khuyến mãi - Mã GD: ' . $transaction->transaction_code,
                'collector' => 'Hệ thống',
                'by' => 'Hệ thống'
            ];
            $order->update(['notes' => $logs]);

            // Chỉ commit nếu transaction được tạo trong method này
            if ($transactionStarted) {
                DB::commit();
            }

            Log::info('Promotional account payment successful', [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'account' => $account->fresh()
            ];

        } catch (\Exception $e) {
            // Chỉ rollback nếu transaction được tạo trong method này
            if ($transactionStarted) {
                DB::rollBack();
            }
            
            Log::error('Promotional account payment failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Hoàn tiền khi hủy đơn hàng
     */
    public function refundOrder($customerId, $orderId, $amount, $reason = null)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $order = Order::findOrFail($orderId);
            $account = $this->getOrCreateAccount($customerId);

            $balanceBefore = $account->balance;
            $balanceAfter = $balanceBefore + $amount;

            // Tạo giao dịch hoàn tiền
            $transaction = PromotionalAccountTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => PromotionalAccountTransaction::generateTransactionCode(),
                'type' => 'refund',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => "Hoàn tiền đơn hàng #{$order->code}: " . number_format($amount) . " VNĐ" . ($reason ? " - Lý do: {$reason}" : ''),
                'order_id' => $orderId
            ]);

            // Cập nhật TK Khuyến mãi
            $account->update([
                'balance' => $balanceAfter,
            ]);

            DB::commit();

            Log::info('Promotional account refund successful', [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount,
                'transaction_code' => $transaction->transaction_code
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'account' => $account->fresh()
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Promotional account refund failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'amount' => $amount
            ]);

            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra khi hoàn tiền: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Lấy lịch sử giao dịch
     */
    public function getTransactionHistory($customerId, $type = null, $limit = 20)
    {
        $query = PromotionalAccountTransaction::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->with(['order'])
            ->orderBy('created_at', 'desc');

        if ($type) {
            $query->where('type', $type);
        }

        if ($limit && $limit <= 100) {
            return $query->paginate($limit);
        }
        
        return $query->paginate(20);
    }

    /**
     * Cộng/trừ tiền vào tài khoản khuyến mãi (thao tác của admin)
     * @param int $customerId ID khách hàng
     * @param float $amount Số tiền (dương = cộng, âm = trừ)
     * @param string $type Loại điều chỉnh: 'add' hoặc 'subtract'
     * @param int $adminId ID admin thực hiện
     * @param string|null $reason Lý do điều chỉnh
     * @return array
     */
    public function adjustBalance($customerId, $amount, $type, $adminId, $reason = null)
    {
        try {
            DB::beginTransaction();

            $customer = Customer::findOrFail($customerId);
            $account = $this->getOrCreateAccount($customerId);

            // Xác định số tiền thực tế (dương = cộng, âm = trừ)
            $adjustmentAmount = $type === 'add' ? abs($amount) : -abs($amount);
            
            // Kiểm tra số dư khi trừ tiền
            if ($type === 'subtract' && (float)$account->balance < abs($amount)) {
                throw new \Exception('Số dư TK Khuyến mãi không đủ. Số dư hiện tại: ' . number_format($account->balance, 0, ',', '.') . ' VNĐ');
            }

            $balanceBefore = $account->balance;
            $balanceAfter = $balanceBefore + $adjustmentAmount;

            // Lấy thông tin admin thực hiện
            $admin = \App\Models\User::find($adminId);
            $adminName = $admin ? $admin->name : 'Admin #' . $adminId;
            $adminEmail = $admin ? $admin->email : '';

            // Tạo mô tả với thông tin admin
            $description = ($type === 'add' ? 'Cộng tiền' : 'Trừ tiền') . ' vào TK Khuyến mãi: ' . number_format(abs($amount), 0, ',', '.') . ' VNĐ';
            $description .= ' - Thực hiện bởi: ' . $adminName;
            if ($adminEmail) {
                $description .= ' (' . $adminEmail . ')';
            }
            if ($reason) {
                $description .= ' - Lý do: ' . $reason;
            }

            // Tạo giao dịch điều chỉnh
            $transaction = PromotionalAccountTransaction::create([
                'customer_id' => $customerId,
                'transaction_code' => PromotionalAccountTransaction::generateTransactionCode(),
                'type' => $type === 'add' ? 'bonus' : 'payment',
                'amount' => abs($amount),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => $description,
                'approved_by' => $adminId,
                'approved_at' => now(),
                'admin_note' => $reason
            ]);

            // Cập nhật tài khoản khuyến mãi
            if ($type === 'add') {
                $account->update([
                    'balance' => $balanceAfter,
                    'total_bonus' => (float)$account->total_bonus + abs($amount)
                ]);
            } else {
                // Trừ tiền: cập nhật balance và total_spent
                $account->update([
                    'balance' => $balanceAfter,
                    'total_spent' => (float)$account->total_spent + abs($amount)
                ]);
            }

            DB::commit();

            Log::info('Promotional account balance adjusted', [
                'customer_id' => $customerId,
                'admin_id' => $adminId,
                'type' => $type,
                'amount' => abs($amount),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'transaction_code' => $transaction->transaction_code,
                'reason' => $reason
            ]);

            return [
                'success' => true,
                'transaction' => $transaction,
                'account' => $account->fresh(),
                'message' => ($type === 'add' ? 'Cộng' : 'Trừ') . ' tiền thành công'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Promotional account balance adjustment failed: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'admin_id' => $adminId,
                'type' => $type,
                'amount' => $amount,
                'reason' => $reason
            ]);

            return [
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ];
        }
    }
}
