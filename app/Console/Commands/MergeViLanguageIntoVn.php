<?php

namespace App\Console\Commands;

use App\Helpers\CacheHelper;
use App\Models\Language;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gộp ngôn ngữ trùng canonical "vi" vào "vn" (Tiếng Việt dùng trong app) và xóa bản ghi "vi".
 */
class MergeViLanguageIntoVn extends Command
{
    protected $signature = 'language:merge-vi-to-vn
                            {--dry-run : Chỉ hiển thị thống kê, không ghi DB}';

    protected $description = 'Gộp bản ghi ngôn ngữ canonical vi vào vn, giữ một Tiếng Việt (vn)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $vi = Language::withTrashed()->where('canonical', 'vi')->first();
        $vn = Language::withTrashed()->where('canonical', 'vn')->first();

        if (! $vn) {
            $this->error('Không tìm thấy ngôn ngữ canonical "vn".');

            return 1;
        }

        if (! $vi) {
            $this->info('Không có bản ghi canonical "vi" — không cần gộp.');

            return 0;
        }

        if ($vi->id === $vn->id) {
            $this->info('vi và vn trùng một bản ghi — không cần gộp.');

            return 0;
        }

        $viId = (int) $vi->id;
        $vnId = (int) $vn->id;

        $this->info("Sẽ gộp language_id {$viId} (vi) → {$vnId} (vn)." . ($dryRun ? ' [DRY RUN]' : ''));

        $pivotTables = [
            ['table' => 'post_language', 'parent' => 'post_id'],
            ['table' => 'post_catalogue_language', 'parent' => 'post_catalogue_id'],
            ['table' => 'product_language', 'parent' => 'product_id'],
            ['table' => 'product_catalogue_language', 'parent' => 'product_catalogue_id'],
            ['table' => 'product_variant_language', 'parent' => 'product_variant_id'],
            ['table' => 'menu_language', 'parent' => 'menu_id'],
        ];

        $run = function () use ($vi, $viId, $vnId, $dryRun, $pivotTables) {
            foreach ($pivotTables as $spec) {
                $table = $spec['table'];
                $parent = $spec['parent'];
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $deleted = $this->deleteConflictingPivotRows($table, $parent, $viId, $vnId, $dryRun);
                $updated = $this->repointPivotLanguage($table, $viId, $vnId, $dryRun);
                $this->line("  {$table}: xóa trùng {$deleted}, cập nhật {$updated}");
            }

            if (Schema::hasTable('systems')) {
                $deleted = $this->deleteConflictingSystems($viId, $vnId, $dryRun);
                $updated = $this->repointTableLanguage('systems', $viId, $vnId, $dryRun);
                $this->line("  systems: xóa trùng {$deleted}, cập nhật {$updated}");
            }

            if (Schema::hasTable('routers')) {
                $deleted = $this->deleteConflictingRouters($viId, $vnId, $dryRun);
                $updated = $this->repointTableLanguage('routers', $viId, $vnId, $dryRun);
                $this->line("  routers: xóa trùng {$deleted}, cập nhật {$updated}");
            }

            if ($dryRun) {
                return;
            }

            if ($vi->current == 1 && $vn->current != 1) {
                Language::whereKey($vnId)->update(['current' => 1]);
            }

            $vi->forceDelete();
            CacheHelper::clearLanguageCache();
        };

        DB::transaction($run);

        if ($dryRun) {
            $this->warn('Dry run: không có thay đổi thực.');
        } else {
            $this->info('Đã gộp xong. Chỉ còn một Tiếng Việt (vn). Nếu session đang dùng locale "vi", hãy chuyển lại ngôn ngữ trong admin.');
        }

        return 0;
    }

    private function deleteConflictingPivotRows(string $table, string $parentColumn, int $viId, int $vnId, bool $dryRun): int
    {
        if ($dryRun) {
            return (int) DB::table($table . ' as t1')
                ->join($table . ' as t2', function ($join) use ($parentColumn, $vnId) {
                    $join->on('t1.' . $parentColumn, '=', 't2.' . $parentColumn)
                        ->where('t2.language_id', '=', $vnId);
                })
                ->where('t1.language_id', $viId)
                ->count();
        }

        return DB::delete(
            "DELETE t1 FROM `{$table}` t1
            INNER JOIN `{$table}` t2 ON t1.`{$parentColumn}` = t2.`{$parentColumn}` AND t2.`language_id` = ?
            WHERE t1.`language_id` = ?",
            [$vnId, $viId]
        );
    }

    private function repointPivotLanguage(string $table, int $viId, int $vnId, bool $dryRun): int
    {
        if ($dryRun) {
            return (int) DB::table($table)->where('language_id', $viId)->count();
        }

        return DB::table($table)->where('language_id', $viId)->update(['language_id' => $vnId]);
    }

    private function deleteConflictingSystems(int $viId, int $vnId, bool $dryRun): int
    {
        if ($dryRun) {
            return (int) DB::table('systems as s1')
                ->join('systems as s2', function ($join) use ($vnId) {
                    $join->on('s1.keyword', '=', 's2.keyword')
                        ->where('s2.language_id', '=', $vnId);
                })
                ->where('s1.language_id', $viId)
                ->count();
        }

        return DB::delete(
            'DELETE s1 FROM `systems` s1
            INNER JOIN `systems` s2 ON s1.`keyword` = s2.`keyword` AND s2.`language_id` = ?
            WHERE s1.`language_id` = ?',
            [$vnId, $viId]
        );
    }

    private function deleteConflictingRouters(int $viId, int $vnId, bool $dryRun): int
    {
        if ($dryRun) {
            return (int) DB::table('routers as r1')
                ->join('routers as r2', function ($join) use ($vnId) {
                    $join->on('r1.module_id', '=', 'r2.module_id')
                        ->on('r1.controllers', '=', 'r2.controllers')
                        ->where('r2.language_id', '=', $vnId);
                })
                ->where('r1.language_id', $viId)
                ->count();
        }

        return DB::delete(
            'DELETE r1 FROM `routers` r1
            INNER JOIN `routers` r2 ON r1.`module_id` = r2.`module_id` AND r1.`controllers` = r2.`controllers` AND r2.`language_id` = ?
            WHERE r1.`language_id` = ?',
            [$vnId, $viId]
        );
    }

    private function repointTableLanguage(string $table, int $viId, int $vnId, bool $dryRun): int
    {
        if ($dryRun) {
            return (int) DB::table($table)->where('language_id', $viId)->count();
        }

        return DB::table($table)->where('language_id', $viId)->update(['language_id' => $vnId]);
    }
}
