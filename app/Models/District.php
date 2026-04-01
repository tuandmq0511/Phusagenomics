<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class District
 * @deprecated Không còn sử dụng theo đơn vị hành chính mới. Hệ thống chỉ dùng Province -> Ward
 * @package App\Models
 */
class District extends Model
{
    use HasFactory;


    protected $fillable = [
        'name',
    ];

    protected $table = 'districts';
    protected $primaryKey = 'code';
    public $incrementing = false; 

    public function provinces(){
        return $this->belongsTo(Province::class, 'province_code', 'code');
    }

    public function wards()
    {
        return $this->hasMany(Ward::class, 'district_code', 'code');
    }
}
