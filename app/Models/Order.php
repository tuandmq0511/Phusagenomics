<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\QueryScopes;

class Order extends Model
{
    use HasFactory, SoftDeletes, QueryScopes;

    protected $fillable = [
        'code',
        'fullname',
        'phone',
        'email',
        'company',
        'customer_type',
        'province_id',
        'district_id',
        'ward_id',
        'address',
        'description',
        'po_code',
        'po_codes',
        'promotion',
        'cart',
        'customer_id',
        'guest_cookie',
        'method',
        'vat_invoice',
        'tax_company_name',
        'tax_code',
        'tax_address',
        'vat_invoice_deadline',
        'debt_payment_deadline',
        'confirm',
        'payment',
        'delivery',
        'shipping',
        'vat_amount',
        'vat_rate',
        'delivery_type',
        'shipping_company',
        'tracking_code',
        'shipping_note',
        'shipping_updated_at',
        'document_link',
        'invoice_number',
        'notes',
        'payment_confirmed_at',
        'payment_method_detail',
        'transaction_id',
        'paid_amount',
    ];

    protected $casts = [
        'cart' => 'json',
        'promotion' => 'json',
        'po_codes' => 'json',
        'vat_invoice' => 'boolean',
        'vat_invoice_deadline' => 'datetime',
        'payment_confirmed_at' => 'datetime',
        'debt_payment_deadline' => 'datetime',
        'shipping_updated_at' => 'datetime',
        'notes' => 'json'
    ];

    protected $table = 'orders';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Loại bỏ các thuộc tính ảo trước khi lưu
        static::saving(function ($order) {
            // Unset các thuộc tính ảo không phải là cột trong database
            $virtualAttributes = ['ward_name', 'district_name', 'province_name'];
            foreach ($virtualAttributes as $attr) {
                if (isset($order->attributes[$attr]) || isset($order->$attr)) {
                    unset($order->attributes[$attr]);
                    if (isset($order->$attr)) {
                        unset($order->$attr);
                    }
                }
            }
        });
    }

    public function products(){
        return $this->belongsToMany(Product::class, 'order_product' , 'order_id', 'product_id')
        ->withPivot(
            'id',
            'uuid',
            'name',
            'qty',
            'price',
            'priceOriginal',
            'option',
        )
        ->withCasts([
            'option' => 'json',
        ]);
    }

    public function order_payments(){
        return $this->hasMany(OrderPayment::class, 'order_id', 'id');
    }

    public function provinces(){
        return $this->hasMany(Province::class, 'code', 'province_id');
    }

    public function customer(){
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function productions(){
        return $this->hasMany(Production::class, 'order_id', 'id');
    }

    public function distribution(){
        return $this->belongsTo(\App\Models\Distribution::class, 'distribution_id_virtual', 'id');
    }

    /**
     * Lấy email người đặt hàng (payer email)
     * Ưu tiên email từ notes[payment_info][email] nếu có different_shipping_address
     * Nếu không, dùng order->email
     * 
     * @return string
     */
    public function getPayerEmail()
    {
        $notes = is_array($this->notes) ? $this->notes : (is_string($this->notes) ? json_decode($this->notes, true) : []);
        $hasDiff = isset($notes['different_shipping_address']) && $notes['different_shipping_address'];
        
        if ($hasDiff && isset($notes['payment_info']['email']) && !empty($notes['payment_info']['email'])) {
            return $notes['payment_info']['email'];
        }
        
        return $this->email;
    }

}
