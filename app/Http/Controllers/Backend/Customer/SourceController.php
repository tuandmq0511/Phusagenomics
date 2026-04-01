<?php

namespace App\Http\Controllers\Backend\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\SourceServiceInterface  as SourceService;
use App\Repositories\Interfaces\SourceRepositoryInterface as SourceRepository;
use App\Repositories\Interfaces\LanguageRepositoryInterface as LanguageRepository;

use App\Http\Requests\Source\StoreSourceRequest;
use App\Http\Requests\Source\UpdateSourceRequest;

use App\Models\Language;
use App\Models\Source;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SourceController extends Controller
{
    protected $sourceService;
    protected $sourceRepository;
    protected $languageRepository;
    protected $language;

    public function __construct(
        SourceService $sourceService,
        SourceRepository $sourceRepository,
        LanguageRepository $languageRepository,
    ){
        $this->sourceService = $sourceService;
        $this->sourceRepository = $sourceRepository;
        $this->languageRepository = $languageRepository;
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            return $next($request);
        });
    }

    public function index(Request $request){
        $this->authorize('modules', 'source.index');
        $sources = $this->sourceService->paginate($request);
        foreach ($sources as $item) {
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
            'model' => 'Source'
        ];
        $config['seo'] = __('messages.source');
        $template = 'backend.source.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'sources'
        ));
    }

    public function create(){
        $this->authorize('modules', 'source.create');
        $config = $this->config();
        $config['seo'] = __('messages.source');
        $config['method'] = 'create';
        $template = 'backend.source.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            
        ));
    }

    public function store(StoresourceRequest $request){
        if($this->sourceService->create($request, $this->language)){
            $created = Source::latest('id')->first();
            if ($created) {
                $this->syncLanguageData($created, $request);
            }
            return redirect()->route('source.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('source.index')->with('error', __('messages.error.create'));
    }

    

    public function edit($id){
        $this->authorize('modules', 'source.update');
        $source = $this->sourceRepository->getSourceById($id, $this->language) ?? $this->sourceRepository->findById($id);
        $config = $this->config();
        $config['seo'] = __('messages.source');
        $config['method'] = 'edit';
        $template = 'backend.source.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'source',
        ));
    }

    public function update($id, UpdatesourceRequest $request){
        if($this->sourceService->update($id, $request, $this->language)){
            $model = Source::find($id);
            if ($model) {
                $this->syncLanguageData($model, $request);
            }
            return redirect()->route('source.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('source.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'source.destroy');
        $config['seo'] = __('messages.source');
        $source = $this->sourceRepository->findById($id);
        $template = 'backend.source.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'source',
            'config',
        ));
    }

    public function destroy($id){
        if($this->sourceService->destroy($id)){
            return redirect()->route('source.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('source.index')->with('error', __('messages.error.delete'));
    }

    
    private function config(){
        return [
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'js' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                'backend/library/source.js',
                'backend/plugins/ckeditor/ckeditor.js',
            ]
        ];
    }

    private function syncLanguageData(Source $source, Request $request): void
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

        $exists = $source->languages()->where('language_id', $languageId)->exists();
        if ($exists) {
            $source->languages()->updateExistingPivot($languageId, $payload);
            return;
        }
        $source->languages()->attach($languageId, $payload);
    }

}
