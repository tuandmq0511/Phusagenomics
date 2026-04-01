<?php

namespace App\Traits;

use App\Models\Customer;
use App\Models\User as AdminUser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Trait dùng chung cho phân quyền Vùng KV (Distribution)
 * Được sử dụng bởi ProductionRepository và OrderRepository.
 */
trait DistributionPermissionTrait
{
    /**
     * Áp dụng phân quyền Vùng KV vào query.
     * Gọi filterByDistributionIds() – có thể override ở từng repository.
     */
    protected function applyDistributionPermissionFilter($query): void
    {
        /** @var \App\Models\User|\App\Models\Customer|null $user */
        $user = auth()->user();

        if (!$user) {
            return;
        }

        if ($this->isSuperAdmin($user)) {
            if (config('app.debug')) {
                Log::debug(static::class . ': Super admin bypass distribution filter', [
                    'user_id' => $user->id,
                ]);
            }
            return;
        }

        $distributionIds = $this->getDistributionIdsForUser($user);
        $isCustomer = $user instanceof Customer;

        if (config('app.debug')) {
            Log::debug(static::class . ': Applying distribution permission filter', [
                'user_id'          => $user->id,
                'user_type'        => get_class($user),
                'is_customer'      => $isCustomer,
                'distribution_ids' => $distributionIds,
            ]);
        }

        if ($isCustomer) {
            if (empty($distributionIds)) {
                // Customer chưa được phân Vùng KV → không thấy bản ghi nào
                $query->whereRaw('1 = 0');
                return;
            }
            $this->filterByDistributionIds($query, $distributionIds, false);
        } elseif (!empty($distributionIds)) {
            // User backend: thấy cả Vùng KV được gán và Vùng KV null
            $this->filterByDistributionIds($query, $distributionIds, true);
        }
        // Nếu user backend không có distribution nào được gán → thấy TẤT CẢ
    }

    /**
     * Thực hiện filter theo distribution ids.
     * Override phương thức này ở repository con nếu tên cột khác (vd: virtual column cho orders).
     *
     * @param bool $includeNull true = thêm OR distribution_id IS NULL (dùng cho user backend)
     */
    protected function filterByDistributionIds($query, array $ids, bool $includeNull): void
    {
        $column = $this->getDistributionColumn();

        if ($includeNull) {
            $query->where(function ($q) use ($ids, $column) {
                $q->whereIn($column, $ids)->orWhereNull($column);
            });
        } else {
            $query->whereIn($column, $ids);
        }
    }

    /**
     * Tên cột distribution_id trên bảng. Override ở repository con nếu cần.
     */
    protected function getDistributionColumn(): string
    {
        return 'distribution_id';
    }

    /**
     * Lấy danh sách distribution_id mà user/customer được phép truy cập.
     */
    protected function getDistributionIdsForUser($user): array
    {
        // Customer: many-to-many với distributions
        if (method_exists($user, 'distributions')) {
            $user->loadMissing('distributions');
            return $user->distributions->pluck('id')->toArray();
        }

        // User backend: belongs-to một distribution
        if (method_exists($user, 'distribution') && $user->distribution_id) {
            return [$user->distribution_id];
        }

        return [];
    }

    /**
     * Kiểm tra user có phải super admin không (bỏ qua filter).
     */
    protected function isSuperAdmin($user): bool
    {
        if (!$user || !($user instanceof AdminUser)) {
            return false;
        }

        if ($user->id === 1) {
            return true;
        }

        $adminNames = [
            'admin',
            'administrator',
            'quản trị',
            'quản trị viên',
            'super admin',
            'superadmin',
            'siêu quản trị',
        ];

        $user->loadMissing('user_catalogues', 'primary_user_catalogue');

        if ($user->relationLoaded('user_catalogues') && $user->user_catalogues) {
            $isAdminCatalogue = $user->user_catalogues->contains(function ($catalogue) use ($adminNames) {
                return in_array(Str::lower($catalogue->name ?? ''), $adminNames, true);
            });

            if ($isAdminCatalogue) {
                return true;
            }
        }

        if ($user->relationLoaded('primary_user_catalogue') && $user->primary_user_catalogue) {
            return in_array(Str::lower($user->primary_user_catalogue->name ?? ''), $adminNames, true);
        }

        return false;
    }
}
