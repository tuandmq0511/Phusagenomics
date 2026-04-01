<?php

namespace App\Services;

use App\Services\Interfaces\ProductCatalogueServiceInterface;
use App\Services\BaseService;
use App\Repositories\Interfaces\ProductCatalogueRepositoryInterface as ProductCatalogueRepository;
use App\Repositories\Interfaces\RouterRepositoryInterface as RouterRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Classes\Nestedsetbie;
use Illuminate\Support\Str;
use App\Models\Language;

/**
 * Class ProductCatalogueService
 * @package App\Services
 */
class ProductCatalogueService extends BaseService implements ProductCatalogueServiceInterface
{
    protected $productCatalogueRepository;
    protected $routerRepository;
    protected $nestedset;
    protected $language;
    protected $controllerName = 'ProductCatalogueController';

    public function __construct(
        ProductCatalogueRepository $productCatalogueRepository,
        RouterRepository $routerRepository
    ){
        $this->productCatalogueRepository = $productCatalogueRepository;
        $this->routerRepository = $routerRepository;
    }

    public function paginate($request, $languageId){
        $fallbackLanguageId = Language::where('canonical', 'vn')->value('id') ?: 1;

        return $this->productCatalogueRepository->paginateWithLanguageFallback(
            $request,
            $languageId,
            $fallbackLanguageId
        );
    }

    public function create($request, int $languageId){
        DB::beginTransaction();
        try {
            $productCatalogue = $this->createCatalogue($request);
            if ($productCatalogue->id > 0) {
                $this->updateLanguageForCatalogue($productCatalogue, $request, $languageId);
                $this->createRouter($productCatalogue, $request, $this->controllerName, $languageId);
                $this->nestedset = new Nestedsetbie([
                    'table' => 'product_catalogues',
                    'foreignkey' => 'product_catalogue_id',
                    'language_id' =>  $languageId,
                ]);
                $this->nestedset();
            }
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage(); die();
            return false;
        }
    }

    public function update(int $id, $request, int $languageId){
        DB::beginTransaction();
        try {
            $productCatalogue = $this->productCatalogueRepository->findById($id);
            $flag = $this->updateCatalogue($productCatalogue, $request);
            if ($flag == true) {
                $this->updateLanguageForCatalogue($productCatalogue, $request, $languageId);
                $this->updateRouter(
                    $productCatalogue, $request, $this->controllerName, $languageId
                );
                $this->nestedset = new Nestedsetbie([
                    'table' => 'product_catalogues',
                    'foreignkey' => 'product_catalogue_id',
                    'language_id' =>  $languageId,
                ]);
                $this->nestedset();
            }
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage(); die();
            return false;
        }
    }

    public function destroy(int $id, int $languageId){
        DB::beginTransaction();
        try {
            $productCatalogue = $this->productCatalogueRepository->delete($id);
            $this->routerRepository->forceDeleteByCondition([
                ['module_id', '=', $id],
                ['controllers', '=', 'App\Http\Controllers\Frontend\ProductCatalogueController'],
            ]);
            $this->nestedset = new Nestedsetbie([
                'table' => 'product_catalogues',
                'foreignkey' => 'product_catalogue_id',
                'language_id' =>  $languageId,
            ]);
            $this->nestedset();
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage(); die();
            return false;
        }
    }

    private function createCatalogue($request){
        $payload = $request->only($this->payload());
        $payload['album'] = $this->formatAlbum($request);
        $payload['user_id'] = Auth::id();
        
        // ✅ SPECIAL: Convert "ALL" → null (Catalogue "Tất Cả Sản Phẩm")
        if ($request->has('product_type')) {
            if ($request->product_type === 'ALL' || $request->product_type === '') {
                $payload['product_type'] = null;
            } else {
                $payload['product_type'] = $request->product_type;
            }
        }
        
        $productCatalogue = $this->productCatalogueRepository->create($payload);
        return $productCatalogue;
    }

    private function updateCatalogue($productCatalogue, $request){
        // ✅ DEBUG: Log REQUEST trước
        \Log::info('ProductCatalogueService updateCatalogue - START', [
            'catalogue_id' => $productCatalogue->id,
            'request_all' => $request->all(),
            'request_product_type' => $request->product_type ?? 'NULL',
            'has_product_type' => $request->has('product_type'),
            'input_product_type' => $request->input('product_type'),
        ]);
        
        $payload = $request->only($this->payload());
        $payload['album'] = $this->formatAlbum($request);
        
        // ✅ FIX: Luôn xử lý product_type để đảm bảo lưu đúng giá trị
        // Kiểm tra cả trong request và trong payload (vì request->only có thể đã lấy)
        $productType = $request->input('product_type', $payload['product_type'] ?? null);
        
        // Convert "ALL" hoặc empty string → null (Catalogue "Tất Cả Sản Phẩm")
        if ($productType === 'ALL' || $productType === '' || $productType === null) {
            $payload['product_type'] = null;
        } else {
            // Lưu giá trị đã chọn (IST, SER, BIO, OLI)
            $payload['product_type'] = $productType;
        }
        
        // Debug log PAYLOAD
        \Log::info('ProductCatalogueService updateCatalogue - PAYLOAD', [
            'catalogue_id' => $productCatalogue->id,
            'payload' => $payload,
            'payload_product_type' => $payload['product_type'] ?? 'NOT IN PAYLOAD',
        ]);
        
        $flag = $this->productCatalogueRepository->update($productCatalogue->id, $payload);
        
        // Debug log AFTER UPDATE
        $productCatalogue->refresh();
        \Log::info('ProductCatalogueService updateCatalogue - AFTER UPDATE', [
            'catalogue_id' => $productCatalogue->id,
            'update_result' => $flag,
            'db_product_type' => $productCatalogue->product_type,
        ]);
        
        return $flag;
    }

    private function updateLanguageForCatalogue($productCatalogue, $request, int $languageId){
        $payload = $this->formatLanguagePayload($productCatalogue, $request, $languageId);
        $productCatalogue->languages()->detach([$languageId, $productCatalogue->id]);
        $language = $this->productCatalogueRepository->createPivot($productCatalogue, $payload, 'languages');
        return $language;
    }

    private function formatLanguagePayload($productCatalogue, $request, int $languageId){
        $payload = $request->only($this->payloadLanguage());
        $payload['canonical'] = Str::slug($payload['canonical']);
        $payload['language_id'] =  $languageId;
        $payload['product_catalogue_id'] = $productCatalogue->id;
        return $payload;
    }

    private function payload(){
        return [
            'parent_id',
            'follow',
            'publish',
            'image',
            'album',
            'icon',
            'product_type', // ✅ Phải có trong payload để lưu được!
            'order', // Sắp xếp vị trí hiển thị
        ];
    }

    private function payloadLanguage(){
        return [
            'name',
            'description',
            'content',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'canonical'
        ];
    }
}
