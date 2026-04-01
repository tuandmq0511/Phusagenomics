<?php

namespace App\Services;

use App\Services\Interfaces\PromotionServiceInterface;
use App\Repositories\Interfaces\PromotionRepositoryInterface as PromotionRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use App\Enums\PromotionEnum;
/**
 * Class PromotionService
 * @package App\Services
 */
class PromotionService extends BaseService implements PromotionServiceInterface 
{
    protected $promotionRepository;
    
    public function __construct(
        PromotionRepository $promotionRepository
    ){
        $this->promotionRepository = $promotionRepository;
    }

    public function paginate($request){
        $condition['keyword'] = addslashes($request->input('keyword'));
        $condition['publish'] = $request->integer('publish');
        $condition['method'] = $request->input('method');
        $perPage = $request->integer('perpage');
        $promotions = $this->promotionRepository->pagination(
            $this->paginateSelect(), 
            $condition, 
            $perPage,
            ['path' => 'promotion/index'], 
        );
        return $promotions;
    }

    private function request($request){
         $payload = $request->only(
            'name', 
            'code', 
            'description', 
            'method', 
            'startDate', 
            'endDate',
            'neverEndDate',
            'discountValue',
            'neverEndDate',
            'neverEndDate',
        );
        // Xử lý dữ liệu cho voucher
        if($request->input('method') === PromotionEnum::VOUCHER) {
            $payload['maxDiscountValue'] = convert_price($request->input('voucher.maxDiscountValue', 0));
            $payload['discountValue'] = convert_price($request->input('voucher.discountValue', 0));
            $payload['discountType'] = $request->input('voucher.discountType', 'percent');
            $payload['usage_limit'] = $request->input('voucher.usage_limit', 0);
            $payload['used_count'] = $request->input('voucher.used_count', 0);
        } else {
            $payload['maxDiscountValue'] = convert_price($request->input(PromotionEnum::PRODUCT_AND_QUANTITY.'.maxDiscountValue'));
            $payload['discountValue'] = convert_price($request->input(PromotionEnum::PRODUCT_AND_QUANTITY.'.discountValue'));
            $payload['discountType'] = $request->input(PromotionEnum::PRODUCT_AND_QUANTITY.'.discountType');
        }
        
        if(is_null($payload['discountType'])){
            $payload['discountType'] = '';
        }
        $payload['startDate'] = Carbon::createFromFormat('d/m/Y H:i', $payload['startDate']);
        if(isset($payload['endDate'])){
            $payload['endDate'] = Carbon::createFromFormat('d/m/Y H:i', $payload['endDate']);
        }
        $payload['code'] = (empty($payload['code'])) ? time() : $payload['code'];
        switch ($payload['method']) {
            case PromotionEnum::ORDER_AMOUNT_RANGE:
                $payload[PromotionEnum::DISCOUNT] = $this->orderByRange($request);
                break;
            case PromotionEnum::PRODUCT_AND_QUANTITY:
                $payload[PromotionEnum::DISCOUNT] = $this->productAndQuantity($request);
                break;
            case PromotionEnum::VOUCHER:
                $payload[PromotionEnum::DISCOUNT] = $this->voucher($request);
                break;
        }
        return $payload;
    }

    public function create($request, $languageId){
        DB::beginTransaction();
        try{
            $payload = $this->request($request);
            $promotion = $this->promotionRepository->create($payload);
            if($promotion->id > 0){
                $this->handleRelation($request, $promotion);
            }

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function update($id, $request, $languageId){
        DB::beginTransaction();
        try{
            $payload = $this->request($request);
            $promotion = $this->promotionRepository->update($id, $payload);
            $this->handleRelation($request, $promotion, 'update');
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }
    
    private function handleRelation($request, $promotion, $method = 'create'){
        if($request->input('method') === PromotionEnum::PRODUCT_AND_QUANTITY){
            $object = $request->input('object');
            $payload = [];
            if(!is_null($object)){
                foreach($object['id'] as $key => $val){
                    $payload[] = [
                        'product_id' => $val,
                        'variant_uuid' => $object['variant_uuid'][$key],
                        'model' => $request->input(PromotionEnum::MODULE_TYPE)
                    ];
                }
            }
            if($method == 'update'){
                $promotion->products()->detach();
            }
            $promotion->products()->sync($payload);
        }
    }

    private function orderByRange($request){
        $data['info'] = $request->input('promotion_order_amount_range');
        return $data + $this->handleSourceAndCondition($request);
    }

    private function productAndQuantity($request){
        $data['info'] = $request->input('product_and_quantity');
        $data['info']['model'] = $request->input(PromotionEnum::MODULE_TYPE);
        $data['info']['object'] = $request->input('object');

        return $data + $this->handleSourceAndCondition($request);
    }

    private function voucher($request){
        $data['info'] = $request->input('voucher');
        return $data + $this->handleSourceAndCondition($request);
    }

    private function handleSourceAndCondition($request){
        $data = [
            'source' => [
                'status' => $request->input('source'),
                'data' => $request->input('sourceValue'),
            ],
            'apply' => [
                'status' => $request->input('applyStatus'),
                'data' => $request->input('applyValue'),
            ]
        ];
        if(!is_null($data['apply']['data'])){
            foreach($data['apply']['data'] as $key => $val){
                $data['apply']['condition'][$val] = $request->input($val); 
            }
        }
        return $data;
    }


    

    public function destroy($id){
        DB::beginTransaction();
        try{
            $promotion = $this->promotionRepository->delete($id);

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    public function saveTranslate($request, $languageId){
        DB::beginTransaction();
        try{
            $translateId = $request->input('translateId');
            $promotion =  $this->promotionRepository->findById($request->input('promotionId'));
            $existingDescription = $promotion->description;
            $temp = is_array($existingDescription) ? $existingDescription : [];

            // Backward compatible: dữ liệu cũ lưu description dạng string
            if(empty($temp) && is_string($existingDescription) && trim($existingDescription) !== ''){
                $defaultLanguageId = \App\Models\Language::where('canonical', 'vn')->value('id') ?: 1;
                $temp[$defaultLanguageId] = $existingDescription;
            }

            $temp[$translateId] = $request->input('translate_description');
            $payload['description'] = $temp;
            
            $this->promotionRepository->update($promotion->id, $payload);
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }
   
    
    private function paginateSelect(){
        return [
            'id', 
            'name', 
            'code',
            'discountInformation', 
            'method',
            'neverEndDate',
            'startDate',
            'endDate',
            'publish',
            'order',
        ];
    }


}
