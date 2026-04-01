<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Customer;
use Carbon\Carbon;

class FixDebtDeadline extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'debt:fix-deadline';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix debt payment deadline based on customer catalogue';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking debt payment deadlines based on customer catalogues...');
        
        // Lấy tất cả đơn hàng có phương thức thanh toán là debt
        $debtOrders = Order::where('payment', 'debt')->with('customer.customer_catalogues')->get();
        
        $this->info("Found {$debtOrders->count()} debt orders");
        
        $bar = $this->output->createProgressBar($debtOrders->count());
        $bar->start();
        
        $fixedCount = 0;
        foreach ($debtOrders as $order) {
            $this->newLine();
            $this->info("Order ID: {$order->id}");
            $this->info("Customer ID: " . ($order->customer_id ?? 'NULL'));
            
            // Lấy thông tin khách hàng và nhóm khách hàng
            $debtDays = 30; // Mặc định 30 ngày
            $customerGroupName = 'Mặc định';
            
            if($order->customer_id) {
                $customer = Customer::with('customer_catalogues')->find($order->customer_id);
                if($customer && $customer->customer_catalogues) {
                    $debtDays = $customer->customer_catalogues->debt_payment_days ?? 30;
                    $customerGroupName = $customer->customer_catalogues->name ?? 'Mặc định';
                }
            }
            
            $this->info("Customer Group: {$customerGroupName}");
            $this->info("Debt Days: {$debtDays}");
            $this->info("Created at: {$order->created_at}");
            $this->info("Current deadline: " . ($order->debt_payment_deadline ?? 'NULL'));
            
            // Tính lại hạn công nợ dựa trên nhóm khách hàng
            $newDeadline = Carbon::parse($order->created_at)->addDays($debtDays);
            
            // Sửa năm nếu hệ thống có năm sai (2025 -> 2024)
            if($newDeadline->year == 2025) {
                $newDeadline = $newDeadline->year(2024);
            }
            
            $this->info("New deadline: {$newDeadline}");
            
            // Cập nhật hạn công nợ
            $order->update(['debt_payment_deadline' => $newDeadline]);
            $fixedCount++;
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine();
        $this->info("Fixed {$fixedCount} debt payment deadlines based on customer catalogues!");
        
        return Command::SUCCESS;
    }
}
