<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class UpdateCustomerCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'customer:update-codes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update customer codes for existing customers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting to update customer codes to new format...');
        
        // Lấy tất cả khách hàng (cả có mã và chưa có mã)
        $customers = Customer::orderBy('id')->get();
        
        $this->info("Found {$customers->count()} customers to update");
        
        $bar = $this->output->createProgressBar($customers->count());
        $bar->start();
        
        foreach ($customers as $customer) {
            // Tạo mã mới theo format ID 5 chữ số
            $code = str_pad($customer->id, 5, '0', STR_PAD_LEFT);
            $customer->update(['code' => $code]);
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine();
        $this->info('Customer codes updated successfully!');
        $this->info('New format: 00001, 00002, 00003... (ID with 5 digits)');
        
        return Command::SUCCESS;
    }
}
