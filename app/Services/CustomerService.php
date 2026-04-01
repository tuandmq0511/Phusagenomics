<?php

namespace App\Services;

use App\Services\Interfaces\CustomerServiceInterface;
use App\Repositories\Interfaces\CustomerRepositoryInterface as CustomerRepository;
use App\Services\AccumulatedFundService;
use App\Services\PromotionalAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Gate;

class CustomerService extends BaseService implements CustomerServiceInterface
{
    protected $customerRepository;
    protected $accumulatedFundService;
    protected $promotionalAccountService;

    public function __construct(
        CustomerRepository $customerRepository,
        AccumulatedFundService $accumulatedFundService,
        PromotionalAccountService $promotionalAccountService
    ) {
        $this->customerRepository = $customerRepository;
        $this->accumulatedFundService = $accumulatedFundService;
        $this->promotionalAccountService = $promotionalAccountService;
    }

    public function paginate($request)
    {
        $condition['keyword'] = addslashes($request->input('keyword'));
        $condition['customer_code'] = addslashes($request->input('customer_code'));
        $condition['customer_catalogue_id'] = $request->integer('customer_catalogue_id');
        $condition['customer_type'] = $request->input('customer_type');
        // Lấy giá trị publish từ request (0 = Chọn tình trạng, 1 = Tắt, 2 = Kích hoạt)
        $condition['publish'] = $request->integer('publish');
        $perPage = $request->integer('perpage');

        return $this->customerRepository->customerPagination(
            $this->paginateSelect(), $condition, $perPage, ['path' => 'admin/customer/index']
        );
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $payload = $request->except(['_token', 'send', 're_password', 'distribution_ids', 'product_catalogue_ids', 'user_catalogue_ids', 'accumulated_fund_amount', 'promotional_account_amount', 'balance_adjustment_note']);

            if (!empty($request->input('company'))) {
                $payload['vat_company'] = $request->input('company');
            }

            if (!empty($payload['birthday'])) {
                $payload['birthday'] = $this->convertBirthdayDate($payload['birthday']);
            }

            if (!empty($payload['password'])) {
                $payload['password'] = Hash::make($payload['password']);
            }

            // Xử lý ward_id: nếu là '0' hoặc rỗng thì chuyển thành null
            if (isset($payload['ward_id']) && ($payload['ward_id'] == '0' || empty($payload['ward_id']))) {
                $payload['ward_id'] = null;
            }

            // Xử lý province_id: nếu là rỗng thì chuyển thành null
            if (isset($payload['province_id']) && empty($payload['province_id'])) {
                $payload['province_id'] = null;
            }

            // Xử lý mã khách hàng
            $customCode = $request->input('custom_code', false);
            
            if ($customCode && !empty($payload['code'])) {
                // Người dùng chọn mã tùy chỉnh
                $existingCustomer = $this->customerRepository->findByCode($payload['code']);
                if ($existingCustomer) {
                    Log::warning('Duplicate customer code attempt', [
                        'code' => $payload['code'],
                        'existing_customer_id' => $existingCustomer->id,
                        'new_customer_name' => $payload['name'] ?? 'Unknown'
                    ]);
                    throw new \Exception('Mã khách hàng "' . $payload['code'] . '" đã tồn tại. Vui lòng chọn mã khác hoặc bỏ trống để tự động tạo.');
                }
                // Giữ nguyên mã người dùng nhập
                Log::info('Using custom customer code', ['code' => $payload['code']]);
            } else {
                // Tự động tạo mã theo ID
                $payload['code'] = $this->generateCustomerCode();
                Log::info('Auto-generated customer code', ['code' => $payload['code']]);
            }

            $customer = $this->customerRepository->create($payload);
            
            // Sync user catalogues (vai trò/nhóm quyền)
            // Chỉ sync nếu user có quyền customer.employee_permission
            $currentUser = currentAdminUser();
            if ($currentUser && Gate::forUser($currentUser)->allows('modules', 'customer.employee_permission')) {
                if($request->has('user_catalogue_ids')){
                    $userCatalogueIds = $request->user_catalogue_ids;
                    if(is_string($userCatalogueIds) && empty($userCatalogueIds)) {
                        $userCatalogueIds = [];
                    } elseif(!is_array($userCatalogueIds)) {
                        $userCatalogueIds = [];
                    }
                    $userCatalogueIds = array_filter($userCatalogueIds);
                    $customer->user_catalogues()->sync($userCatalogueIds);
                }
            }
            
            // Sync distributions (Vùng KV)
            if($request->has('distribution_ids')){
                $distributionIds = $request->distribution_ids;
                if(is_string($distributionIds) && empty($distributionIds)) {
                    $distributionIds = [];
                } elseif(!is_array($distributionIds)) {
                    $distributionIds = [];
                }
                $distributionIds = array_filter($distributionIds);
                $customer->distributions()->sync($distributionIds);
            }
            
            // Sync product catalogues (phân công sản xuất)
            if($request->has('product_catalogue_ids')){
                $productCatalogueIds = $request->product_catalogue_ids;
                if(is_string($productCatalogueIds) && empty($productCatalogueIds)) {
                    $productCatalogueIds = [];
                } elseif(!is_array($productCatalogueIds)) {
                    $productCatalogueIds = [];
                }
                $productCatalogueIds = array_filter($productCatalogueIds);
                $customer->product_catalogues()->sync($productCatalogueIds);
            }
            
            // Xử lý cộng tiền quỹ tích lũy và khuyến mãi
            $this->processBalanceAdjustments($customer->id, $request);
            
            DB::commit();
            return $customer; // Trả về customer object thay vì true

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Create Error: ' . $e->getMessage());
            return false;
        }
    }

    public function update($id, $request)
    {
        DB::beginTransaction();
        try {
            // Lấy thông tin customer hiện tại trước khi update để kiểm tra email có thay đổi không
            $currentCustomer = $this->customerRepository->findById($id);
            $oldEmail = $currentCustomer->email;
            
            $payload = $request->except(['_token', 'send', 'distribution_ids', 'product_catalogue_ids', 'user_catalogue_ids', 'current_password', 're_password', 'accumulated_fund_amount', 'promotional_account_amount', 'balance_adjustment_note']);

            if (!empty($payload['birthday'])) {
                $payload['birthday'] = $this->convertBirthdayDate($payload['birthday']);
            }

            if (!empty($payload['password'])) {
                $payload['password'] = Hash::make($payload['password']);
            } else {
                unset($payload['password']); // tránh ghi đè password null
            }

            // Xử lý ward_id: nếu là '0' hoặc rỗng thì chuyển thành null
            if (isset($payload['ward_id']) && ($payload['ward_id'] == '0' || empty($payload['ward_id']))) {
                $payload['ward_id'] = null;
            }

            // Xử lý province_id: nếu là rỗng thì chuyển thành null
            if (isset($payload['province_id']) && empty($payload['province_id'])) {
                $payload['province_id'] = null;
            }

            // Xử lý mã khách hàng khi update
            $customCode = $request->input('custom_code', false);
            
            if ($customCode && !empty($payload['code'])) {
                // Người dùng chọn mã tùy chỉnh
                $existingCustomer = $this->customerRepository->findByCode($payload['code']);
                if ($existingCustomer && $existingCustomer->id != $id) {
                    Log::warning('Duplicate customer code attempt in update', [
                        'code' => $payload['code'],
                        'existing_customer_id' => $existingCustomer->id,
                        'updating_customer_id' => $id,
                        'customer_name' => $payload['name'] ?? 'Unknown'
                    ]);
                    throw new \Exception('Mã khách hàng "' . $payload['code'] . '" đã tồn tại. Vui lòng chọn mã khác hoặc bỏ trống để giữ nguyên mã hiện tại.');
                }
                // Giữ nguyên mã người dùng nhập
                Log::info('Updating customer with custom code', [
                    'customer_id' => $id,
                    'code' => $payload['code']
                ]);
            } else {
                // Tự động tạo mã theo ID (giữ nguyên mã hiện tại)
                $payload['code'] = $currentCustomer->code ?? str_pad($id, 5, '0', STR_PAD_LEFT);
                Log::info('Keeping existing customer code', [
                    'customer_id' => $id,
                    'code' => $payload['code']
                ]);
            }

            // ✅ Kiểm tra nếu email có thay đổi
            $emailChanged = false;
            $newEmail = $payload['email'] ?? null;
            if ($newEmail && $newEmail !== $oldEmail) {
                $emailChanged = true;
                Log::info('Customer email change detected', [
                    'customer_id' => $id,
                    'old_email' => $oldEmail,
                    'new_email' => $newEmail
                ]);
            }

            $this->customerRepository->update($id, $payload);
            
            $customer = $this->customerRepository->findById($id);
            
            // ✅ Xác minh email đã được cập nhật thành công
            if ($emailChanged) {
                $updatedEmail = $customer->email;
                if ($updatedEmail !== $newEmail) {
                    Log::error('Email update failed - email mismatch', [
                        'customer_id' => $id,
                        'expected_email' => $newEmail,
                        'actual_email' => $updatedEmail
                    ]);
                    throw new \Exception('Không thể cập nhật email. Vui lòng thử lại.');
                }
                
                // ✅ Đảm bảo không có customer nào khác (kể cả soft-deleted) có email cũ
                // Kiểm tra xem có customer nào khác (kể cả đã xóa) có email cũ không
                $duplicateCheck = \App\Models\Customer::withTrashed()
                    ->where('email', $oldEmail)
                    ->where('id', '!=', $id)
                    ->first();
                
                if ($duplicateCheck) {
                    Log::warning('Found duplicate email after update', [
                        'customer_id' => $id,
                        'old_email' => $oldEmail,
                        'duplicate_customer_id' => $duplicateCheck->id,
                        'duplicate_deleted_at' => $duplicateCheck->deleted_at
                    ]);
                }
                
                Log::info('Email updated successfully', [
                    'customer_id' => $id,
                    'old_email' => $oldEmail,
                    'new_email' => $updatedEmail
                ]);
            }
            
            // Sync user catalogues (vai trò/nhóm quyền)
            // Chỉ sync nếu user có quyền customer.employee_permission
            $currentUser = currentAdminUser();
            if ($currentUser && Gate::forUser($currentUser)->allows('modules', 'customer.employee_permission')) {
                if($request->has('user_catalogue_ids')){
                    $userCatalogueIds = $request->user_catalogue_ids;
                    // Xử lý trường hợp string rỗng hoặc null thành array rỗng
                    if(is_string($userCatalogueIds) && empty($userCatalogueIds)) {
                        $userCatalogueIds = [];
                    } elseif(!is_array($userCatalogueIds)) {
                        $userCatalogueIds = [];
                    }
                    // Lọc bỏ giá trị rỗng
                    $userCatalogueIds = array_filter($userCatalogueIds);
                    $customer->user_catalogues()->sync($userCatalogueIds);
                }
            }
            
            // Sync distributions (Vùng KV)
            if($request->has('distribution_ids')){
                $distributionIds = $request->distribution_ids;
                if(is_string($distributionIds) && empty($distributionIds)) {
                    $distributionIds = [];
                } elseif(!is_array($distributionIds)) {
                    $distributionIds = [];
                }
                $distributionIds = array_filter($distributionIds);
                $customer->distributions()->sync($distributionIds);
            }
            
            // Sync product catalogues (phân công sản xuất)
            if($request->has('product_catalogue_ids')){
                $productCatalogueIds = $request->product_catalogue_ids;
                if(is_string($productCatalogueIds) && empty($productCatalogueIds)) {
                    $productCatalogueIds = [];
                } elseif(!is_array($productCatalogueIds)) {
                    $productCatalogueIds = [];
                }
                $productCatalogueIds = array_filter($productCatalogueIds);
                $customer->product_catalogues()->sync($productCatalogueIds);
            }
            
            // Xử lý cộng tiền quỹ tích lũy và khuyến mãi
            $this->processBalanceAdjustments($id, $request);
            
            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Update Error: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            // Sử dụng forceDelete để xóa thực sự khỏi database
            $this->customerRepository->forceDelete($id);
            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Delete Error: ' . $e->getMessage());
            return false;
        }
    }

    public function statistic()
    {
        return [
            'totalCustomers' => $this->customerRepository->totalCustomer(),
        ];
    }

    private function convertBirthdayDate($birthday = '')
    {
        return Carbon::createFromFormat('Y-m-d', $birthday)->format('Y-m-d H:i:s');
    }

    private function paginateSelect()
    {
        return [
            'id', 'code', 'email', 'phone', 'address', 'name',
            'publish', 'customer_catalogue_id', 'customer_type',
            'province_id', 'ward_id', 'vat_company',
        ];
    }

    private function generateCustomerCode()
    {
        // Sử dụng database lock để tránh race condition
        return DB::transaction(function () {
            // Lấy ID cao nhất hiện tại với lock
            $maxId = DB::table('customers')
                ->lockForUpdate()
                ->max('id');
            
            // Nếu chưa có customer nào, bắt đầu từ ID 1
            if (!$maxId) {
                return '00001';
            }
            
            // Mã khách hàng = ID + 1 (cho customer sắp được tạo)
            $nextId = $maxId + 1;
            $code = str_pad($nextId, 5, '0', STR_PAD_LEFT);
            
            // Kiểm tra trùng lặp và tạo mã mới nếu cần
            while ($this->customerRepository->findByCode($code)) {
                $nextId++;
                $code = str_pad($nextId, 5, '0', STR_PAD_LEFT);
            }
            
            return $code;
        });
    }

    /**
     * Xử lý cộng tiền vào quỹ tích lũy và tài khoản khuyến mãi
     * 
     * @param int $customerId ID khách hàng
     * @param \Illuminate\Http\Request $request Request object
     * @return void
     */
    private function processBalanceAdjustments($customerId, $request)
    {
        $currentUser = currentAdminUser();
        $adminId = $currentUser ? $currentUser->id : 1; // Fallback to admin ID 1 if no user
        
        $accumulatedFundAmount = $request->input('accumulated_fund_amount');
        $promotionalAccountAmount = $request->input('promotional_account_amount');
        $note = $request->input('balance_adjustment_note', 'Cộng tiền từ form thêm/sửa khách hàng');
        
        // Cộng tiền vào quỹ tích lũy
        if (!empty($accumulatedFundAmount) && $accumulatedFundAmount > 0) {
            try {
                $result = $this->accumulatedFundService->adjustBalance(
                    $customerId,
                    $accumulatedFundAmount,
                    'add',
                    $adminId,
                    $note
                );
                
                if (!$result['success']) {
                    Log::error('Failed to add accumulated fund balance', [
                        'customer_id' => $customerId,
                        'amount' => $accumulatedFundAmount,
                        'error' => $result['message'] ?? 'Unknown error'
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Exception while adding accumulated fund balance', [
                    'customer_id' => $customerId,
                    'amount' => $accumulatedFundAmount,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        // Cộng tiền vào tài khoản khuyến mãi
        if (!empty($promotionalAccountAmount) && $promotionalAccountAmount > 0) {
            try {
                $result = $this->promotionalAccountService->adjustBalance(
                    $customerId,
                    $promotionalAccountAmount,
                    'add',
                    $adminId,
                    $note
                );
                
                if (!$result['success']) {
                    Log::error('Failed to add promotional account balance', [
                        'customer_id' => $customerId,
                        'amount' => $promotionalAccountAmount,
                        'error' => $result['message'] ?? 'Unknown error'
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Exception while adding promotional account balance', [
                    'customer_id' => $customerId,
                    'amount' => $promotionalAccountAmount,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}
