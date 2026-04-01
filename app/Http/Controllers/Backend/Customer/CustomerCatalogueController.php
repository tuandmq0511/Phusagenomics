<?php

namespace App\Http\Controllers\Backend\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\CustomerCatalogueServiceInterface  as CustomerCatalogueService;
use App\Repositories\Interfaces\CustomerCatalogueRepositoryInterface  as CustomerCatalogueRepository;
use App\Http\Requests\Customer\StoreCustomerCatalogueRequest;
use App\Models\PartnerCreditSetting;
use App\Models\Language;
use App\Models\CustomerCatalogue;
use Illuminate\Support\Str;

class CustomerCatalogueController extends Controller
{
    protected $customerCatalogueService;
    protected $customerCatalogueRepository;
    protected $language;

    public function __construct(
        CustomerCatalogueService $customerCatalogueService,
        CustomerCatalogueRepository $customerCatalogueRepository,
    ){
        $this->middleware(function ($request, $next) {
            $locale = app()->getLocale();
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language?->id ?? 1;
            return $next($request);
        });
        $this->customerCatalogueService = $customerCatalogueService;
        $this->customerCatalogueRepository = $customerCatalogueRepository;
    }

    public function index(Request $request){
        $this->authorize('modules', 'customer.catalogue.index');
        $customerCatalogues = $this->customerCatalogueService->paginate($request);
        foreach ($customerCatalogues as $item) {
            $translated = $item->languages->firstWhere('id', $this->language);
            $item->translated_name = $translated?->pivot?->name ?? $item->name;
            $item->translated_description = $translated?->pivot?->description ?? $item->description;
        }
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'CustomerCatalogue',
        ];
        $config['seo'] = __('messages.customerCatalogue');
        $template = 'backend.customer.catalogue.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'customerCatalogues'
        ));
    }

    public function create(){
        $this->authorize('modules', 'customer.catalogue.create');
        $config['seo'] = __('messages.customerCatalogue');
        $config['method'] = 'create';
        $template = 'backend.customer.catalogue.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
        ));
    }

    public function store(StoreCustomerCatalogueRequest $request){
        if($this->customerCatalogueService->create($request)){
            $created = CustomerCatalogue::latest('id')->first();
            if ($created) {
                $this->syncLanguageData($created, $request);
            }
            // Cập nhật cấu hình cộng tiền đối tác nếu là nhóm "TK Đối Tác"
            if($request->name == 'TK Đối Tác'){
                $this->updatePartnerCreditSettings($request);
            }
            return redirect()->route('customer.catalogue.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('customer.catalogue.index')->with('error', __('messages.error.create'));
    }

    public function edit($id){
        $this->authorize('modules', 'customer.catalogue.update');
        $customerCatalogue = $this->customerCatalogueRepository->getCustomerCatalogueById($id, $this->language) 
            ?? $this->customerCatalogueRepository->findById($id);
        $config['seo'] = __('messages.customerCatalogue');
        $config['method'] = 'edit';
        $template = 'backend.customer.catalogue.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'customerCatalogue',
        ));
    }

    public function update($id, StoreCustomerCatalogueRequest $request){
        if($this->customerCatalogueService->update($id, $request)){
            $model = CustomerCatalogue::find($id);
            if ($model) {
                $this->syncLanguageData($model, $request);
            }
            // Cập nhật cấu hình cộng tiền đối tác nếu là nhóm "TK Đối Tác"
            if($request->name == 'TK Đối Tác'){
                $this->updatePartnerCreditSettings($request);
            }
            return redirect()->route('customer.catalogue.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('customer.catalogue.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'customer.catalogue.destroy');
        $config['seo'] = __('messages.customerCatalogue');
        $customerCatalogue = $this->customerCatalogueRepository->findById($id);
        $template = 'backend.customer.catalogue.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'customerCatalogue',
            'config',
        ));
    }

    public function destroy($id){
        if($this->customerCatalogueService->destroy($id)){
            return redirect()->route('customer.catalogue.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('customer.catalogue.index')->with('error', __('messages.error.delete'));
    }

    /**
     * Cập nhật cấu hình cộng tiền đối tác
     */
    private function updatePartnerCreditSettings($request){
        try {
            // Cập nhật số tiền cộng hàng tháng
            if($request->has('monthly_credit_amount')){
                PartnerCreditSetting::setSetting('partner_monthly_credit_amount', $request->monthly_credit_amount, 'Số tiền cộng hàng tháng cho đối tác', 'number');
            }

            // Cập nhật trạng thái bật/tắt
            if($request->has('monthly_credit_enabled')){
                $enabled = $request->monthly_credit_enabled ? '1' : '0';
                PartnerCreditSetting::setSetting('partner_credit_enabled', $enabled, 'Bật/tắt chức năng cộng tiền tự động', 'boolean');
            } else {
                PartnerCreditSetting::setSetting('partner_credit_enabled', '0', 'Bật/tắt chức năng cộng tiền tự động', 'boolean');
            }

            // Cập nhật ngày cộng tiền
            if($request->has('monthly_credit_day')){
                PartnerCreditSetting::setSetting('partner_credit_day', $request->monthly_credit_day, 'Ngày cộng tiền trong tháng', 'number');
            }

            // Cập nhật giờ cộng tiền
            if($request->has('monthly_credit_time')){
                PartnerCreditSetting::setSetting('partner_credit_time', $request->monthly_credit_time, 'Giờ cộng tiền', 'string');
            }

        } catch (\Exception $e) {
            \Log::error('Lỗi khi cập nhật cấu hình cộng tiền đối tác: ' . $e->getMessage());
        }
    }

    private function syncLanguageData(CustomerCatalogue $customerCatalogue, Request $request): void
    {
        $languageId = $this->language ?? 1;
        if (!$languageId) {
            return;
        }

        $name = $request->input('name');
        $description = $request->input('description');
        $payload = [
            'name' => $name,
            'description' => $description,
            'content' => null,
            'canonical' => Str::slug((string) $name),
            'meta_title' => $name,
            'meta_keyword' => $name,
            'meta_description' => $description,
            'url' => null,
        ];

        $exists = $customerCatalogue->languages()->where('language_id', $languageId)->exists();
        if ($exists) {
            $customerCatalogue->languages()->updateExistingPivot($languageId, $payload);
            return;
        }
        $customerCatalogue->languages()->attach($languageId, $payload);
    }

}
