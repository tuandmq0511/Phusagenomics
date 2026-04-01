<?php

namespace App\Http\Controllers\Backend\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\CustomerServiceInterface  as CustomerService;
use App\Repositories\Interfaces\ProvinceRepositoryInterface  as ProvinceRepository;
use App\Repositories\Interfaces\CustomerRepositoryInterface as CustomerRepository;
use App\Repositories\Interfaces\CustomerCatalogueRepositoryInterface as CustomerCatalogueRepository;

use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\PendingRegistration;
use App\Models\Customer;

class CustomerController extends Controller
{
    protected $customerService;
    protected $provinceRepository;
    protected $customerRepository;
    protected $customerCatalogueRepository;

    public function __construct(
        CustomerService $customerService,
        ProvinceRepository $provinceRepository,
        CustomerRepository $customerRepository,
        CustomerCatalogueRepository $customerCatalogueRepository,
    ){
        $this->customerService = $customerService;
        $this->provinceRepository = $provinceRepository;
        $this->customerRepository = $customerRepository;
        $this->customerCatalogueRepository = $customerCatalogueRepository;
    }

    public function index(Request $request){
        $this->authorize('modules', 'customer.index');
        $customers = $this->customerService->paginate($request);
        

        $customerCatalogues = $this->customerCatalogueRepository->all();
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Customer'
        ];
        $config['seo'] = __('messages.customer');
        $template = 'backend.customer.customer.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'customers',
            'customerCatalogues',
        ));
    }

    public function create(){
        $this->authorize('modules', 'customer.create');
        $provinces = $this->provinceRepository->all();
        $customerCatalogues = $this->customerCatalogueRepository->all();
        $userCatalogues = app(\App\Repositories\Interfaces\UserCatalogueRepositoryInterface::class)->all();
        $distributions = app(\App\Repositories\Interfaces\DistributionRepositoryInterface::class)->all();
        // ✅ FIX: Chỉ lấy nhóm sản phẩm cấp 2 (level = 2) cho Phân công sản xuất
        $productCatalogues = \App\Models\ProductCatalogue::where('level', 2)
            ->with('product_catalogue_language')
            ->get();
        $config = $this->config();
        $config['seo'] = __('messages.customer');
        $config['method'] = 'create';
        $template = 'backend.customer.customer.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'customerCatalogues',
            'userCatalogues',
            'distributions',
            'productCatalogues',
        ));
    }

    public function store(StoreCustomerRequest $request){
        if($this->customerService->create($request)){
            return redirect()->route('customer.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('customer.index')->with('error', __('messages.error.create'));
    }

    public function edit($id){
        $this->authorize('modules', 'customer.update');
        $customer = $this->customerRepository->findById($id);
        $customer->load(['distributions', 'product_catalogues', 'user_catalogues']); // Load relationships
        $provinces = $this->provinceRepository->all();
        
        // Load wards nếu customer có province_id
        $wards = [];
        if ($customer->province_id) {
            $wards = \App\Models\Ward::where('province_code', $customer->province_id)->get();
        }
        
        // Lấy số dư quỹ tích lũy và khuyến mãi hiện tại
        $accumulatedFundService = app(\App\Services\AccumulatedFundService::class);
        $promotionalAccountService = app(\App\Services\PromotionalAccountService::class);
        $accumulatedFundBalance = $accumulatedFundService->getBalance($id);
        $promotionalAccountBalance = $promotionalAccountService->getBalance($id);
        
        $customerCatalogues = $this->customerCatalogueRepository->all();
        $userCatalogues = app(\App\Repositories\Interfaces\UserCatalogueRepositoryInterface::class)->all();
        $distributions = app(\App\Repositories\Interfaces\DistributionRepositoryInterface::class)->all();
        // ✅ FIX: Chỉ lấy nhóm sản phẩm cấp 2 (level = 2) cho Phân công sản xuất
        $productCatalogues = \App\Models\ProductCatalogue::where('level', 2)
            ->with('product_catalogue_language')
            ->get();
        $config = $this->config();
        $config['seo'] = __('messages.customer');
        $config['method'] = 'edit';
        $template = 'backend.customer.customer.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'wards',
            'customer',
            'customerCatalogues',
            'userCatalogues',
            'distributions',
            'productCatalogues',
            'accumulatedFundBalance',
            'promotionalAccountBalance',
        ));
    }

    /**
     * Kiểm tra mã khách hàng có trùng lặp không
     */
    public function checkCustomerCode($code)
    {
        try {
            $existingCustomer = $this->customerRepository->findByCode($code);
            $customerId = request('customer_id'); // ID của customer đang edit (nếu có)
            
            if ($existingCustomer) {
                // Nếu đang edit và mã trùng với chính customer đó thì OK
                if ($customerId && $existingCustomer->id == $customerId) {
                    return response()->json([
                        'available' => true,
                        'message' => 'Mã khách hàng hợp lệ'
                    ]);
                }
                
                return response()->json([
                    'available' => false,
                    'message' => 'Mã khách hàng "' . $code . '" đã tồn tại'
                ]);
            }
            
            return response()->json([
                'available' => true,
                'message' => 'Mã khách hàng có thể sử dụng'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'available' => false,
                'message' => 'Lỗi kiểm tra mã khách hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update($id, UpdateCustomerRequest $request){
        if($this->customerService->update($id, $request)){
            return redirect()->route('customer.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('customer.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'customer.destroy');
        $config['seo'] = __('messages.customer');
        $customer = $this->customerRepository->findById($id);
        $template = 'backend.customer.customer.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'customer',
            'config',
        ));
    }

    public function destroy($id){
        if($this->customerService->destroy($id)){
            return redirect()->route('customer.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('customer.index')->with('error', __('messages.error.delete'));
    }

    /**
     * Admin xác nhận email cho customer (khi khách hàng không tự xác nhận được)
     */
    public function verifyCustomerEmailByAdmin($id)
    {
        $this->authorize('modules', 'customer.update');
        
        try {
            $customer = $this->customerRepository->findById($id);
            
            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy khách hàng'
                ], 404);
            }
            
            // Kiểm tra email đã được xác nhận chưa
            if ($customer->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email này đã được xác nhận trước đó',
                    'email_verified_at' => $customer->email_verified_at->format('d/m/Y H:i:s')
                ], 400);
            }
            
            // Xác nhận email
            $customer->email_verified_at = now();
            $customer->verification_token = null; // Xóa token nếu có
            $customer->save();
            
            \Illuminate\Support\Facades\Log::info('Admin verified customer email', [
                'admin_id' => auth()->id(),
                'customer_id' => $customer->id,
                'customer_email' => $customer->email,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Email đã được xác nhận thành công',
                'email_verified_at' => $customer->email_verified_at->format('d/m/Y H:i:s')
            ]);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Admin verify customer email error: ' . $e->getMessage(), [
                'customer_id' => $id,
                'admin_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xác nhận email: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Admin xác nhận email cho pending registration (chuyển từ pending sang customer)
     */
    public function verifyPendingRegistrationByAdmin($id)
    {
        $this->authorize('modules', 'customer.create');
        
        try {
            $pendingRegistration = PendingRegistration::find($id);
            
            if (!$pendingRegistration) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đăng ký chờ xác nhận'
                ], 404);
            }
            
            // Kiểm tra token có hết hạn không
            if ($pendingRegistration->isExpired()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Link xác nhận đã hết hạn (24 giờ). Vui lòng yêu cầu khách hàng đăng ký lại.'
                ], 400);
            }
            
            // Kiểm tra email đã tồn tại trong customers chưa
            $existingCustomer = Customer::whereRaw('LOWER(email) = LOWER(?)', [$pendingRegistration->email])->first();
            if ($existingCustomer) {
                $pendingRegistration->delete();
                return response()->json([
                    'success' => false,
                    'message' => 'Email này đã được đăng ký. Vui lòng kiểm tra lại.'
                ], 400);
            }
            
            \Illuminate\Support\Facades\DB::beginTransaction();
            try {
                // Tạo mã khách hàng với lock để tránh race condition
                $latestCustomer = \Illuminate\Support\Facades\DB::table('customers')
                    ->lockForUpdate()
                    ->orderBy('id', 'desc')
                    ->first();
                
                $nextId = $latestCustomer ? $latestCustomer->id + 1 : 1;
                $customerCode = str_pad($nextId, 5, '0', STR_PAD_LEFT);
                
                // Kiểm tra code đã tồn tại chưa
                $maxRetries = 10;
                $retryCount = 0;
                while ($retryCount < $maxRetries) {
                    $existingCode = Customer::where('code', $customerCode)->lockForUpdate()->first();
                    if (!$existingCode) {
                        break;
                    }
                    $nextId++;
                    $customerCode = str_pad($nextId, 5, '0', STR_PAD_LEFT);
                    $retryCount++;
                }
                
                if ($retryCount >= $maxRetries) {
                    $maxId = Customer::max('id') ?? 0;
                    $nextId = $maxId + 1;
                    $customerCode = str_pad($nextId, 5, '0', STR_PAD_LEFT);
                }
                
                // Xử lý ward_id
                $wardId = $pendingRegistration->ward_id;
                if ($wardId == '0' || empty($wardId)) {
                    $wardId = null;
                }
                
                // Tạo tài khoản customer từ pending registration
                $customer = Customer::create([
                    'name' => $pendingRegistration->name,
                    'email' => $pendingRegistration->email,
                    'password' => $pendingRegistration->password,
                    'phone' => $pendingRegistration->phone,
                    'customer_type' => $pendingRegistration->customer_type ?? 'personal',
                    'vat_company' => $pendingRegistration->vat_company ?? $pendingRegistration->company ?? '',
                    'tax_id' => $pendingRegistration->tax_id,
                    'tax_address' => $pendingRegistration->tax_address,
                    'address' => $pendingRegistration->address,
                    'province_id' => $pendingRegistration->province_id,
                    'ward_id' => $wardId,
                    'customer_catalogue_id' => $pendingRegistration->customer_catalogue_id,
                    'code' => $customerCode,
                    'email_verified_at' => now(),
                    'verification_token' => null,
                    'publish' => 2, // Kích hoạt ngay
                ]);
                
                // Xóa pending registration
                $pendingRegistration->delete();
                
                // Dọn dẹp các pending registration đã hết hạn
                PendingRegistration::cleanupExpired();
                
                \Illuminate\Support\Facades\DB::commit();
                
                \Illuminate\Support\Facades\Log::info('Admin verified pending registration', [
                    'admin_id' => auth()->id(),
                    'pending_id' => $id,
                    'customer_id' => $customer->id,
                    'customer_email' => $customer->email,
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Xác nhận email thành công! Tài khoản khách hàng đã được tạo.',
                    'customer_id' => $customer->id,
                    'customer_code' => $customer->code
                ]);
                
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\DB::rollBack();
                throw $e;
            }
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Admin verify pending registration error: ' . $e->getMessage(), [
                'pending_id' => $id,
                'admin_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xác nhận email: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Admin xóa pending registration
     */
    public function deletePendingRegistration($id)
    {
        $this->authorize('modules', 'customer.destroy');
        
        try {
            $pendingRegistration = PendingRegistration::find($id);
            
            if (!$pendingRegistration) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy đăng ký chờ xác nhận'
                ], 404);
            }
            
            $email = $pendingRegistration->email;
            $pendingRegistration->delete();
            
            \Illuminate\Support\Facades\Log::info('Admin deleted pending registration', [
                'admin_id' => auth()->id(),
                'pending_id' => $id,
                'email' => $email,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Xóa đăng ký chờ xác nhận thành công'
            ]);
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Admin delete pending registration error: ' . $e->getMessage(), [
                'pending_id' => $id,
                'admin_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi xóa: ' . $e->getMessage()
            ], 500);
        }
    }

    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/library/location.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                
            ]
        ];
    }

}
