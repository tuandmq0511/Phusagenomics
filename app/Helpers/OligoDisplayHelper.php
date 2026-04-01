<?php

namespace App\Helpers;

class OligoDisplayHelper
{
    /**
     * Standardize oligo form display across all views
     */
    public static function formatOligoForm($oligoForm)
    {
        // Handle both Vietnamese and English values
        $form = strtolower(trim((string)($oligoForm ?? '')));
        
        switch ($form) {
            case 'solution':
            case 'dung dịch':
                return 'Dung dịch';
            case 'dry':
            case 'khô':
                return 'Khô';
            case 'custom':
            case 'tùy chỉnh':
                return 'Tùy chỉnh';
            default:
                return 'Dung dịch'; // Default fallback
        }
    }

    /**
     * Standardize customization display across all views
     */
    public static function formatCustomization($customization, $purity = null, $outputAmount = null)
    {
        // Priority: customization > purity > outputAmount > default
        $value = $customization ?? $purity ?? $outputAmount ?? 'Không';
        
        // Handle empty or default values
        if (!$value || $value === 'Không' || $value === 'No' || $value === '0' || $value === '') {
            return 'Không';
        }
        
        // Convert to string and trim
        $value = trim((string)$value);
        
        // If value is already formatted as "Có (value)", extract only the value
        if (preg_match('/^Có\s*\((.+)\)$/', $value, $matches)) {
            return $matches[1];
        }
        
        // Handle special cases that should show as "Không"
        if (in_array(strtolower($value), ['có', 'yes', 'true', '1'])) {
            return 'Không';
        }
        
        // Return the actual value
        return $value;
    }

    /**
     * Standardize OD display across all views
     */
    public static function formatOD($od)
    {
        if (!$od || $od === 'N/A') {
            return '3+'; // Default
        }
        return $od;
    }

    /**
     * Standardize oligo type display (clean concatenated values)
     */
    public static function formatOligoType($oligoType)
    {
        if (!$oligoType) {
            return $oligoType;
        }
        
        // If oligo_type contains comma, take only the first part
        if (strpos($oligoType, ',') !== false) {
            return trim(explode(',', $oligoType)[0]);
        }
        
        return $oligoType;
    }

    /**
     * Standardize price display
     */
    public static function formatPrice($price)
    {
        return number_format((float)$price, 0, '.', ',');
    }

    /**
     * Get complete formatted oligo data for consistent display
     */
    public static function formatOligoSequence($sequence)
    {
        if (!is_array($sequence)) {
            $sequence = (array)$sequence;
        }
        // Tính toán giá trị fallback cho các trường bị thiếu
        $length = (int)($sequence['length'] ?? 0);
        $unitPrice = (float)($sequence['unit_price'] ?? $sequence['unitPrice'] ?? 0);
        $basePrice = (float)($sequence['base_price'] ?? $sequence['basePrice'] ?? ($unitPrice * $length));
        $sequencePrice = (float)($sequence['sequence_price'] ?? $sequence['sequencePrice'] ?? ($unitPrice * $length));
        $modifiedPrice = (float)($sequence['modified_price'] ?? $sequence['modifiedPrice'] ?? 0);
        $surcharge = (float)($sequence['surcharge'] ?? 0);
        $dryFormSurcharge = (float)($sequence['dry_form_surcharge'] ?? $sequence['dryFormSurcharge'] ?? 0);
        $itemSurcharge = (float)($sequence['item_surcharge'] ?? $sequence['itemSurcharge'] ?? 0);
        // Dùng total_price nếu được cung cấp (kể cả khi = 0 là giá hợp lệ).
        // Chỉ tính lại khi trường total_price/totalPrice không tồn tại trong input.
        $hasInputTotal = array_key_exists('total_price', $sequence) || array_key_exists('totalPrice', $sequence);
        $inputTotalPrice = (float)($sequence['total_price'] ?? $sequence['totalPrice'] ?? 0);
        $calculatedTotalPrice = $basePrice + $modifiedPrice + $surcharge + $dryFormSurcharge + $itemSurcharge;
        $totalPrice = $hasInputTotal ? $inputTotalPrice : ($calculatedTotalPrice ?: $inputTotalPrice);
        
        return [
            // Basic info
            'id' => $sequence['id'] ?? $sequence['oligo_sequence_id'] ?? null,
            'name' => $sequence['name'] ?? 'Oligo',
            'sequence' => $sequence['sequence'] ?? 'N/A',
            'sequenceWithS' => $sequence['sequence_with_s'] ?? $sequence['sequenceWithS'] ?? $sequence['sequence'],
            'sequence_with_s' => $sequence['sequence_with_s'] ?? $sequence['sequenceWithS'] ?? $sequence['sequence'],
            'length' => $length,
            
            // Type and form
            'oligoType' => self::formatOligoType($sequence['oligo_type'] ?? $sequence['oligoType'] ?? 'Premium'),
            'oligoForm' => self::formatOligoForm($sequence['oligo_form'] ?? $sequence['oligoForm'] ?? 'solution'),
            
            // Specifications
            'od' => self::formatOD($sequence['od'] ?? '3+'),
            'purity' => $sequence['purity'] ?? '3+',
            'yield' => $sequence['yield'] ?? '100%',
            'tat' => $sequence['tat'] ?? '48h',
            'customization' => self::formatCustomization(
                $sequence['customization'] ?? null,
                $sequence['purity'] ?? null,
                $sequence['output_amount'] ?? $sequence['outputAmount'] ?? null
            ),
            
            // Modifications (Endo-Exo & Taqman Probe)
            'modified5prime' => $sequence['five_prime_mod'] ?? $sequence['modified5prime'] ?? null,
            'modified3prime' => $sequence['three_prime_mod'] ?? $sequence['modified3prime'] ?? null,
            'five_prime_mod' => $sequence['five_prime_mod'] ?? $sequence['modified5prime'] ?? null,
            'three_prime_mod' => $sequence['three_prime_mod'] ?? $sequence['modified3prime'] ?? null,
            'probe' => $sequence['probe'] ?? null,
            'fluorescent_range' => $sequence['fluorescent_range'] ?? $sequence['fluorescentRange'] ?? null,
            'quenching_range' => $sequence['quenching_range'] ?? $sequence['quenchingRange'] ?? null,
            'output_amount' => $sequence['output_amount'] ?? $sequence['outputAmount'] ?? null,
            's_count' => (int)($sequence['s_count'] ?? $sequence['sCount'] ?? 0),
            'sCount' => (int)($sequence['s_count'] ?? $sequence['sCount'] ?? 0),
            
            // Pricing - với fallback calculations
            'unitPrice' => $unitPrice,
            'unit_price' => $unitPrice,
            'surcharge' => $surcharge,
            'dry_form_surcharge' => $dryFormSurcharge,
            'item_surcharge' => $itemSurcharge,
            'totalPrice' => $totalPrice,
            'total_price' => $totalPrice,
            'basePrice' => $basePrice,
            'base_price' => $basePrice,
            'sequencePrice' => $sequencePrice,
            'sequence_price' => $sequencePrice,
            'modifiedPrice' => $modifiedPrice,
            'modified_price' => $modifiedPrice,
            
            // Metadata
            'created_at' => $sequence['created_at'] ?? now()->format('d/m/Y H:i'),
            
            // Position (for Genomic Plate)
            'position' => $sequence['position'] ?? null,
        ];
    }

    /**
     * Validate data consistency between different views
     */
    public static function validateConsistency($previewData, $cartData, $adminData = null)
    {
        $criticalFields = ['name', 'sequence', 'length', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType'];
        $issues = [];
        
        foreach ($criticalFields as $field) {
            $previewValue = $previewData[$field] ?? null;
            $cartValue = $cartData[$field] ?? null;
            $adminValue = $adminData[$field] ?? null;
            
            // Compare preview vs cart
            if ($previewValue !== $cartValue) {
                $issues[] = "Preview vs Cart mismatch in '{$field}': {$previewValue} ≠ {$cartValue}";
            }
            
            // Compare cart vs admin (if admin data available)
            if ($adminData && $cartValue !== $adminValue) {
                $issues[] = "Cart vs Admin mismatch in '{$field}': {$cartValue} ≠ {$adminValue}";
            }
        }
        
        return [
            'isConsistent' => empty($issues),
            'issues' => $issues,
            'score' => empty($issues) ? 100 : round((count($criticalFields) - count($issues)) / count($criticalFields) * 100)
        ];
    }

    /**
     * Debug method to log data transformation
     */
    public static function debugDataTransformation($originalData, $transformedData, $context = '')
    {
        \Illuminate\Support\Facades\Log::info("OligoDisplayHelper Debug - {$context}", [
            'original' => $originalData,
            'transformed' => $transformedData,
            'oligoForm_original' => $originalData['oligo_form'] ?? $originalData['oligoForm'] ?? 'N/A',
            'oligoForm_transformed' => $transformedData['oligoForm'] ?? 'N/A',
            'customization_original' => $originalData['customization'] ?? 'N/A',
            'customization_transformed' => $transformedData['customization'] ?? 'N/A',
        ]);
    }
}


