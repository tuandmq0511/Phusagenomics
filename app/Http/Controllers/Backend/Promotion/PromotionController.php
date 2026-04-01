<?php

namespace App\Http\Controllers\Backend\Promotion;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\PromotionServiceInterface  as PromotionService;
use App\Repositories\Interfaces\PromotionRepositoryInterface as PromotionRepository;
use App\Repositories\Interfaces\LanguageRepositoryInterface as LanguageRepository;
use App\Repositories\Interfaces\SourceRepositoryInterface as SourceRepository;

use App\Http\Requests\Promotion\StorePromotionRequest;
use App\Http\Requests\Promotion\UpdatePromotionRequest;

use App\Models\Language;
use Illuminate\Support\Collection;

class PromotionController extends Controller
{
    protected $promotionService;
    protected $promotionRepository;
    protected $languageRepository;
    protected $sourceRepository;
    protected $language;

    public function __construct(
        PromotionService $promotionService,
        PromotionRepository $promotionRepository,
        LanguageRepository $languageRepository,
        SourceRepository $sourceRepository,
    ){
        $this->promotionService = $promotionService;
        $this->promotionRepository = $promotionRepository;
        $this->languageRepository = $languageRepository;
        $this->sourceRepository = $sourceRepository;
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            return $next($request);
        });
    }

    public function index(Request $request){
        $this->authorize('modules', 'promotion.index');
        $promotions = $this->promotionService->paginate($request);
      
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Promotion'
        ];
        $config['seo'] = __('messages.promotion');
        $template = 'backend.promotion.promotion.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'promotions'
        ));
    }

    public function create(){
        $this->authorize('modules', 'promotion.create');
        $sources = $this->sourceRepository->all();
        $config = $this->config();
        $config['seo'] = __('messages.promotion');
        $config['method'] = 'create';
        $template = 'backend.promotion.promotion.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'sources'
        ));
    }

    public function store(StorePromotionRequest $request){
        if($this->promotionService->create($request, $this->language)){
            return redirect()->route('promotion.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('promotion.index')->with('error', __('messages.error.create'));
    }

    

    public function edit($id){
        $this->authorize('modules', 'promotion.update');
        $promotion = $this->promotionRepository->findById($id);
        $sources = $this->sourceRepository->all();
        // dd($promotion->discountInformation);
        $config = $this->config();
        $config['seo'] = __('messages.promotion');
        $config['method'] = 'edit';
        $template = 'backend.promotion.promotion.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'promotion',
            'sources',
        ));
    }

    public function update($id, UpdatePromotionRequest $request){
        if($this->promotionService->update($id, $request, $this->language)){
            return redirect()->route('promotion.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('promotion.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'promotion.destroy');
        $config['seo'] = __('messages.promotion');
        $promotion = $this->promotionRepository->findById($id);
        $template = 'backend.promotion.promotion.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'promotion',
            'config',
        ));
    }

    public function destroy($id){
        if($this->promotionService->destroy($id)){
            return redirect()->route('promotion.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('promotion.index')->with('error', __('messages.error.delete'));
    }

    public function translate($languageId, $promotionId){
        $this->authorize('modules', 'promotion.translate');
        $promotion = $this->promotionRepository->findById($promotionId);
        $rawDescription = $promotion->description;
        $descriptions = is_array($rawDescription) ? $rawDescription : [];
        $defaultLanguageId = Language::where('canonical', 'vn')->value('id') ?: 1;

        // Backward compatible: dữ liệu cũ lưu description dạng string
        if(empty($descriptions) && is_string($rawDescription) && trim($rawDescription) !== ''){
            $descriptions[$defaultLanguageId] = $rawDescription;
        }

        // Cột trái: dữ liệu nguồn để đối chiếu (ưu tiên locale hiện tại -> VN -> ngôn ngữ đầu tiên có dữ liệu)
        $sourceDescription = $descriptions[$this->language] ?? null;
        if(empty($sourceDescription)){
            $sourceDescription = $descriptions[$defaultLanguageId] ?? null;
        }
        if(empty($sourceDescription)){
            foreach($descriptions as $desc){
                if(!empty($desc)){
                    $sourceDescription = $desc;
                    break;
                }
            }
        }

        $promotion->jsonDescription = $descriptions;
        $promotion->description = $sourceDescription ?? '';

        $promotionTranslate = new \stdClass;
        $promotionTranslate->description = $descriptions[$languageId] ?? '';


        $translate = $this->languageRepository->findById($languageId);
        $config = $this->config();
        $config['seo'] = __('messages.promotion');
        $config['method'] = 'create';
        $template = 'backend.promotion.promotion.translate';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'translate',
            'promotion',
            'promotionTranslate',
        ));
    }

    public function saveTranslate(Request $request){
        if($this->promotionService->saveTranslate($request, $this->language)){
            return redirect()->route('promotion.index')->with('success', __('messages.success.translate'));
        }
        return redirect()->route('promotion.index')->with('error', __('messages.error.translate'));
    }

    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
                'backend/plugins/datetimepicker-master/build/jquery.datetimepicker.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                'backend/plugins/datetimepicker-master/build/jquery.datetimepicker.full.js',
                'backend/library/promotion.js',
            ]
        ];
    }

}
