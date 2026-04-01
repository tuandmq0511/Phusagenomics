<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\Customer;
use App\Models\Product;

class Production extends Model
{
    use HasFactory;

    protected $table = 'productions';
    protected $fillable = [
        'order_id',
        'customer_id',
        'product_id',
        'po_code',
        'quantity',
        'group',
        'product_type',
        'status',
        'branch',
        'distribution_id',
        'assigned_user_id',
        'assigned_user_type',
        'processing_started_at',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'processing_started_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function distribution()
    {
        return $this->belongsTo(Distribution::class);
    }

    /**
     * Get the user who is assigned to process this production
     */
    public function assignedUser()
    {
        if ($this->assigned_user_type === 'user') {
            return $this->belongsTo(\App\Models\User::class, 'assigned_user_id');
        } elseif ($this->assigned_user_type === 'customer') {
            return $this->belongsTo(\App\Models\Customer::class, 'assigned_user_id');
        }
        return null;
    }

    /**
     * Get processing duration in hours
     */
    public function getProcessingDurationHours()
    {
        if (!$this->processing_started_at) {
            return null;
        }
        return $this->processing_started_at->diffInHours(now());
    }

    /**
     * Get processing deadline (từ khi thêm vào Quản lý sản xuất + product deadline days + 1 day)
     * Luôn tính từ created_at (thời điểm thêm vào Quản lý sản xuất)
     * Chỉ có deadline nếu sản phẩm có điền processing_deadline_days
     */
    public function getProcessingDeadline()
    {
        // Luôn tính từ created_at (thời điểm thêm vào Quản lý sản xuất)
        if (!$this->created_at) {
            return null;
        }
        
        // Chỉ có deadline nếu sản phẩm có điền processing_deadline_days
        if (!$this->product || !$this->product->processing_deadline_days) {
            return null; // Không có deadline nếu sản phẩm không điền deadline days
        }
        
        $deadlineDays = (int) $this->product->processing_deadline_days;
        
        // Deadline = created_at + deadline_days + 1 ngày
        return $this->created_at->copy()->addDays($deadlineDays + 1);
    }

    /**
     * Check if production is overdue
     */
    public function isOverdue()
    {
        $deadline = $this->getProcessingDeadline();
        if (!$deadline) {
            return false;
        }
        return now()->greaterThan($deadline);
    }

    /**
     * Get days until deadline (negative if overdue)
     */
    public function getDaysUntilDeadline()
    {
        $deadline = $this->getProcessingDeadline();
        if (!$deadline) {
            return null;
        }
        return now()->diffInDays($deadline, false); // false = signed difference
    }

    public function scopeSearch($query, $keyword)
    {
        return $query->where(function($q) use ($keyword) {
            $q->whereExists(function($subQuery) use ($keyword) {
                $subQuery->select(DB::raw(1))
                         ->from('customers')
                         ->whereColumn('customers.id', 'productions.customer_id')
                         ->where('customers.name', 'like', "%{$keyword}%");
            })
            ->orWhereExists(function($subQuery) use ($keyword) {
                $subQuery->select(DB::raw(1))
                         ->from('product_language')
                         ->whereColumn('product_language.product_id', 'productions.product_id')
                         ->where('product_language.name', 'like', "%{$keyword}%");
            })
            ->orWhereExists(function($subQuery) use ($keyword) {
                $subQuery->select(DB::raw(1))
                         ->from('product_catalogue_language')
                         ->join('products', 'products.product_catalogue_id', '=', 'product_catalogue_language.product_catalogue_id')
                         ->whereColumn('products.id', 'productions.product_id')
                         ->where('product_catalogue_language.name', 'like', "%{$keyword}%");
            })
            ->orWhereExists(function($subQuery) use ($keyword) {
                $subQuery->select(DB::raw(1))
                         ->from('distributions')
                         ->whereColumn('distributions.id', 'productions.distribution_id')
                         ->where('distributions.name', 'like', "%{$keyword}%");
            })
            ->orWhere('po_code', 'like', "%{$keyword}%")
            ->orWhere('status', 'like', "%{$keyword}%")
            ->orWhere('branch', 'like', "%{$keyword}%")
            ->orWhere('order_id', 'like', "%{$keyword}%")
            ->orWhere('product_id', 'like', "%{$keyword}%");
        });
    }
}


