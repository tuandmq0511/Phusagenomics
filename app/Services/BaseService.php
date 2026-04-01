<?php

namespace App\Services;

use App\Services\Interfaces\BaseServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Repositories\Interfaces\RouterRepositoryInterface as RouterRepository;
use App\Models\Language;
use Illuminate\Support\Str;

/**
 * Class LanguageService
 * @package App\Services
 */
class BaseService implements BaseServiceInterface
{
   
    protected $routerRespository;
    protected $controllerName;
    protected $language;

    public function __construct(
        RouterRepository $routerRepository
    ){
        $this->routerRepository = $routerRepository;
    }

    public function currentLanguage(){
        $locale = app()->getLocale();
        $language = Language::where('canonical', $locale)->first();
        return $language->id;
    }

    public function formatAlbum($request){
        return ($request->input('album') && !empty($request->input('album'))) ? json_encode($request->input('album')) : '';
    }

    public function formatJson($request, $inputName){
        return ($request->input($inputName) && !empty($request->input($inputName))) ? json_encode($request->input($inputName)) : '';
    }

    public function nestedset(){
        $this->nestedset->Get('level ASC, order ASC');
        $this->nestedset->Recursive(0, $this->nestedset->Set());
        $this->nestedset->Action();
    }

    public function formatRouterPayload($model, $request, $controllerName, $languageId){
        $router = [
            'canonical' => Str::slug($request->input('canonical')),
            'module_id' => $model->id,
            'language_id' => $languageId,
            'controllers' => 'App\Http\Controllers\Frontend\\'.$controllerName.'',
        ];
        return $router;
    }

    public function createRouter($model, $request, $controllerName, $languageId){
        $router = $this->formatRouterPayload($model, $request, $controllerName, $languageId);
        $this->routerRepository->create($router);
    }


    public function updateRouter($model, $request, $controllerName, $languageId){
        $payload = $this->formatRouterPayload($model, $request, $controllerName, $languageId);
        // dd($payload);
        $condition = [
            ['module_id','=', $model->id],
            ['language_id','=', $languageId],
            ['controllers','=', 'App\Http\Controllers\Frontend\\'.$controllerName],
        ];
        $router = $this->routerRepository->findByCondition($condition);
        $res = $this->routerRepository->update($router->id, $payload);
        return $res;
    }

    public function updateStatus($post = []){
        DB::beginTransaction();
        try{
            $model = lcfirst($post['model']).'Repository';
            
            // Nhận modelId từ post (có thể là 'modelId' hoặc 'id')
            $modelId = $post['modelId'] ?? $post['id'] ?? null;
            if (!$modelId) {
                throw new \Exception('Model ID is required');
            }
            
            // Nhận value từ post (2 = publish, 1 = unpublish)
            // Nếu không có value, tính từ checked state (nếu có)
            $value = $post['value'] ?? null;
            if ($value === null && isset($post['checked'])) {
                $value = $post['checked'] ? 2 : 1;
            }
            if ($value === null) {
                throw new \Exception('Value is required');
            }
            
            // Đảm bảo value là 1 hoặc 2
            $value = ($value == 2) ? 2 : 1;
            
            $payload[$post['field']] = $value;
            $this->{$model}->update($modelId, $payload);

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('BaseService updateStatus error: ' . $e->getMessage());
            return false;
        }
    }

    public function updateStatusAll($post){
        DB::beginTransaction();
        try{
            $model = lcfirst($post['model']).'Repository';
            $payload[$post['field']] = $post['value'];
            $flag = $this->{$model}->updateByWhereIn('id', $post['id'], $payload);
            // $this->changeUserStatus($post, $post['value']);

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function updateOrder($post = []){
        DB::beginTransaction();
        try{
            $model = lcfirst($post['model']).'Repository';
            $payload[$post['field']] = intval($post['value']);
            $post = $this->{$model}->update($post['modelId'], $payload);

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('BaseService updateOrder error: ' . $e->getMessage());
            return false;
        }
    }

 

}
