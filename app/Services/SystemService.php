<?php

namespace App\Services;

use App\Services\Interfaces\SystemServiceInterface;
use App\Repositories\Interfaces\SystemRepositoryInterface as SystemRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

/**
 * Class SystemService
 * @package App\Services
 */
class SystemService implements SystemServiceInterface
{
    protected $systemRepository;
    

    public function __construct(
        SystemRepository $systemRepository
    ){
        $this->systemRepository = $systemRepository;
    }

    
    public function save($request, $languageId){
        DB::beginTransaction();
        try{
            // Lấy user_id từ guard 'web' (admin user), nếu không có thì dùng guard mặc định
            $userId = Auth::guard('web')->check() ? Auth::guard('web')->id() : (Auth::check() ? Auth::id() : null);
            
            // Kiểm tra user có tồn tại không
            if ($userId) {
                $userExists = User::find($userId);
                if (!$userExists) {
                    // Nếu user không tồn tại, tìm user đầu tiên trong hệ thống làm fallback
                    $firstUser = User::first();
                    $userId = $firstUser ? $firstUser->id : null;
                }
            } else {
                // Nếu không có user đăng nhập, tìm user đầu tiên trong hệ thống làm fallback
                $firstUser = User::first();
                $userId = $firstUser ? $firstUser->id : null;
            }

            if (!$userId) {
                throw new \Exception('Không tìm thấy user để lưu cấu hình hệ thống. Vui lòng đăng nhập lại.');
            }

            $config = $request->input('config');
            $payload = [];
            if(count($config)){
                foreach($config as $key => $val){
                    $payload = [
                        'keyword' => $key,
                        'content' => $val,
                        'language_id' => $languageId,
                        'user_id' => $userId,
                    ];
                    $condition = ['keyword' => $key, 'language_id' => $languageId];
                    $this->systemRepository->updateOrInsert($payload, $condition);
                }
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

    

}
