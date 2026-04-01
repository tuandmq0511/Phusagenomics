<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\LanguageServiceInterface  as LanguageService;
use App\Repositories\Interfaces\LanguageRepositoryInterface  as LanguageRepository;
use App\Http\Requests\Language\StoreLanguageRequest;
use App\Http\Requests\Language\UpdateLanguageRequest;
use App\Http\Requests\TranslateRequest;

class LanguageController extends Controller
{
    protected $languageService;
    protected $languageRepository;

    public function __construct(
        LanguageService $languageService,
        LanguageRepository $languageRepository
    ){
        $this->languageService = $languageService;
        $this->languageRepository = $languageRepository;
    }

    public function index(Request $request){
        $this->authorize('modules', 'language.index');
        $langs = $this->languageService->paginate($request);

        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Language',
        ];
        $config['seo'] = __('messages.language.index.title');
        $template = 'backend.language.index';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'langs'
        ));
    }

    public function create(){
        $this->authorize('modules', 'language.create');
        $config = $this->configData();
        $config['seo'] = __('messages.language.create.title');
        $config['method'] = 'create';
        $config['model'] = 'Language';
        $template = 'backend.language.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
        ));
    }

    public function store(StoreLanguageRequest $request){
        if($this->languageService->store($request)){
            return redirect()->route('language.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('language.index')->with('error', __('messages.error.create'));
    }

    public function edit($id){
        $this->authorize('modules', 'language.update');
        $language = $this->languageRepository->findById($id);
        $config = $this->configData();
        $config['seo'] = __('messages.language.edit.title');
        $config['method'] = 'edit';
        $config['model'] = 'Language';
        $template = 'backend.language.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'language',
        ));
    }

    public function update($id, UpdateLanguageRequest $request){
        if($this->languageService->update($id, $request)){
            return redirect()->route('language.index')->with('success', __('messages.success.update'));
        }
        return redirect()->route('language.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'language.destroy');
        $config['seo'] = __('messages.language.delete.title');
        $language = $this->languageRepository->findById($id);
        $template = 'backend.language.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'language',
            'config',
        ));
    }

    public function destroy($id){
        if($this->languageService->destroy($id)){
            return redirect()->route('language.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('language.index')->with('error', __('messages.error.delete'));
    }

    private function configData(){
        return [
            'js' => [
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
            ],
          
        ];
    }

    public function swicthBackendLanguage($id){
        $language = $this->languageRepository->findById($id);
        if($this->languageService->switch($id)){
            session(['app_locale' => $language->canonical]);
            \App::setLocale($language->canonical);
        }
        return redirect()->back();
    }

    public function translate($id = 0, $languageId = 0, $model = ''){
        $repositoryInstance = $this->respositoryInstance($model);
        $languageInstance = $this->respositoryInstance('Language');
        $currentLanguage = $languageInstance->findByCondition([
            ['canonical' , '=', session('app_locale')]
        ]);
        $method = 'get'.$model.'ById';
        
        $object = $repositoryInstance->{$method}($id, $currentLanguage->id);
        $objectTransate = $repositoryInstance->{$method}($id, $languageId);

        $this->authorize('modules', 'language.translate');
        $config = [
            'js' => [
                'backend/plugins/ckeditor/ckeditor.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                'backend/library/seo.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ]
        ];
        $option = [
            'id' => $id,
            'languageId' => $languageId,
            'model' => $model,
        ];
        $config['seo'] = __('messages.language.translate.title');
        $template = 'backend.language.translate';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'object',
            'objectTransate',
            'option',
        ));
    }

    public function storeTranslate(TranslateRequest $request){
        $option = $request->input('option');
        if($this->languageService->saveTranslate($option, $request)){
            return redirect()->to($this->resolveIndexRoute($option['model'] ?? ''))
                ->with('success', __('messages.success.update'));
        }
        return redirect()->back()->with('error', __('messages.error.request_fail'));
    }

    private function resolveIndexRoute(string $model): string
    {
        $map = [
            'Product'                 => 'product.index',
            'ProductCatalogue'        => 'product.catalogue.index',
            'Post'                    => 'post.index',
            'PostCatalogue'           => 'post.catalogue.index',
            'Device'                  => 'device.index',
            'Lab'                     => 'lab.index',
            'Location'                => 'location.index',
            'Source'                  => 'source.index',
            'CustomerCatalogue'       => 'customer.catalogue.index',
            'ChemicalSupply'          => 'chemical-supplies.index',
            'AccumulatedFundPromotion' => 'admin.accumulated-fund.index',
        ];

        $routeName = $map[$model] ?? null;

        if ($routeName && \Route::has($routeName)) {
            return route($routeName);
        }

        return url()->previous();
    }

    private function respositoryInstance($model){
        $repositoryNamespace = '\App\Repositories\\' . ucfirst($model) . 'Repository';
        if (class_exists($repositoryNamespace)) {
            $repositoryInstance = app($repositoryNamespace);
        }
        return $repositoryInstance ?? null;
    }

}
