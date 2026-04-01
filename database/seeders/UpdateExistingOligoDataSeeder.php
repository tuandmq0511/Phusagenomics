<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OligoSequence;
use Illuminate\Support\Facades\Log;

class UpdateExistingOligoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Log::info('Starting update of existing oligo sequences data...');
        
        // Lấy tất cả oligo sequences có order_id (đã được đặt hàng)
        $oligoSequences = OligoSequence::whereNotNull('order_id')->get();
        
        Log::info('Found ' . $oligoSequences->count() . ' oligo sequences with orders');
        
        $updatedCount = 0;
        
        foreach ($oligoSequences as $sequence) {
            $needsUpdate = false;
            $updateData = [];
            
            // Kiểm tra và cập nhật sequence_with_s nếu chưa có
            if (empty($sequence->sequence_with_s) && !empty($sequence->sequence)) {
                $updateData['sequence_with_s'] = $sequence->sequence;
                $needsUpdate = true;
            }
            
            // Kiểm tra và cập nhật od nếu chưa có
            if (empty($sequence->od)) {
                $updateData['od'] = '3+'; // Default value
                $needsUpdate = true;
            }
            
            // Kiểm tra và cập nhật customization nếu chưa có
            if (empty($sequence->customization)) {
                $updateData['customization'] = '100'; // Default value
                $needsUpdate = true;
            }
            
            // Kiểm tra và cập nhật base_price nếu chưa có
            if (empty($sequence->base_price) && $sequence->unit_price && $sequence->length) {
                $updateData['base_price'] = $sequence->unit_price * $sequence->length;
                $needsUpdate = true;
            }
            
            // Kiểm tra và cập nhật sequence_price nếu chưa có
            if (empty($sequence->sequence_price) && $sequence->unit_price && $sequence->length) {
                $updateData['sequence_price'] = $sequence->unit_price * $sequence->length;
                $needsUpdate = true;
            }
            
            // Kiểm tra và cập nhật product_type nếu chưa có
            if (empty($sequence->product_type) && !empty($sequence->oligo_type)) {
                $updateData['product_type'] = OligoSequence::mapOligoTypeToProductType($sequence->oligo_type);
                $needsUpdate = true;
            }
            
            // Cập nhật nếu cần thiết
            if ($needsUpdate) {
                try {
                    $sequence->update($updateData);
                    $updatedCount++;
                    
                    Log::info('Updated oligo sequence ID: ' . $sequence->id, $updateData);
                } catch (\Exception $e) {
                    Log::error('Failed to update oligo sequence ID: ' . $sequence->id . ' - ' . $e->getMessage());
                }
            }
        }
        
        Log::info('Completed updating oligo sequences. Updated: ' . $updatedCount . ' sequences');
    }
}
