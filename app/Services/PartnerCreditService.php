<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\TokenWallet;
use App\Models\TokenTransaction;
use App\Models\PartnerMonthlyCredit;
use App\Models\CustomerCatalogue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PartnerCreditService
{
    const DEFAULT_MONTHLY_AMOUNT = 20000000; // 20 triệu VNĐ

    /**
     * Lấy danh sách tài khoản đối tác
     */
    public function getPartnerAccounts()
    {
        $partnerCatalogue = CustomerCatalogue::where(function($query) {
            $query->where('name', 'TK Đối Tác')
                  ->orWhere('name', 'Đối Tác')
                  ->orWhere('name', 'Partner');
        })->first();

        if (!$partnerCatalogue) {
            return collect();
        }

        return Customer::where('customer_catalogue_id', $partnerCatalogue->id)
            ->where('publish', 2) // Chỉ lấy tài khoản đang hoạt động
            ->with(['token_wallet'])
            ->get();
    }

    /**
     * Cộng tiền hàng tháng cho tất cả đối tác
     */
    public function creditAllPartners($year = null, $month = null, $amount = null, $dryRun = false)
    {
        $year = $year ?? date('Y');
        $month = $month ?? date('n');
        $amount = $amount ?? self::DEFAULT_MONTHLY_AMOUNT;

        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'total_amount' => 0,
            'details' => []
        ];

        $partnerIds = PartnerMonthlyCredit::getUncreditedPartners($year, $month);

        if ($partnerIds->isEmpty()) {
            return $results;
        }

        foreach ($partnerIds as $customerId) {
            $customer = Customer::find($customerId);
            if (!$customer) {
                $results['failed']++;
                $results['details'][] = [
                    'customer_id' => $customerId,
                    'status' => 'failed',
                    'error' => 'Customer not found'
                ];
                continue;
            }

            if ($dryRun) {
                $results['success']++;
                $results['total_amount'] += $amount;
                $results['details'][] = [
                    'customer_id' => $customerId,
                    'customer_name' => $customer->name,
                    'status' => 'dry_run',
                    'amount' => $amount
                ];
            } else {
                $result = $this->creditSinglePartner($customer, $amount, $year, $month);
                if ($result['success']) {
                    $results['success']++;
                    $results['total_amount'] += $amount;
                } else {
                    $results['failed']++;
                }
                $results['details'][] = $result;
            }
        }

        return $results;
    }

    /**
     * Cộng tiền cho một đối tác cụ thể
     */
    public function creditSinglePartner($customer, $amount, $year, $month)
    {
        try {
            // Kiểm tra đã cộng tiền chưa
            if (PartnerMonthlyCredit::hasBeenCreditedThisMonth($customer->id, $year, $month)) {
                return [
                    'success' => false,
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'status' => 'skipped',
                    'error' => 'Already credited this month'
                ];
            }

            DB::beginTransaction();

            // Tìm hoặc tạo TokenWallet
            $wallet = TokenWallet::where('customer_id', $customer->id)
                                ->where('is_deleted', false)
                                ->first();
            
            if (!$wallet) {
                $wallet = TokenWallet::create([
                    'customer_id' => $customer->id,
                    'balance' => 0,
                    'total_deposited' => 0,
                    'total_spent' => 0,
                    'total_bonus' => 0,
                ]);
            }

            $balanceBefore = $wallet->balance;
            $balanceAfter = $balanceBefore + $amount;

            // Cập nhật wallet
            $wallet->update([
                'balance' => $balanceAfter,
                'total_deposited' => $wallet->total_deposited + $amount,
                'total_bonus' => $wallet->total_bonus + $amount,
            ]);

            // Tạo transaction record
            TokenTransaction::create([
                'customer_id' => $customer->id,
                'type' => 'partner_monthly_credit',
                'amount' => $amount,
                'status' => 'completed',
                'description' => "Cộng tiền hàng tháng đối tác - {$month}/{$year}",
                'reference_type' => 'partner_monthly_credit',
                'reference_id' => null,
                'admin_note' => "Tự động cộng tiền hàng tháng cho đối tác",
            ]);

            // Tạo record lịch sử cộng tiền
            PartnerMonthlyCredit::create([
                'customer_id' => $customer->id,
                'year' => $year,
                'month' => $month,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'credited_at' => now(),
                'status' => 'completed',
                'notes' => "Tự động cộng tiền hàng tháng",
            ]);

            DB::commit();

            Log::info('Partner monthly credit successful', [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'amount' => $amount,
                'year' => $year,
                'month' => $month,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
            ]);

            return [
                'success' => true,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'status' => 'success',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Partner monthly credit failed', [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'amount' => $amount,
                'year' => $year,
                'month' => $month,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'status' => 'failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Lấy lịch sử cộng tiền của một đối tác
     */
    public function getPartnerCreditHistory($customerId, $limit = 12)
    {
        return PartnerMonthlyCredit::where('customer_id', $customerId)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Lấy thống kê cộng tiền theo tháng/năm
     */
    public function getCreditStatistics($year = null, $month = null)
    {
        $query = PartnerMonthlyCredit::where('status', 'completed');

        if ($year) {
            $query->where('year', $year);
        }
        if ($month) {
            $query->where('month', $month);
        }

        $credits = $query->get();

        return [
            'total_partners' => $credits->count(),
            'total_amount' => $credits->sum('amount'),
            'average_amount' => $credits->avg('amount'),
            'credits_by_month' => $credits->groupBy(['year', 'month']),
        ];
    }

    /**
     * Kiểm tra xem có đối tác nào cần cộng tiền không
     */
    public function hasUncreditedPartners($year = null, $month = null)
    {
        $uncreditedIds = PartnerMonthlyCredit::getUncreditedPartners($year, $month);
        return !$uncreditedIds->isEmpty();
    }
}