<?php

namespace App\Console\Commands;

use App\Models\Distribution;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BackfillOrderDistributionVirtual extends Command
{
    protected $signature = 'orders:backfill-distribution {--dry-run : Show affected rows only} {--limit=0 : Limit number of orders}';

    protected $description = 'Backfill orders.notes.distribution_id (source for generated distribution_id_virtual)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = (int) $this->option('limit');

        $query = Order::query()
            ->whereRaw('JSON_EXTRACT(notes, "$.distribution_id") IS NULL')
            ->orderBy('id', 'ASC');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $orders = $query->get();
        if ($orders->isEmpty()) {
            $this->info('No orders need backfill.');
            return self::SUCCESS;
        }

        $updated = 0;
        foreach ($orders as $order) {
            $distributionId = $this->resolveDistributionId($order);
            if (!$distributionId) {
                continue;
            }

            if ($dryRun) {
                $this->line("Order #{$order->id} -> distribution {$distributionId}");
                $updated++;
                continue;
            }

            $notes = $order->notes;
            if (is_string($notes)) {
                $decoded = json_decode($notes, true);
                $notes = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
            }
            if (!is_array($notes)) {
                $notes = [];
            }
            $notes['distribution_id'] = $distributionId;

            Order::where('id', $order->id)->update([
                'notes' => json_encode($notes),
            ]);
            $updated++;
        }

        $message = $dryRun
            ? "Dry run done. {$updated} orders would be updated."
            : "Backfill done. {$updated} orders updated.";
        $this->info($message);

        return self::SUCCESS;
    }

    private function resolveDistributionId(Order $order): ?int
    {
        try {
            $notes = $order->notes;
            if (is_string($notes)) {
                $decoded = json_decode($notes, true);
                $notes = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
            }
            if (!is_array($notes)) {
                $notes = [];
            }

            if (!empty($notes['distribution_id'])) {
                return (int) $notes['distribution_id'];
            }

            if (!empty($order->province_id)) {
                $provinceId = str_pad((string) $order->province_id, 2, '0', STR_PAD_LEFT);
                $distributions = Distribution::where('publish', 2)->get();

                foreach ($distributions as $distribution) {
                    if (!$distribution->province_ids || !is_array($distribution->province_ids)) {
                        continue;
                    }

                    $normalized = array_map(static function ($id) {
                        return str_pad((string) $id, 2, '0', STR_PAD_LEFT);
                    }, $distribution->province_ids);

                    if (in_array($provinceId, $normalized, true)) {
                        return (int) $distribution->id;
                    }
                }
            }

            return $this->getDefaultDistributionId();
        } catch (\Throwable $e) {
            Log::error('orders:backfill-distribution resolve failed', [
                'order_id' => $order->id ?? null,
                'error' => $e->getMessage(),
            ]);
            return $this->getDefaultDistributionId();
        }
    }

    private function getDefaultDistributionId(): ?int
    {
        return Distribution::where('publish', 2)->orderBy('id', 'ASC')->value('id');
    }
}
