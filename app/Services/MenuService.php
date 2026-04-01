<?php

namespace App\Services;

use App\Services\Interfaces\MenuServiceInterface;
use App\Services\BaseService;
use App\Helpers\CacheHelper;
use App\Repositories\Interfaces\MenuRepositoryInterface as MenuRepository;
use App\Repositories\Interfaces\MenuCatalogueRepositoryInterface as MenuCatalogueRepository;
use App\Repositories\Interfaces\RouterRepositoryInterface as RouterRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Classes\Nestedsetbie;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Language;

/**
 * Class MenuService
 * @package App\Services
 */
class MenuService extends BaseService implements MenuServiceInterface
{
    protected $menuRepository;
    protected $menuCatalogueRepository;
    protected $nestedset;
    protected $routerRepository;
    
    public function __construct(
        MenuRepository $menuRepository,
        MenuCatalogueRepository $menuCatalogueRepository,
        RouterRepository $routerRepository,
    ){
        $this->menuRepository = $menuRepository;
        $this->menuCatalogueRepository = $menuCatalogueRepository;
        $this->routerRepository = $routerRepository;
    }

    private function initialize($languageId){
        $this->nestedset = new Nestedsetbie([
            'table' => 'menus',
            'foreignkey' => 'menu_id',
            'isMenu' => TRUE,
            'language_id' =>  $languageId ,
        ]);
    }

    public function paginate($request, $languageId){
        return [];
    }

    public function save($request, $languageId){
        DB::beginTransaction();
        try{
            $payload = $request->only('menu', 'menu_catalogue_id');
            
            // Lấy danh sách menu IDs từ request (các menu items còn lại sau khi xóa)
            $menuIdsInRequest = [];
            if(isset($payload['menu']['id']) && is_array($payload['menu']['id']) && count($payload['menu']['id'])){
                foreach($payload['menu']['id'] as $key => $menuId){
                    if($menuId > 0){ // Chỉ lấy các menu đã tồn tại (id > 0)
                        $menuIdsInRequest[] = (int)$menuId;
                    }
                }
            }
            
            // Lấy tất cả menu items hiện có của menu catalogue (parent_id = 0)
            $existingMenus = $this->menuRepository->findByCondition([
                ['menu_catalogue_id', '=', $payload['menu_catalogue_id']],
                ['parent_id', '=', 0]
            ], TRUE); // TRUE để lấy collection thay vì single object
            
            // Xóa các menu items không có trong request
            if($existingMenus && $existingMenus->count() > 0){
                foreach($existingMenus as $existingMenu){
                    if(!in_array($existingMenu->id, $menuIdsInRequest)){
                        // Xóa menu và tất cả children của nó
                        $this->menuRepository->forceDeleteByCondition([
                            ['lft', '>=', $existingMenu->lft],
                            ['rgt', '<=', $existingMenu->rgt],
                        ]);
                    }
                }
            }
            
            // Xử lý các menu items trong request (tạo mới hoặc cập nhật)
            if(isset($payload['menu']['name']) && count($payload['menu']['name'])){
                foreach($payload['menu']['name'] as $key => $val){
                    $menuId = $payload['menu']['id'][$key];
                    // Lấy user_id từ guard 'web' (admin user), nếu không có thì dùng guard mặc định
                    $userId = Auth::guard('web')->check() ? Auth::guard('web')->id() : (Auth::check() ? Auth::id() : null);
                    if (!$userId) {
                        throw new \Exception('Không tìm thấy user đăng nhập. Vui lòng đăng nhập lại.');
                    }
                    
                    // Kiểm tra user tồn tại trong bảng users
                    if (!User::find($userId)) {
                        throw new \Exception('User ID ' . $userId . ' không tồn tại trong hệ thống. Vui lòng đăng nhập lại.');
                    }
                    
                    $menuArray = [
                        'menu_catalogue_id' => $payload['menu_catalogue_id'],
                        'order' => (int)$payload['menu']['order'][$key],
                        'user_id' => $userId,
                    ];
                    if($menuId == 0){
                        $menuSave = $this->menuRepository->create($menuArray); 
                    }else{
                        $menuSave = $this->menuRepository->update($menuId, $menuArray);
                        if($menuSave->rgt - $menuSave->lft > 1){
                            $this->menuRepository->updateByWhere(
                                [
                                    ['lft', '>', $menuSave->lft],
                                    ['rgt', '<', $menuSave->rgt],
                                ], ['menu_catalogue_id' => $payload['menu_catalogue_id']]
                            );
                        }
                    }
                    if($menuSave->id > 0){
                        $menuSave->languages()->detach([$languageId, $menuSave->id]);
                        $payloadLanguage = [
                            'language_id' => $languageId,
                            'name' => $val,
                            'canonical' => $payload['menu']['canonical'][$key]
                        ];
                        $this->menuRepository->createPivot($menuSave, $payloadLanguage, 'languages');
                    }
                }
            }
            
            $this->initialize($languageId);
            $this->nestedset();

            DB::commit();
            CacheHelper::clearMenuCache();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function saveChildren($request, $languageId, $menu){
        DB::beginTransaction();
        try{
            $payload = $request->only('menu');
            
            // Lấy danh sách menu IDs từ request (các menu items còn lại sau khi xóa)
            $menuIdsInRequest = [];
            if(isset($payload['menu']['id']) && is_array($payload['menu']['id']) && count($payload['menu']['id'])){
                foreach($payload['menu']['id'] as $key => $menuId){
                    if($menuId > 0){ // Chỉ lấy các menu đã tồn tại (id > 0)
                        $menuIdsInRequest[] = (int)$menuId;
                    }
                }
            }
            
            // Lấy tất cả menu items con hiện có của menu parent
            $existingMenus = $this->menuRepository->findByCondition([
                ['menu_catalogue_id', '=', $menu->menu_catalogue_id],
                ['parent_id', '=', $menu->id]
            ], TRUE); // TRUE để lấy collection thay vì single object
            
            // Xóa các menu items không có trong request
            if($existingMenus && $existingMenus->count() > 0){
                foreach($existingMenus as $existingMenu){
                    if(!in_array($existingMenu->id, $menuIdsInRequest)){
                        // Xóa menu và tất cả children của nó
                        $this->menuRepository->forceDeleteByCondition([
                            ['lft', '>=', $existingMenu->lft],
                            ['rgt', '<=', $existingMenu->rgt],
                        ]);
                    }
                }
            }
            
            // Xử lý các menu items trong request (tạo mới hoặc cập nhật)
            if(isset($payload['menu']['name']) && count($payload['menu']['name'])){
                foreach($payload['menu']['name'] as $key => $val){
                    $menuId = $payload['menu']['id'][$key];
                    // Lấy user_id từ guard 'web' (admin user), nếu không có thì dùng guard mặc định
                    $userId = Auth::guard('web')->check() ? Auth::guard('web')->id() : (Auth::check() ? Auth::id() : null);
                    if (!$userId) {
                        throw new \Exception('Không tìm thấy user đăng nhập. Vui lòng đăng nhập lại.');
                    }
                    
                    // Kiểm tra user tồn tại trong bảng users
                    if (!User::find($userId)) {
                        throw new \Exception('User ID ' . $userId . ' không tồn tại trong hệ thống. Vui lòng đăng nhập lại.');
                    }
                    
                    $menuArray = [
                        'menu_catalogue_id' => $menu->menu_catalogue_id,
                        'parent_id' => $menu->id,
                        'order' => (int)$payload['menu']['order'][$key],
                        'user_id' => $userId,
                    ];

                    if($menuId == 0){
                        $menuSave = $this->menuRepository->create($menuArray); 
                    }else{
                        $menuSave = $this->menuRepository->update($menuId, $menuArray);
                    }
                    if($menuSave->id > 0){
                        $menuSave->languages()->detach([$languageId, $menuSave->id]);
                        $payloadLanguage = [
                            'language_id' => $languageId,
                            'name' => $val,
                            'canonical' => $payload['menu']['canonical'][$key]
                        ];
                        $this->menuRepository->createPivot($menuSave, $payloadLanguage, 'languages');
                    }
                }
            }
            
            $this->initialize($languageId);
            $this->nestedset();
            
            DB::commit();
            CacheHelper::clearMenuCache();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function dragUpdate(array $json = [], int $menuCatalogueId = 0, int $languageId = 1 ,$parentId = 0){
        if(count($json)){
            foreach($json as $key => $val){
                $update = [
                    'order' => count($json) - $key,
                    'parent_id' => $parentId,
                ];

                $menu = $this->menuRepository->update($val['id'], $update);
                if(isset($val['children']) && count($val['children'])){
                    $this->dragUpdate($val['children'], $menuCatalogueId, $languageId,$val['id']);
                }
            }
        }
        $this->initialize($languageId);
        $this->nestedset();
        CacheHelper::clearMenuCache();
    }

    public function destroy($id){
        DB::beginTransaction();
        try{
            $this->menuRepository->forceDeleteByCondition([
                ['menu_catalogue_id', '=', $id],
            ]);
            $this->menuCatalogueRepository->forceDelete($id);
            DB::commit();
            CacheHelper::clearMenuCache();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function destroyMenu($id, $languageId){
        DB::beginTransaction();
        try{
            $menu = $this->menuRepository->findById($id);
            $this->menuRepository->forceDeleteByCondition([
                ['lft', '>=', $menu->lft],
                ['lft', '<=', $menu->rgt],
            ]);
            $this->initialize($languageId);
            $this->nestedset();
            DB::commit();
            CacheHelper::clearMenuCache();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function getAndConvertMenu($menu = null, $language = 1): array{
        $fallbackLanguage = Language::where('canonical', 'vn')->value('id') ?: $language;
        $languageIds = array_values(array_unique(array_filter([$language, $fallbackLanguage])));
        $menuList = $this->menuRepository->findByCondition([
            ['parent_id', '=', $menu->id]
            ], TRUE, [
            'languages' => function($query) use ($languageIds) {
                $query->whereIn('language_id', $languageIds);
            }
        ]);
        return $this->convertMenu($menuList, $language, $fallbackLanguage);
    }

    public function convertMenu($menuList = null, ?int $currentLanguageId = null, ?int $fallbackLanguageId = null){
        $temp = [];
        $fields = ['name', 'canonical', 'order', 'id'];
        $currentLanguageId = $currentLanguageId ?: (Language::where('canonical', app()->getLocale())->value('id') ?: 1);
        $fallbackLanguageId = $fallbackLanguageId ?: (Language::where('canonical', 'vn')->value('id') ?: $currentLanguageId);
        if(count($menuList)){
            foreach($menuList as $key => $val){
                $selectedLanguage = $val->languages->firstWhere('id', $currentLanguageId)
                    ?: $val->languages->firstWhere('id', $fallbackLanguageId)
                    ?: $val->languages->first();
                foreach($fields as $field){
                    if($field == 'name' || $field == 'canonical'){
                        $temp[$field][] = $selectedLanguage?->pivot?->{$field} ?? '';
                    }else{
                        $temp[$field][] = $val->{$field};
                    }
                }
            }
        }
        return $temp;
    }

    public function findMenuItemTranslate($menus, int $currentLanguage = 1, int $languageId = 1){
        $output = [];
        if(count($menus)){
            foreach($menus as $key =>  $menu){
                $menuLang = $menu->languages->first();
                $canonical = $menuLang?->pivot?->canonical ?? '';
                $detailMenu = $this->menuRepository->findById($menu->id, ['*'], [
                    'languages' => function($query) use ($languageId) {
                        $query->where('language_id',  $languageId);
                    }
                ]);
                if($detailMenu){
                    if($detailMenu->languages->isNotEmpty()){
                        $detailLang = $detailMenu->languages->first();
                        $menu->translate_name = $detailLang?->pivot?->name ?? '';
                        $menu->translate_canonical = $detailLang?->pivot?->canonical ?? '';
                    }else{
                        $router = $this->routerRepository->findByCondition([
                            ['canonical', '=', $canonical ]
                        ]);
        
                        if($router){
                            $controller = explode('\\', $router->controllers);
                            $model = str_replace('Controller','', end($controller));
        
                            $serviceInterfaceNamespace = '\App\Repositories\\' . $model . 'Repository';
                            if (class_exists($serviceInterfaceNamespace)) {
                                $serviceInstance = app($serviceInterfaceNamespace);
                            }
                            $alias = Str::snake($model).'_language';
                            $object = $serviceInstance->findByWhereHas([
                                'canonical' => $canonical,
                                'language_id' => $currentLanguage
                            ], 'languages', $alias);
                            
                            // dd($object);
        
                            if($object){
                                $translateObject = $object->languages()->where('language_id', $languageId)->first([$alias.'.name', $alias.'.canonical']);
                                if(!is_null($translateObject)){
                                    $menu->translate_name = $translateObject->name;
                                    $menu->translate_canonical = $translateObject->canonical;
                                }
                            }   
                        }
                    }
                }
                $output[] = $menu;
            }
        }
        return $output;
    }

    public function saveTranslateMenu($request, int $languageId = 1){
        DB::beginTransaction();
        try{
            $payload = $request->only('translate');
            if(count($payload['translate']['name'])){
                foreach($payload['translate']['name'] as $key => $val){
                    if($val == null) continue;
                    $temp = [
                        'language_id' => $languageId,
                        'name' => $val,
                        'canonical' => $payload['translate']['canonical'][$key],
                    ];
                    $menu = $this->menuRepository->findById($payload['translate']['id'][$key]);
                    $menu->languages()->detach([$languageId, $payload['translate']['id'][$key]]);
                    $this->menuRepository->createPivot($menu, $temp, 'languages');
                }
            }
            DB::commit();
            CacheHelper::clearMenuCache();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

   
   

}
