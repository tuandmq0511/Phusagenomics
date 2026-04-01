<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\DistributionServiceInterface  as DistributionService;
use App\Repositories\Interfaces\DistributionRepositoryInterface as DistributionRepository;

use App\Repositories\Interfaces\ProvinceRepositoryInterface as ProvinceRepository;

use App\Http\Requests\Distribution\StoreDistributionRequest;
use App\Http\Requests\Distribution\UpdateDistributionRequest;

use App\Models\Language;
use Illuminate\Support\Collection;

class DistributionController extends Controller
{
    protected $distributionService;
    protected $distributionRepository;
    protected $provinceRepository;

    public function __construct(
        DistributionService $distributionService,
        DistributionRepository $distributionRepository,
        ProvinceRepository $provinceRepository,
    ){
        $this->distributionService = $distributionService;
        $this->distributionRepository = $distributionRepository;
        $this->provinceRepository = $provinceRepository;
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            return $next($request);
        });
    }

    public function index(Request $request){
        $this->authorize('modules', 'distribution.index');
        $distributions = $this->distributionService->paginate($request);
      
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Distribution'
        ];
        $config['seo'] = __('messages.distribution');
        $template = 'backend.distribution.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'distributions'
        ));
    }

    public function create(){
        $this->authorize('modules', 'distribution.create');

        $provinces = $this->provinceRepository->all();
        
        // Lấy danh sách tỉnh/thành phố đã được gán cho các Vùng KV khác
        $assignedProvinceIds = \App\Models\Distribution::where('publish', 2)
            ->whereNotNull('province_ids')
            ->get()
            ->flatMap(function($distribution) {
                if ($distribution->province_ids && is_array($distribution->province_ids)) {
                    return array_map(function($id) {
                        return str_pad($id, 2, '0', STR_PAD_LEFT);
                    }, $distribution->province_ids);
                }
                return [];
            })
            ->unique()
            ->values()
            ->toArray();
        
        $config = $this->config();
        $config['seo'] = __('messages.distribution');
        $config['method'] = 'create';
        $template = 'backend.distribution.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'assignedProvinceIds'
        ));
    }

    public function store(StoreDistributionRequest $request){
        if($this->distributionService->create($request, $this->language)){
            return redirect()->route('distribution.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('distribution.index')->with('error', __('messages.error.create'));
    }

    

    public function edit($id){
        $this->authorize('modules', 'distribution.update');
        $distribution = $this->distributionRepository->findById($id);
        $provinces = $this->provinceRepository->all();
        
        // Load wards nếu distribution có province_id
        $wards = [];
        if ($distribution->province_id) {
            $wards = \App\Models\Ward::where('province_code', $distribution->province_id)->get();
        }
        
        // Lấy danh sách tỉnh/thành phố đã được gán cho các Vùng KV khác (loại trừ Vùng KV hiện tại)
        $currentProvinceIds = [];
        if ($distribution->province_ids && is_array($distribution->province_ids)) {
            $currentProvinceIds = array_map(function($id) {
                return str_pad($id, 2, '0', STR_PAD_LEFT);
            }, $distribution->province_ids);
        }
        
        $assignedProvinceIds = \App\Models\Distribution::where('publish', 2)
            ->where('id', '!=', $id)
            ->whereNotNull('province_ids')
            ->get()
            ->flatMap(function($dist) {
                if ($dist->province_ids && is_array($dist->province_ids)) {
                    return array_map(function($id) {
                        return str_pad($id, 2, '0', STR_PAD_LEFT);
                    }, $dist->province_ids);
                }
                return [];
            })
            ->unique()
            ->values()
            ->toArray();
        
        $config = $this->config();
        $config['seo'] = __('messages.distribution');
        $config['method'] = 'edit';
        $template = 'backend.distribution.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'provinces',
            'wards',
            'distribution',
            'assignedProvinceIds',
            'currentProvinceIds'
        ));
    }

    public function update($id, UpdateDistributionRequest $request){
        if($this->distributionService->update($id, $request, $this->language)){
            return redirect()->route('distribution.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('distribution.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'distribution.destroy');
        $config['seo'] = __('messages.distribution');
        $distribution = $this->distributionRepository->findById($id);
        $template = 'backend.distribution.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'distribution',
            'config',
        ));
    }

    public function destroy($id){
        if($this->distributionService->destroy($id)){
            return redirect()->route('distribution.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('distribution.index')->with('error', __('messages.error.delete'));
    }

    
    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/library/location.js',
            ]
        ];
    }

}
