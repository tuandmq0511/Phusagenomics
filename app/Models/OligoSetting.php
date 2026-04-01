<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OligoSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_type',
        'code_chars',
        'name_min',
        'name_max',
        'items',
        'extras',
        'fee_list',
        'dry_form_surcharge',
        'packaging_fee',
        'packaging_fee_threshold',
    ];

    protected $casts = [
        'items' => 'array',
        'extras' => 'array',
        'fee_list' => 'array',
        'name_min' => 'integer',
        'name_max' => 'integer',
        'dry_form_surcharge' => 'integer',
        'packaging_fee' => 'integer',
        'packaging_fee_threshold' => 'integer',
    ];

    /**
     * Get setting by product type
     */
    public static function getByProductType($productType)
    {
        return self::where('product_type', $productType)->first();
    }

    /**
     * Get all available product types
     */
    public static function getAvailableProductTypes()
    {
        return self::distinct()->pluck('product_type')->toArray();
    }

    /**
     * Get pricing for specific oligo type and length
     */
    public function getPricingForLength($oligoType, $length)
    {
        if (!is_array($this->items)) {
            return null;
        }

        foreach ($this->items as $item) {
            if (isset($item['code']) && $item['code'] === $oligoType &&
                isset($item['min']) && isset($item['max']) &&
                $length >= $item['min'] && $length <= $item['max']) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Get modifications for this setting
     */
    public function getModifications()
    {
        if (!is_array($this->extras)) {
            return [];
        }

        $modifications = [];
        
        // Get inline modifications
        if (isset($this->extras['modifications']) && is_array($this->extras['modifications'])) {
            $modifications['inline'] = $this->extras['modifications'];
        }

        // Get 5' modifications
        if (isset($this->extras['mod5']) && is_array($this->extras['mod5'])) {
            $modifications['mod5'] = $this->extras['mod5'];
        }

        // Get 3' modifications
        if (isset($this->extras['mod3']) && is_array($this->extras['mod3'])) {
            $modifications['mod3'] = $this->extras['mod3'];
        }

        // Get fluorescence list
        if (isset($this->extras['fee_list']) && is_array($this->extras['fee_list'])) {
            $modifications['fluorescence'] = $this->extras['fee_list'];
        }

        return $modifications;
    }

    /**
     * Get sequence length constraints
     */
    public function getSequenceLengthConstraints()
    {
        if (!is_array($this->items) || empty($this->items)) {
            throw new \Exception("Không có cấu hình items cho product type: {$this->product_type}");
        }

        $min = null;
        $max = null;

        foreach ($this->items as $item) {
            if (isset($item['min']) && isset($item['max'])) {
                if ($min === null || $item['min'] < $min) {
                    $min = $item['min'];
                }
                if ($max === null || $item['max'] > $max) {
                    $max = $item['max'];
                }
            }
        }

        if ($min === null || $max === null) {
            throw new \Exception("Không thể xác định sequence length constraints cho product type: {$this->product_type}");
        }

        return [
            'min' => $min,
            'max' => $max
        ];
    }

}


