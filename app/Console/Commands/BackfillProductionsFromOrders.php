<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Production;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackfillProductionsFromOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'production:backfill {--dry-run : Only show what would be created} {--limit=0 : Limit number of orders processed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create missing production records for existing orders';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = (int) $this->option('limit');

        $query = Order::with(['products', 'customer'])
            ->whereDoesntHave('productions');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $orders = $query->get();

        if ($orders->isEmpty()) {
            $this->info('No orders without productions found.');
            return self::SUCCESS;
        }

        $this->info('Found '.$orders->count().' orders without productions.');

        if ($dryRun) {
            foreach ($orders as $order) {
                $this->line("- Order #{$order->id} ({$order->code}) will create ".$order->products->count()." production rows");
            }
            return self::SUCCESS;
        }

        DB::beginTransaction();
        try {
            foreach ($orders as $order) {
                foreach ($order->products as $product) {
                    $exists = Production::where('order_id', $order->id)
                        ->where('product_id', $product->id)
                        ->exists();
                    if ($exists) {
                        continue;
                    }

                    $quantity = $product->pivot->qty ?? 1;

                    // Tìm đúng mã PO cho sản phẩm này (theo chuẩn mới: dựa trên product_type + thứ tự)
                    $poCode = $this->findPOCodeForProduct($order, $product->id);

                    // Determine production group based on product type / name
                    $group = $this->determineGroup($product);

                    // Lấy product_type từ option (nếu có) để lưu vào bản ghi production
                    $productType = null;
                    if (isset($product->pivot->option)) {
                        $option = is_string($product->pivot->option)
                            ? json_decode($product->pivot->option, true)
                            : $product->pivot->option;
                        $productType = $option['product_type'] ?? null;
                    }

                    // Xác định Vùng KV xử lý (distribution_id) giống logic CartService / EnsureProductionSync
                    $distributionId = $this->determineDistributionId($order);

                    Production::create([
                        'order_id' => $order->id,
                        'customer_id' => $order->customer_id,
                        'product_id' => $product->id,
                        'po_code' => $poCode,
                        'quantity' => $quantity,
                        'group' => $group,
                        'product_type' => $productType,
                        'status' => 'pending',
                        'branch' => 'main',
                        'distribution_id' => $distributionId,
                    ]);
                }
            }
            DB::commit();
            $this->info('Backfill completed successfully.');
            return self::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Backfill productions failed: '.$e->getMessage());
            $this->error('Backfill failed: '.$e->getMessage());
            return self::FAILURE;
        }
    }
    
    /**
     * Determine production group based on product type / product name
     */
    private function determineGroup($product): string
    {
        // Ưu tiên product_type nếu đã có trong pivot option
        if (isset($product->pivot->option)) {
            $option = is_string($product->pivot->option)
                ? json_decode($product->pivot->option, true)
                : $product->pivot->option;

            if (!empty($option['product_type'])) {
                return $option['product_type'];
            }
        }

        // Fallback theo tên sản phẩm (giữ nguyên logic cũ)
        $name = $product->name ?? '';

        if (stripos($name, 'oligo') !== false) {
            return 'oligo';
        }

        $nameLower = strtolower($name);

        if (strpos($nameLower, 'primer') !== false) {
            return 'primer';
        }

        if (strpos($nameLower, 'probe') !== false) {
            return 'probe';
        }

        if (strpos($nameLower, 'gene') !== false) {
            return 'gene';
        }

        // Mặc định
        return 'general';
    }

    /**
     * Xác định Vùng KV xử lý dựa trên ghi chú đơn hàng hoặc địa chỉ.
     * Sử dụng province_ids từ distribution để xác định
     */
    private function determineDistributionId($order): ?int
    {
        try {
            // Ưu tiên lấy từ notes nếu có
            $notes = $order->notes ?? [];
            if (is_string($notes)) {
                $decodedNotes = json_decode($notes, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $notes = $decodedNotes;
                }
            }

            if (is_array($notes) && !empty($notes['distribution_id'])) {
                return (int) $notes['distribution_id'];
            }

            // Nếu không có province_id, trả về mặc định
            if (!$order->province_id) {
                return $this->getDefaultDistributionId();
            }

            // Chuẩn hóa province_id về format 2 chữ số
            $provinceId = str_pad($order->province_id, 2, '0', STR_PAD_LEFT);

            // Tìm Vùng KV có province_ids chứa province_id của order
            $distributions = \App\Models\Distribution::where('publish', 2)->get();
            
            foreach ($distributions as $distribution) {
                // Kiểm tra nếu distribution có province_ids và province_id nằm trong danh sách
                if ($distribution->province_ids && is_array($distribution->province_ids)) {
                    // Chuẩn hóa các province_id trong array về format 2 chữ số để so sánh
                    $normalizedProvinceIds = array_map(function($id) {
                        return str_pad($id, 2, '0', STR_PAD_LEFT);
                    }, $distribution->province_ids);
                    
                    if (in_array($provinceId, $normalizedProvinceIds)) {
                        return $distribution->id;
                    }
                }
            }

            // Nếu không tìm thấy, trả về Vùng KV mặc định
            return $this->getDefaultDistributionId();
        } catch (\Exception $e) {
            return $this->getDefaultDistributionId();
        }
    }

    private function getDefaultDistributionId(): ?int
    {
        static $defaultDistributionId = null;

        if ($defaultDistributionId !== null) {
            return $defaultDistributionId;
        }

        $defaultDistributionId = \App\Models\Distribution::where('publish', 2)
            ->orderBy('id', 'ASC')
            ->value('id');

        return $defaultDistributionId;
    }

    /**
     * Tìm mã PO đúng cho sản phẩm từ po_codes array
     * Match dựa trên product_type và thứ tự xuất hiện (đồng bộ với EnsureProductionSync / SyncOrdersToProduction)
     */
    private function findPOCodeForProduct($order, $productId): string
    {
        // Nếu có po_codes (JSON array), tìm mã PO phù hợp
        if ($order->po_codes && is_array($order->po_codes)) {
            // Lấy product từ order để biết product_type
            $targetProduct = null;
            $targetProductIndex = -1;

            foreach ($order->products as $index => $product) {
                if ($product->id == $productId) {
                    $targetProduct = $product;
                    $targetProductIndex = $index;
                    break;
                }
            }

            if ($targetProduct && isset($targetProduct->pivot->option)) {
                $option = json_decode($targetProduct->pivot->option, true);
                $productType = $option['product_type'] ?? null;

                if ($productType) {
                    // Đếm số sản phẩm cùng type trước sản phẩm này
                    $sameTypeCount = 0;
                    for ($i = 0; $i < $targetProductIndex; $i++) {
                        $prod = $order->products[$i];
                        if (isset($prod->pivot->option)) {
                            $opt = json_decode($prod->pivot->option, true);
                            if (isset($opt['product_type']) && $opt['product_type'] === $productType) {
                                $sameTypeCount++;
                            }
                        }
                    }

                    // Tìm PO code cùng product_type theo thứ tự
                    $matchedPoIndex = 0;
                    foreach ($order->po_codes as $poData) {
                        if (isset($poData['product_type']) && $poData['product_type'] === $productType) {
                            if ($matchedPoIndex === $sameTypeCount) {
                                return $poData['po_code'];
                            }
                            $matchedPoIndex++;
                        }
                    }
                }
            }
        }

        // Fallback: sử dụng po_code cũ (single string)
        return $order->po_code ?? '';
    }
}