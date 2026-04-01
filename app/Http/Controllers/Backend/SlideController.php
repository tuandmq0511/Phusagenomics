<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\SlideServiceInterface  as SlideService;
use App\Repositories\Interfaces\SlideRepositoryInterface as SlideRepository;
use App\Models\Language;
use App\Http\Requests\Slide\StoreSlideRequest;
use App\Http\Requests\Slide\UpdateSlideRequest;

class SlideController extends Controller
{
    protected $slideService;
    protected $slideRepository;
    protected $language;

    public function __construct(
        SlideService $slideService,
        SlideRepository $slideRepository,
    ){
        $this->slideService = $slideService;
        $this->slideRepository = $slideRepository;
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            return $next($request);
        });
    }

    private function resolveLanguageIdFromRequest(Request $request): int
    {
        $languageId = (int) $request->query('languageId', 0);
        if ($languageId > 0 && Language::query()->whereKey($languageId)->exists()) {
            return $languageId;
        }
        return (int) $this->language;
    }

    public function index(Request $request){
        $this->authorize('modules', 'slide.index');
        $slides = $this->slideService->paginate($request);
        // dd($slides);
      
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/library/slide.js',
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
                'backend/css/slide-video.css'
            ],
            'model' => 'Slide'
        ];
        $config['seo'] = __('messages.slide');
        $config['language'] = $this->language;
        $config['fallback_language_id'] = Language::where('canonical', 'vn')->value('id') ?: 1;
        // $template = 'backend.slide.slide.index';
        $template = 'backend.slide.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'slides'
        ));
    }

    public function create(){
        $this->authorize('modules', 'slide.create');
        $config = $this->config();
        $config['seo'] = __('messages.slide');
        $config['method'] = 'create';
        $config['language'] = $this->language;
        $template = 'backend.slide.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
        ));
    }

    public function store(StoreSlideRequest $request){
        if($this->slideService->create($request, $this->language)){
            return redirect()->route('slide.index')->with('success', __('messages.success.create'));
        }
        return redirect()->back()->withInput()->with('error', __('messages.error.create'));
    }

    public function edit(Request $request, $id){
        $this->authorize('modules', 'slide.update');
        $this->language = $this->resolveLanguageIdFromRequest($request);
        $slide = $this->slideRepository->findById($id);
        $slideItemData = [];
        $slideItems = is_array($slide->item) ? $slide->item : [];
        $defaultLanguageId = Language::where('canonical', 'vn')->value('id') ?: 1;

        // 1) ưu tiên ngôn ngữ hiện tại
        if(isset($slideItems[$this->language]) && is_array($slideItems[$this->language]) && !empty($slideItems[$this->language])){
            $slideItemData = $slideItems[$this->language];
        }
        // 2) fallback về tiếng Việt
        elseif(isset($slideItems[$defaultLanguageId]) && is_array($slideItems[$defaultLanguageId]) && !empty($slideItems[$defaultLanguageId])){
            $slideItemData = $slideItems[$defaultLanguageId];
        }
        // 3) fallback về ngôn ngữ đầu tiên có dữ liệu
        else{
            foreach($slideItems as $langItems){
                if(is_array($langItems) && !empty($langItems)){
                    $slideItemData = $langItems;
                    break;
                }
            }
        }

        $slideItem = $this->slideService->converSlideArray($slideItemData);


        $config = $this->config();
        $config['seo'] = __('messages.slide');
        $config['method'] = 'edit';
        $config['language'] = $this->language;
        $config['fallback_language_id'] = $defaultLanguageId;
        $template = 'backend.slide.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'slide',
            'slideItem',
        ));
    }

    public function update($id, UpdateSlideRequest $request){
        $this->language = $this->resolveLanguageIdFromRequest($request);
        if($this->slideService->update($id, $request, $this->language)){
            return redirect()->route('slide.index')->with('success', __('messages.success.update'));
        }
        return redirect()->back()->withInput()->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'slide.destroy');
        $config['seo'] = __('messages.slide');
        $slide = $this->slideRepository->findById($id);
        $template = 'backend.slide.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'slide',
            'config',
        ));
    }

    public function destroy($id){
        if($this->slideService->destroy($id)){
            return redirect()->route('slide.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('slide.index')->with('error', __('messages.error.delete'));
    }

    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
                'backend/css/slide-video.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/slide.js',
                
            ]
        ];
    }

}
