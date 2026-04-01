<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\OrderProductFile;
use Illuminate\Support\Facades\Storage;

class MigrateExcelFilesToDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:excel-files {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate Excel files from order_product.option JSON to order_product_files table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->info('🔍 Running in DRY-RUN mode (no changes will be made)');
        }
        
        $this->info('🚀 Starting migration of Excel files to database...');
        
        // Lấy tất cả order_product có excel_file_path trong option
        $orderProducts = DB::table('order_product')
            ->select('id', 'order_id', 'product_id', 'option')
            ->get();
        
        $migratedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        
        $this->info("📊 Found {$orderProducts->count()} order products to check");
        
        $progressBar = $this->output->createProgressBar($orderProducts->count());
        $progressBar->start();
        
        foreach ($orderProducts as $orderProduct) {
            $progressBar->advance();
            
            // Parse option JSON
            $option = json_decode($orderProduct->option ?? '{}', true);
            
            // Check if has excel_file_path
            $excelPath = $option['excel_file_path'] ?? $option['excel_file'] ?? $option['file_path'] ?? null;
            
            if (!$excelPath) {
                $skippedCount++;
                continue;
            }
            
            // Check if already migrated
            $existing = OrderProductFile::where('order_product_id', $orderProduct->id)
                ->where('file_type', 'excel')
                ->first();
            
            if ($existing) {
                $skippedCount++;
                continue;
            }
            
            try {
                // Check if file exists in storage
                $fileExists = Storage::disk('public')->exists($excelPath);
                $fileSize = $fileExists ? Storage::disk('public')->size($excelPath) : null;
                $fileName = $option['excel_file_name'] ?? $option['file_name'] ?? basename($excelPath);
                
                if (!$dryRun) {
                    // Create record in database
                    OrderProductFile::create([
                        'order_id' => $orderProduct->order_id,
                        'order_product_id' => $orderProduct->id,
                        'file_type' => 'excel',
                        'file_name' => $fileName,
                        'file_path' => $excelPath,
                        'file_size' => $fileSize,
                        'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'uploaded_by' => null, // Unknown for old files
                    ]);
                }
                
                $migratedCount++;
                
            } catch (\Exception $e) {
                $errorCount++;
                $this->newLine();
                $this->error("❌ Error migrating order_product #{$orderProduct->id}: {$e->getMessage()}");
            }
        }
        
        $progressBar->finish();
        $this->newLine(2);
        
        // Summary
        $this->info('✅ Migration completed!');
        $this->table(
            ['Status', 'Count'],
            [
                ['Migrated', $migratedCount],
                ['Skipped', $skippedCount],
                ['Errors', $errorCount],
                ['Total', $orderProducts->count()],
            ]
        );
        
        if ($dryRun) {
            $this->info('');
            $this->info('💡 This was a DRY-RUN. Run without --dry-run to actually migrate the data.');
        }
        
        return 0;
    }
}
