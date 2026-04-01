<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\FrontendController;
use Illuminate\Http\Request;
use App\Models\Language;
use App\Models\Router;
use App\Repositories\Interfaces\RouterRepositoryInterface as RouterRepository;

class RouterController extends FrontendController
{
    protected $routerRepository;
    protected $router;

    public function __construct(
        RouterRepository $routerRepository,
    ){
        $this->routerRepository = $routerRepository;
        parent::__construct(); 
    }


    public function index(string $canonical = '', Request $request){
        $this->getRouter($canonical);
        if(!is_null($this->router) && !empty($this->router)){
            $method = 'index';
            $controller = app($this->router->controllers);
            if ($controller instanceof FrontendController) {
                $controller->ensureFrontendContext();
            }
            echo $controller->{$method}($this->router->module_id, $request);
        }else{
            abort(404);
        }
    }

    public function page(string $canonical = '', $page = 1, Request $request){
        $this->getRouter($canonical);
        $page = (!isset($page)) ? 1 : $page;
        if(!is_null($this->router) && !empty($this->router)){
            $method = 'index';
            $controller = app($this->router->controllers);
            if ($controller instanceof FrontendController) {
                $controller->ensureFrontendContext();
            }
            echo $controller->{$method}($this->router->module_id, $request, $page);
        }else{
            abort(404);
        }
    }

    public function getRouter($canonical){
        $norm = is_string($canonical) ? normalize_internal_canonical($canonical) : $canonical;

        // Tìm router với ngôn ngữ hiện tại (slug đã chuẩn hóa; khớp cả bản ghi còn NBSP trong DB)
        $this->router = $this->routerRepository->findByCondition(
            [
                ['canonical', '=', $norm],
                ['language_id', '=', $this->language]
            ]
        );
        if (is_null($this->router) && is_string($norm)) {
            $this->router = $this->findRouterByNormalizedCanonical($norm, (int) $this->language);
        }
        
        // Nếu không tìm thấy, fallback về ngôn ngữ Việt theo canonical (không giả định id = 1).
        if(is_null($this->router)){
            $viLanguageId = Language::query()
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(TRIM(canonical)) IN (?, ?, ?)', ['vn', 'vi', 'vietnamese'])
                ->value('id');

            if (!$viLanguageId) {
                $viLanguageId = Language::query()
                    ->whereNull('deleted_at')
                    ->where('current', 1)
                    ->value('id');
            }

            if (!$viLanguageId) {
                $viLanguageId = Language::query()->value('id');
            }

            $this->router = $this->routerRepository->findByCondition(
                [
                    ['canonical', '=', $norm],
                    ['language_id', '=', (int) $viLanguageId]
                ]
            );
            if (is_null($this->router) && is_string($norm)) {
                $this->router = $this->findRouterByNormalizedCanonical($norm, (int) $viLanguageId);
            }
        }

        // Fallback cuối: nếu canonical tồn tại ở bất kỳ ngôn ngữ nào thì vẫn resolve được trang.
        if (is_null($this->router)) {
            $this->router = $this->routerRepository->findByCondition([
                ['canonical', '=', $norm],
            ]);
            if (is_null($this->router) && is_string($norm)) {
                $this->router = $this->findRouterByNormalizedCanonical($norm, null);
            }
        }
    }

    /**
     * Khớp router khi cột canonical trong DB còn ký tự NBSP/khoảng trắng lạ (khác chuỗi literal đã chuẩn hóa).
     */
    protected function findRouterByNormalizedCanonical(string $norm, ?int $languageId = null): ?Router
    {
        $query = Router::query()->whereNotNull('canonical');
        if ($languageId !== null) {
            $query->where('language_id', $languageId);
        }
        foreach ($query->cursor() as $router) {
            if (normalize_internal_canonical((string) $router->canonical) === $norm) {
                return $router;
            }
        }

        return null;
    }
}
