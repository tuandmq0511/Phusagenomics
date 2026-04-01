<?php

namespace App\Services;

use App\Services\Interfaces\ReviewServiceInterface;
use App\Services\BaseService;
use App\Repositories\Interfaces\ReviewRepositoryInterface as ReviewRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Classes\ReviewNested;
use Illuminate\Support\Facades\Auth;

/**
 * Class AttributeService
 * @package App\Services
 */
class ReviewService extends BaseService implements ReviewServiceInterface
{
    protected $reviewRepository;
    
    public function __construct(
        ReviewRepository $reviewRepository,
    ){
        $this->reviewRepository = $reviewRepository;
    }


    public function paginate($request){
        $condition['keyword'] = addslashes($request->input('keyword'));
        $condition['publish'] = $request->input('publish');
        $condition['score'] = $request->input('score');

        $perPage = $request->integer('perpage');
        $reviews = $this->reviewRepository->pagination(
            $this->paginateSelect(), 
            $condition, 
            $perPage,
            ['path' => 'review/index'], 
        );

        return $reviews;
    }

    public function create($request){
        DB::beginTransaction();
        try{
            $payload = $request->except('_token');
            
            // Default parent_id to 0 if not set
            if (!isset($payload['parent_id'])) {
                $payload['parent_id'] = 0;
            }
            
            // Nếu là reply (có parent_id > 0), không cần score - set default 0
            if (isset($payload['parent_id']) && $payload['parent_id'] > 0) {
                // Không gửi score khi reply, nhưng để null hoặc 0 để tránh lỗi database
                if (!isset($payload['score']) || $payload['score'] == '') {
                    $payload['score'] = 0;
                }
            }
            
            // Default publish to 0 (pending approval)
            if (!isset($payload['publish'])) {
                $payload['publish'] = 0;
            }
            
            $review = $this->reviewRepository->create($payload);
            
            $this->reviewNestedset = new ReviewNested([
                'table' => 'reviews',
                'reviewable_type' => $payload['reviewable_type']
            ]);
            $this->reviewNestedset->Get('level ASC, order ASC');
            $this->reviewNestedset->Recursive(0, $this->reviewNestedset->Set());
            $this->reviewNestedset->Action();
            
            DB::commit();
            return [
                'code' => 10,
                'message' => __('messages.success.review_submitted')
            ];
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('Review creation failed: ' . $e->getMessage());
            return [
                'code' => 11,
                'message' => __('messages.error.review_failed')
            ];
        }
    }

    private function paginateSelect(){
        return [
            'id', 
            'reviewable_id', 
            'reviewable_type',
            'email', 
            'phone',
            'fullname',
            'gender',
            'score',
            'description',
            'publish',
            'created_at',
        ];

    }

}
