<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class PartnerCreditSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'setting_key',
        'setting_value',
        'description',
        'setting_type',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $table = 'partner_credit_settings';

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Lấy giá trị cấu hình theo key
     */
    public static function getSetting($key, $default = null)
    {
        $setting = self::where('setting_key', $key)
            ->where('is_active', true)
            ->first();

        if (!$setting) {
            return $default;
        }

        // Convert value based on type
        switch ($setting->setting_type) {
            case 'number':
                return (float) $setting->setting_value;
            case 'boolean':
                return filter_var($setting->setting_value, FILTER_VALIDATE_BOOLEAN);
            case 'json':
                return json_decode($setting->setting_value, true);
            default:
                return $setting->setting_value;
        }
    }

    /**
     * Cập nhật hoặc tạo cấu hình
     */
    public static function setSetting($key, $value, $description = null, $type = 'string', $userId = null)
    {
        $setting = self::where('setting_key', $key)->first();

        if (!$setting) {
            $setting = new self();
            $setting->setting_key = $key;
            $setting->created_by = $userId;
        }

        $setting->setting_value = is_array($value) ? json_encode($value) : (string) $value;
        $setting->description = $description ?? $setting->description;
        $setting->setting_type = $type;
        $setting->updated_by = $userId;
        $setting->is_active = true;
        $setting->save();

        return $setting;
    }

    /**
     * Lấy tất cả cấu hình dạng key-value
     */
    public static function getAllSettings()
    {
        $settings = self::where('is_active', true)->get();
        $result = [];

        foreach ($settings as $setting) {
            $result[$setting->setting_key] = self::getSetting($setting->setting_key);
        }

        return $result;
    }

    /**
     * Lấy cấu hình số tiền cộng hàng tháng
     */
    public static function getMonthlyCreditAmount()
    {
        return self::getSetting('partner_monthly_credit_amount', 20000000);
    }

    /**
     * Lấy cấu hình bật/tắt chức năng cộng tiền
     */
    public static function isCreditEnabled()
    {
        return self::getSetting('partner_credit_enabled', true);
    }

    /**
     * Lấy ngày cộng tiền
     */
    public static function getCreditDay()
    {
        return (int) self::getSetting('partner_credit_day', 1);
    }

    /**
     * Lấy giờ cộng tiền
     */
    public static function getCreditTime()
    {
        return self::getSetting('partner_credit_time', '09:00');
    }
}