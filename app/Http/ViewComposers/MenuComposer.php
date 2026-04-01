<?php  
namespace App\Http\ViewComposers;

use Illuminate\View\View;
use App\Repositories\Interfaces\MenuCatalogueRepositoryInterface  as MenuCatalogueRepository;

class MenuComposer
{

    protected $language;
     protected $menuCatalogueRepository;

    public function __construct(
        MenuCatalogueRepository $menuCatalogueRepository,
        $language
    ){
        $this->menuCatalogueRepository = $menuCatalogueRepository;
        $this->language = $language;
    }

    public function compose(View $view)
    {
        // Cache menu để tránh query DB và processing phức tạp mỗi page load
        $menus = \Cache::remember("menu_lang_{$this->language}", 3600, function(){
            $agrument = $this->agrument($this->language);
            $menuCatalogue = $this->menuCatalogueRepository->findByCondition(...$agrument);
           
            $menus = [];
            $htmlType = ['main-menu'];
            if(count($menuCatalogue)){
                foreach($menuCatalogue as $key => $val){
                    $type = (in_array($val->keyword, $htmlType)) ? 'html' : 'array';
                    if($type == 'html'){
                        $menus['mobile'] = recursive($val->menus);
                    }
                    $menus[$val->keyword] = frontend_recursive_menu(recursive($val->menus), 0, 1, $type);
                }
            }
            return $menus;
        });

        $view->with('menu', $menus);
    }

    private function agrument($language){

        
        return [
            'condition' => [
                config('apps.general.defaultPublish')
            ],
            'flag' => true,
            'relation' => [
                'menus' => function($query) use ($language) {
                    $query->orderBy('order', 'desc');
                    $query->with([
                        'languages' => function($query) use ($language){
                            // Load tất cả languages để có fallback, nhưng ưu tiên language hiện tại
                            $query->orderByRaw("CASE WHEN language_id = {$language} THEN 0 ELSE 1 END");
                        }
                    ]);
                }
            ]
        ];
    }
}