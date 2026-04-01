<?php

namespace App\Services;

use App\Services\Interfaces\UserServiceInterface;
use App\Repositories\Interfaces\UserRepositoryInterface as UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Class UserService
 * @package App\Services
 */
class UserService extends BaseService implements UserServiceInterface 
{
    protected $userRepository;
    

    public function __construct(
        UserRepository $userRepository
    ){
        $this->userRepository = $userRepository;
    }

    

    public function paginate($request){
        $condition['keyword'] = addslashes($request->input('keyword'));
        $condition['publish'] = $request->integer('publish');
        $perPage = $request->integer('perpage');
        $users = $this->userRepository->userPagination(
            $this->paginateSelect(), 
            $condition, 
            $perPage,
            ['path' => 'user/index'], 
        );
        
        // dd($users);

        
        return $users;
    }

    public function create($request){
        DB::beginTransaction();
        try{

            $payload = $request->except(['_token','send','re_password','product_catalogue_ids']);
            if($payload['birthday'] != null){
                $payload['birthday'] = $this->convertBirthdayDate($payload['birthday']);
            }
            $payload['password'] = Hash::make($payload['password']);
            $user = $this->userRepository->create($payload);
            
            // Sync product catalogues (phân công nhóm sản phẩm)
            if($request->has('product_catalogue_ids')){
                $productCatalogueIds = $request->product_catalogue_ids;
                if(is_string($productCatalogueIds) && empty($productCatalogueIds)) {
                    $productCatalogueIds = [];
                } elseif(!is_array($productCatalogueIds)) {
                    $productCatalogueIds = [];
                }
                $productCatalogueIds = array_filter($productCatalogueIds);
                $user->productCatalogues()->sync($productCatalogueIds);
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


    public function update($id, $request){
        DB::beginTransaction();
        try{
            $payload = $request->except(['_token','send','new_password','re_new_password','product_catalogue_ids']);
            if($payload['birthday'] != null){
                $payload['birthday'] = $this->convertBirthdayDate($payload['birthday']);
            }
            // Xử lý đổi mật khẩu nếu có nhập new_password
            if($request->filled('new_password')) {
                if($request->new_password === $request->re_new_password && strlen($request->new_password) >= 6) {
                    $payload['password'] = Hash::make($request->new_password);
                } else {
                    // Nếu xác nhận mật khẩu không khớp hoặc quá ngắn, trả về false
                    DB::rollBack();
                    return false;
                }
            }
            $user = $this->userRepository->update($id, $payload);
            
            // Get user object để sync relationships
            $user = $this->userRepository->findById($id);
            
            // Sync product catalogues (phân công nhóm sản phẩm)
            if($request->has('product_catalogue_ids')){
                $productCatalogueIds = $request->product_catalogue_ids;
                if(is_string($productCatalogueIds) && empty($productCatalogueIds)) {
                    $productCatalogueIds = [];
                } elseif(!is_array($productCatalogueIds)) {
                    $productCatalogueIds = [];
                }
                $productCatalogueIds = array_filter($productCatalogueIds);
                $user->productCatalogues()->sync($productCatalogueIds);
            } else {
                // Nếu không có trong request, xóa tất cả
                $user->productCatalogues()->sync([]);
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

    public function updateStatus($post = []) {
        try {
            $id = $post['id'] ?? $post['modelId'] ?? null;
            $field = $post['field'] ?? 'publish';
            $value = $post['value'] ?? 1;
            if (!$id) return false;
            $payload = [$field => $value];
            $updated = $this->userRepository->update($id, $payload);
            return $updated ? true : false;
        } catch (\Exception $e) {
            // Log::error($e->getMessage());
            return false;
        }
    }

    public function destroy($id){
        DB::beginTransaction();
        try{
            $user = $this->userRepository->delete($id);

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

   
    private function convertBirthdayDate($birthday = ''){
        $carbonDate = Carbon::createFromFormat('Y-m-d', $birthday);
        $birthday = $carbonDate->format('Y-m-d H:i:s');
        return $birthday;
    }
    
    private function paginateSelect(){
        return [
            'id', 
            'email', 
            'phone',
            'address', 
            'name',
            'publish',
            'user_catalogue_id'
        ];
    }


}
