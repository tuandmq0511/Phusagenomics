<?php

namespace App\Repositories;

use App\Repositories\Interfaces\ProductionRepositoryInterface;
use App\Models\Production;
use App\Models\ProductCatalogue;
use App\Traits\DistributionPermissionTrait;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProductionRepository extends BaseRepository implements ProductionRepositoryInterface
{
    use DistributionPermissionTrait;

    protected $model;

    public function __construct(Production $model)
    {
        $this->model = $model;
    }

    public function paginate(array $params)
    {
        $query = $this->model->with(['order', 'customer', 'product.languages', 'product.productCatalogue.languages', 'distribution']);
        $this->applyPermissionFilters($query);
        
        // General keyword search (tìm kiếm chung)
        if (isset($params['keyword']) && !empty($params['keyword'])) {
            $keyword = trim($params['keyword']);
            // Escape special characters for LIKE queries
            $escapedKeyword = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            
            $query->where(function($q) use ($escapedKeyword) {
                $q->whereExists(function($subQuery) use ($escapedKeyword) {
                    $subQuery->select(DB::raw(1))
                             ->from('customers')
                             ->whereColumn('customers.id', 'productions.customer_id')
                             ->where('customers.name', 'like', "%{$escapedKeyword}%")
                             ->orWhere('customers.phone', 'like', "%{$escapedKeyword}%");
                })
                ->orWhereExists(function($subQuery) use ($escapedKeyword) {
                    $subQuery->select(DB::raw(1))
                             ->from('product_language')
                             ->whereColumn('product_language.product_id', 'productions.product_id')
                             ->where('product_language.name', 'like', "%{$escapedKeyword}%");
                })
                ->orWhereExists(function($subQuery) use ($escapedKeyword) {
                    $subQuery->select(DB::raw(1))
                             ->from('product_catalogue_language')
                             ->join('products', 'products.product_catalogue_id', '=', 'product_catalogue_language.product_catalogue_id')
                             ->whereColumn('products.id', 'productions.product_id')
                             ->where('product_catalogue_language.name', 'like', "%{$escapedKeyword}%");
                })
                ->orWhereExists(function($subQuery) use ($escapedKeyword) {
                    $subQuery->select(DB::raw(1))
                             ->from('distributions')
                             ->whereColumn('distributions.id', 'productions.distribution_id')
                             ->where('distributions.name', 'like', "%{$escapedKeyword}%");
                })
                ->orWhere('po_code', 'like', "%{$escapedKeyword}%")
                ->orWhere('status', 'like', "%{$escapedKeyword}%")
                ->orWhere('order_id', 'like', "%{$escapedKeyword}%");
            });
        }
        
        // Column-specific search (tìm kiếm theo từng cột cụ thể)
        if (!empty($params['column_search']) && is_array($params['column_search'])) {
            $columnSearch = $params['column_search'];
            
            if (!empty($columnSearch['order_id'])) {
                $escapedOrderId = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['order_id']);
                $query->where('order_id', 'LIKE', '%'.$escapedOrderId.'%');
            }
            
            if (!empty($columnSearch['customer_name'])) {
                $escapedCustomerName = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['customer_name']);
                $query->whereHas('customer', function($q) use ($escapedCustomerName) {
                    $q->where('name', 'LIKE', '%'.$escapedCustomerName.'%');
                });
            }
            
            if (!empty($columnSearch['customer_phone'])) {
                $escapedCustomerPhone = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['customer_phone']);
                $query->whereHas('customer', function($q) use ($escapedCustomerPhone) {
                    $q->where('phone', 'LIKE', '%'.$escapedCustomerPhone.'%');
                });
            }
            
            if (!empty($columnSearch['po_code'])) {
                $escapedPoCode = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['po_code']);
                $query->where('po_code', 'LIKE', '%'.$escapedPoCode.'%');
            }
            
            if (!empty($columnSearch['product_name'])) {
                $escapedProductName = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['product_name']);
                $query->whereHas('product.languages', function($q) use ($escapedProductName) {
                    $q->where('name', 'LIKE', '%'.$escapedProductName.'%');
                });
            }
            
            if (!empty($columnSearch['status'])) {
                $escapedStatus = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['status']);
                $query->where('status', 'LIKE', '%'.$escapedStatus.'%');
            }
            
            if (!empty($columnSearch['branch'])) {
                $escapedBranch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $columnSearch['branch']);
                $query->whereHas('distribution', function($q) use ($escapedBranch) {
                    $q->where('name', 'LIKE', '%'.$escapedBranch.'%');
                });
            }
        }

        // Filter by status
        if (isset($params['status']) && !empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        // Filter by branch (distribution)
        if (isset($params['branch']) && !empty($params['branch'])) {
            $query->where('distribution_id', $params['branch']);
        }

        // Filter by group (product catalogue)
        if (isset($params['group']) && !empty($params['group'])) {
            $query->whereHas('product.productCatalogue', function($q) use ($params) {
                $q->where('product_catalogue_id', $params['group']);
            });
        }

        // Filter by date range
        if (isset($params['created_at']) && !empty($params['created_at'])) {
            $dateRange = explode(' - ', $params['created_at']);
            if (count($dateRange) === 2) {
                try {
                    // Handle MM/DD/YYYY format from DateRangePicker
                    $startDate = \Carbon\Carbon::createFromFormat('m/d/Y', trim($dateRange[0]))->startOfDay();
                    $endDate = \Carbon\Carbon::createFromFormat('m/d/Y', trim($dateRange[1]))->endOfDay();
                    $query->whereBetween('created_at', [$startDate, $endDate]);
                } catch (\Exception $e) {
                    // Fallback to d/m/Y format if m/d/Y fails
                    try {
                        $startDate = \Carbon\Carbon::createFromFormat('d/m/Y', trim($dateRange[0]))->startOfDay();
                        $endDate = \Carbon\Carbon::createFromFormat('d/m/Y', trim($dateRange[1]))->endOfDay();
                        $query->whereBetween('created_at', [$startDate, $endDate]);
                    } catch (\Exception $e2) {
                        // Skip date filter if both formats fail
                    }
                }
            }
        }

        // Sort
        $sortBy = $params['sortBy'] ?? 'created_at';
        $sortOrder = $params['sortOrder'] ?? 'desc';
        
        // Special handling for different sort fields
        switch ($sortBy) {
            case 'po_code':
                // Extract date from PO code format (e.g., OLI-PO#033-150925-005 -> 150925)
                $query->orderByRaw("
                    CASE 
                        WHEN po_code REGEXP '[0-9]{6}' THEN 
                            CAST(SUBSTRING(po_code, LOCATE('-', po_code, LOCATE('-', po_code) + 1) + 1, 6) AS UNSIGNED)
                        ELSE 0 
                    END {$sortOrder}
                ");
                break;
            case 'customer_id':
                // Sort by customer name through subquery to avoid JOIN conflicts
                $query->orderByRaw("(SELECT name FROM customers WHERE customers.id = productions.customer_id) {$sortOrder}");
                break;
            case 'product_id':
                // Sort by product ID directly (products table doesn't have name column)
                $query->orderBy('product_id', $sortOrder);
                break;
            case 'order_id':
                // Sort by order ID
                $query->orderBy('order_id', $sortOrder);
                break;
            case 'group':
                // Sort by product catalogue name (Vietnamese)
                $query->orderByRaw("(
                    SELECT pcl.name 
                    FROM product_catalogue_language pcl
                    INNER JOIN products p ON p.product_catalogue_id = pcl.product_catalogue_id
                    WHERE p.id = productions.product_id 
                    AND pcl.language_id = 1
                    LIMIT 1
                ) {$sortOrder}");
                break;
            case 'branch':
                // Sort by distribution name
                $query->orderByRaw("(
                    SELECT name 
                    FROM distributions 
                    WHERE distributions.id = productions.distribution_id 
                    LIMIT 1
                ) {$sortOrder}");
                break;
            default:
                // Default sorting by the field directly
                $query->orderBy($sortBy, $sortOrder);
                break;
        }
        
        // Always add secondary sort by created_at DESC to show newest orders first when primary sort values are equal
        if ($sortBy !== 'created_at') {
            $query->orderBy('created_at', 'desc');
        }

        // Paginate
        $perPage = $params['perPage'] ?? 20;
        
        // Debug logging (only in development)
        if (config('app.debug')) {
            Log::debug('ProductionRepository: Final query SQL', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings()
            ]);
        }
        
        $result = $query->paginate($perPage);
        
        // Debug logging (only in development)
        if (config('app.debug')) {
            Log::debug('ProductionRepository: Query result', [
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'items_count' => count($result->items())
            ]);
        }
        
        return $result;
    }

    public function create(array $payload = [])
    {
        return $this->model->create($payload);
    }

    public function findById(
        int $modelId,
        array $column = ['*'],
        array $relation = [],
    ){
        $query = $this->model->select($column)->with(array_merge($relation, ['order', 'customer', 'product.languages']));
        $this->applyPermissionFilters($query);
        
        return $query->findOrFail($modelId);
    }

    public function update(int $id = 0, array $payload = [])
    {
        // findById() now includes permission checks
        $model = $this->findById($id);
        if ($model) {
            $model->fill($payload);
            $model->save();
            return $model;
        }
        return null;
    }

    public function delete(int $id = 0)
    {
        // findById() now includes permission checks
        return $this->findById($id)->delete();
    }

    /**
     * Áp dụng bộ lọc Vùng KV & nhóm sản phẩm theo quyền người dùng hiện tại.
     * Phân quyền Vùng KV dùng chung qua DistributionPermissionTrait.
     */
    protected function applyPermissionFilters($query)
    {
        // Phân quyền Vùng KV dùng chung (trait)
        $this->applyDistributionPermissionFilter($query);

        // Filter theo nhóm sản phẩm (chỉ áp dụng nếu có phân công cụ thể)
        $user = auth()->user();
        if (!$user) {
            return $query;
        }

        $productCatalogueIds = $this->getProductCatalogueIdsForUser($user);
        if (config('app.debug')) {
            Log::debug('ProductionRepository: Product catalogue filter', [
                'product_catalogue_ids' => $productCatalogueIds,
                'will_filter' => !empty($productCatalogueIds),
            ]);
        }

        if (!empty($productCatalogueIds)) {
            $query->where(function ($q) use ($productCatalogueIds) {
                $q->whereHas('product', function ($productQ) use ($productCatalogueIds) {
                    $productQ->whereIn('product_catalogue_id', $productCatalogueIds);
                });

                $q->orWhereExists(function ($subQuery) use ($productCatalogueIds) {
                    $subQuery->select(DB::raw(1))
                        ->from('order_product')
                        ->whereColumn('order_product.order_id', 'productions.order_id')
                        ->whereColumn('order_product.product_id', 'productions.product_id')
                        ->where(function ($opQ) use ($productCatalogueIds) {
                            foreach ($productCatalogueIds as $catalogueId) {
                                $opQ->orWhereRaw('JSON_EXTRACT(order_product.option, "$.product_catalogue_id") = ?', [$catalogueId]);
                            }
                        });
                });
            });

            if (config('app.debug')) {
                Log::debug('ProductionRepository: Filtering by product_catalogue_ids', [
                    'product_catalogue_ids' => $productCatalogueIds,
                ]);
            }
        }

        return $query;
    }

    protected function getProductCatalogueIdsForUser($user): array
    {
        $ids = [];

        if (method_exists($user, 'product_catalogues')) {
            $user->loadMissing('product_catalogues');
            $ids = $user->product_catalogues->pluck('id')->toArray();
        } elseif (method_exists($user, 'productCatalogues')) {
            $user->loadMissing('productCatalogues');
            $ids = $user->productCatalogues->pluck('id')->toArray();
        }

        if (empty($ids)) {
            return [];
        }

        return $this->expandProductCatalogueIds($ids);
    }

    /**
     * Mở rộng danh sách product_catalogue_id bao gồm cả các node con.
     */
    protected function expandProductCatalogueIds(array $ids): array
    {
        $catalogues = ProductCatalogue::select('id', 'lft', 'rgt')
            ->whereIn('id', $ids)
            ->get();

        if ($catalogues->isEmpty()) {
            return array_values(array_unique($ids));
        }

        $descendantQuery = ProductCatalogue::select('id')->where(function ($query) use ($catalogues) {
            foreach ($catalogues as $catalogue) {
                $query->orWhere(function ($subQuery) use ($catalogue) {
                    $subQuery->where('lft', '>=', $catalogue->lft)
                             ->where('rgt', '<=', $catalogue->rgt);
                });
            }
        });

        $descendantIds = $descendantQuery->pluck('id')->toArray();

        return array_values(array_unique(array_merge($ids, $descendantIds)));
    }

}

