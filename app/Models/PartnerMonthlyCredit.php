<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerMonthlyCredit extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'year',
        'month',
        'amount',
        'balance_before',
        'balance_after',
        'credited_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'credited_at' => 'datetime',
    ];

    protected $table = 'partner_monthly_credits';

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Kiểm tra xem đối tác đã được cộng tiền trong tháng này chưa
     */
    public static function hasBeenCreditedThisMonth($customerId, $year = null, $month = null)
    {
        $year = $year ?? date('Y');
        $month = $month ?? date('n');

        return self::where('customer_id', $customerId)
            ->where('year', $year)
            ->where('month', $month)
            ->where('status', 'completed')
            ->exists();
    }

    /**
     * Lấy danh sách đối tác chưa được cộng tiền trong tháng này
     */
    public static function getUncreditedPartners($year = null, $month = null)
    {
        $year = $year ?? date('Y');
        $month = $month ?? date('n');

        // Lấy danh sách khách hàng đối tác (TK Đối Tác)
        $partnerCatalogueId = CustomerCatalogue::where('name', 'TK Đối Tác')
            ->orWhere('name', 'Đối Tác')
            ->orWhere('name', 'Partner')
            ->first()?->id;

        if (!$partnerCatalogueId) {
            return collect();
        }

        $partnerIds = Customer::where('customer_catalogue_id', $partnerCatalogueId)
            ->where('publish', 2) // Chỉ lấy tài khoản đang hoạt động
            ->pluck('id');

        // Lấy danh sách đã được cộng tiền trong tháng này
        $creditedIds = self::whereIn('customer_id', $partnerIds)
            ->where('year', $year)
            ->where('month', $month)
            ->where('status', 'completed')
            ->pluck('customer_id');

        // Trả về danh sách chưa được cộng tiền
        return $partnerIds->diff($creditedIds);
    }
}