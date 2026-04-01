<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Exception;

class OligoSequence extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'sequence',
        'sequence_with_s',
        'position',
        'length',
        'oligo_type',
        'oligo_form',
        'probe',
        'fluorescent_range',
        'quenching_range',
        'output_amount',
        'unit_price',
        'surcharge',
        'dry_form_surcharge',
        'item_surcharge',
        'total_price',
        'purity',
        'yield',
        'tat',
        'five_prime_mod',
        'three_prime_mod',
        's_count',
        'od',
        'customization',
        'base_price',
        'sequence_price',
        'modified_price',
        'product_type',
        'session_id',
        'product_id',
        'user_id',
        'order_id',
        'status'
    ];

    protected $casts = [
        'unit_price' => 'integer',
        'surcharge' => 'integer',
        'total_price' => 'integer',
        'base_price' => 'integer',
        'sequence_price' => 'integer',
        'modified_price' => 'integer',
        'length' => 'integer',
        's_count' => 'integer'
    ];

    /**
     * Get the product that owns the oligo sequence
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user that owns the oligo sequence
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the order that contains the oligo sequence
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Validate DNA sequence
     */
    public static function validateSequence($sequence)
    {
        // Check for null or empty sequence
        if (!$sequence || $sequence === '') {
            return false;
        }
        
        // Remove modifications before validation (like frontend does)
        $cleanSequence = preg_replace('/\[[^\]]+\]|\([^)]+\)/', '', $sequence);
        
        // Hỗ trợ các ký tự đặc biệt: Y (C/T), R (A/G), W (A/T), S (G/C), K (T/G), M (C/A), D (A/G/T), V (A/C/G), H (A/C/T), B (C/G/T), X/N (bất kỳ base nào)
        return preg_match('/^[ATCGYRWSKMDVHBNX]+$/i', strtoupper($cleanSequence)) === 1;
    }

    /**
     * Calculate sequence length (including modifications)
     */
    public static function calculateLength($sequence)
    {
        if (!$sequence) {
            throw new \Exception('Sequence không được để trống');
        }
        return strlen(strtoupper($sequence));
    }

    /**
     * Calculate actual sequence length (excluding modifications, like frontend)
     */
    public static function calculateActualLength($sequence)
    {
        if (!$sequence) {
            throw new \Exception('Sequence không được để trống');
        }
        
        // Remove modification brackets and parentheses before calculating length
        $sequenceWithoutModifications = preg_replace('/\[[^\]]+\]|\([^)]+\)/', '', $sequence);
        
        if (empty($sequenceWithoutModifications)) {
            throw new \Exception('Sequence không hợp lệ sau khi loại bỏ modifications');
        }
        
        return strlen($sequenceWithoutModifications);
    }

    /**
     * Map oligo type to product type - Get from database
     */
    public static function mapOligoTypeToProductType($oligoType)
    {
        // Get all oligo settings and find matching product type
        $settings = \App\Models\OligoSetting::all();
        
        foreach ($settings as $setting) {
            if (is_array($setting->items)) {
                foreach ($setting->items as $item) {
                    if (isset($item['code']) && $item['code'] === $oligoType) {
                        return $setting->product_type;
                    }
                }
            }
        }
        
        // If no match found, throw exception instead of fallback
        throw new \Exception("Không tìm thấy product type cho oligo type: {$oligoType}. Vui lòng kiểm tra cấu hình admin.");
    }

    /**
     * Get oligo specifications - Lấy từ database
     */
    public static function getSpecifications($oligoType)
    {
        try {
            $productType = self::mapOligoTypeToProductType($oligoType);
            if (!$productType) {
                throw new \Exception('Không thể xác định product type cho: ' . $oligoType);
            }
            
            $setting = OligoSetting::getByProductType($productType);
            if (!$setting) {
                throw new \Exception('Không thể lấy cấu hình từ database cho: ' . $oligoType);
            }
            
            // Use OligoSetting method to get pricing
            $pricingInfo = $setting->getPricingForLength($oligoType, 0); // Length 0 to get general info
            
            if ($pricingInfo) {
                return [
                    'base_range' => isset($pricingInfo['min']) && isset($pricingInfo['max']) ? ($pricingInfo['min'] . '-' . $pricingInfo['max']) : null,
                    'od' => $pricingInfo['od'] ?? null,
                    'purity' => $pricingInfo['purity'] ?? null,
                    'yield' => $pricingInfo['yield'] ?? null,
                    'tat' => $pricingInfo['tat'] ?? null,
                ];
            }
            
            throw new \Exception('Không tìm thấy cấu hình cho loại oligo: ' . $oligoType);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error getting oligo specifications: ' . $e->getMessage());
            throw new \Exception('Không thể lấy thông số oligo. Vui lòng kiểm tra cấu hình admin.');
        }
    }
    
    /**
     * Get oligo specifications - No fallback, must have valid database config
     */
    public static function getSpecificationsSafe($oligoType)
    {
        return self::getSpecifications($oligoType);
    }

    /**
     * Calculate pricing based on oligo type and form - Lấy từ database
     */
    public static function calculatePricing($sequence, $oligoType, $oligoForm)
    {
        $length = self::calculateLength($sequence);
        
        try {
            // Xác định product type từ oligo type
            $productType = self::mapOligoTypeToProductType($oligoType);
            
            // Lấy setting từ database using improved method
            $setting = OligoSetting::getByProductType($productType);
            if (!$setting) {
                throw new \Exception("Không tìm thấy cấu hình cho product type: {$productType}");
            }
            
            // Use OligoSetting method to get pricing info
            $pricingInfo = $setting->getPricingForLength($oligoType, $length);
            
            if (!$pricingInfo) {
                throw new \Exception("Không tìm thấy cấu hình giá cho độ dài {$length} bases của {$oligoType}");
            }
            
            $unitPrice = $pricingInfo['unit_price'] ?? null;
            $surcharge = $pricingInfo['surcharge'] ?? 0;
            
            if ($unitPrice === null) {
                throw new \Exception("Unit price không được định nghĩa cho {$oligoType}");
            }
            
            // Tính phụ phí dạng khô
            $dryFormSurcharge = 0;
            if ($oligoForm === 'dry' && $setting->dry_form_surcharge) {
                $dryFormSurcharge = (int) $setting->dry_form_surcharge;
            }
            
            $totalPrice = ($unitPrice * $length) + $surcharge + $dryFormSurcharge;
            
            return [
                'unit_price' => $unitPrice,
                'surcharge' => $surcharge + $dryFormSurcharge,
                'total_price' => $totalPrice,
                'base_price' => $unitPrice * $length,
                'dry_form_surcharge' => $dryFormSurcharge,
                'item_surcharge' => $surcharge
            ];
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('OligoSequence::calculatePricing error', [
                'oligo_type' => $oligoType,
                'length' => $length,
                'error' => $e->getMessage()
            ]);
            
            throw new \Exception("Không thể tính giá cho {$oligoType}: " . $e->getMessage());
        }
    }

    /**
     * Determine oligo info by length - Required by API controller
     */
    public static function determineOligoInfoByLength($length, $productType = 'premium')
    {
        $setting = OligoSetting::getByProductType($productType);
        
        if (!$setting) {
            throw new \Exception("Không tìm thấy cấu hình cho product type: {$productType}");
        }

        if (!is_array($setting->items) || empty($setting->items)) {
            throw new \Exception("Cấu hình product type {$productType} không có items hợp lệ");
        }

        // Tìm item phù hợp với độ dài
        foreach ($setting->items as $item) {
            if (isset($item['min']) && isset($item['max']) && 
                $length >= $item['min'] && $length <= $item['max']) {
                return [
                    'oligo_type' => $item['code'] ?? $item['label'] ?? null,
                    'unit_price' => $item['unit_price'] ?? null,
                    'od' => $item['od'] ?? null,
                    'purity' => $item['purity'] ?? null,
                    'yield' => $item['yield'] ?? null,
                    'tat' => $item['tat'] ?? null,
                    'min_length' => $item['min'],
                    'max_length' => $item['max'],
                    'surcharge' => $item['surcharge'] ?? 0
                ];
            }
        }
        
        throw new \Exception("Không tìm thấy oligo type phù hợp cho độ dài {$length} trong product type {$productType}");
    }

    /**
     * Get all available oligo types for a product type
     */
    public static function getAvailableOligoTypes($productType)
    {
        $setting = OligoSetting::getByProductType($productType);
        
        if (!$setting) {
            throw new \Exception("Không tìm thấy cấu hình cho product type: {$productType}");
        }
        
        if (!is_array($setting->items)) {
            throw new \Exception("Cấu hình items không hợp lệ cho product type: {$productType}");
        }
        
        $oligoTypes = [];
        foreach ($setting->items as $item) {
            if (!empty($item['code']) || !empty($item['label'])) {
                $oligoTypes[] = [
                    'code' => $item['code'] ?? $item['label'],
                    'label' => $item['label'] ?? $item['code'],
                    'min_length' => $item['min'] ?? 0,
                    'max_length' => $item['max'] ?? 0,
                    'unit_price' => $item['unit_price'] ?? 0
                ];
            }
        }
        
        return $oligoTypes;
    }

    /**
     * Validate oligo type and length compatibility
     */
    public static function validateOligoTypeAndLength($oligoType, $length)
    {
        $productType = self::mapOligoTypeToProductType($oligoType);
        $setting = OligoSetting::getByProductType($productType);
        
        if (!$setting) {
            throw new \Exception('Không tìm thấy cấu hình cho loại oligo này');
        }
        
        $pricingInfo = $setting->getPricingForLength($oligoType, $length);
        
        if (!$pricingInfo) {
            $constraints = $setting->getSequenceLengthConstraints();
            throw new \Exception("Độ dài {$length} không phù hợp với {$oligoType}. Độ dài cho phép: {$constraints['min']}-{$constraints['max']} bases");
        }
        
        return ['valid' => true, 'error' => null];
    }
}