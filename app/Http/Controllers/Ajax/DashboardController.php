<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Language;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{

    protected $language;

    public function __construct(
       
    ){
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            return $next($request);
        });
    }

    public function changeStatus(Request $request){
        try {
            $post = $request->input();
            Log::info('changeStatus called with:', $post);
            
            // Validate required fields
            if (empty($post['model']) || (empty($post['modelId']) && empty($post['id']))) {
                return response()->json([
                    'flag' => false, 
                    'error' => 'Missing required fields: model and modelId'
                ]);
            }
            
            $serviceInterfaceNamespace = '\App\Services\\' . ucfirst($post['model']) . 'Service';
            
            if (!class_exists($serviceInterfaceNamespace)) {
                Log::error('Service class not found: ' . $serviceInterfaceNamespace);
                return response()->json([
                    'flag' => false, 
                    'error' => 'Service not found: ' . $post['model']
                ]);
            }
            
            $serviceInstance = app($serviceInterfaceNamespace);
            $flag = $serviceInstance->updateStatus($post);
            
            if ($flag) {
                Log::info('changeStatus result: success', ['post' => $post]);
                return response()->json([
                    'flag' => true,
                    'message' => 'Cập nhật trạng thái thành công'
                ]);
            } else {
                Log::warning('changeStatus result: failed', ['post' => $post]);
                return response()->json([
                    'flag' => false, 
                    'error' => 'Không thể cập nhật trạng thái. Vui lòng thử lại.'
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error('changeStatus error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'post' => $request->input()
            ]);
            return response()->json([
                'flag' => false, 
                'error' => 'Lỗi hệ thống: ' . $e->getMessage()
            ]);
        }
    }
    

    public function changeStatusAll(Request $request){
        $post = $request->input();
        $serviceInterfaceNamespace = '\App\Services\\' . ucfirst($post['model']) . 'Service';
        if (class_exists($serviceInterfaceNamespace)) {
            $serviceInstance = app($serviceInterfaceNamespace);
        }
        $flag = $serviceInstance->updateStatusAll($post);
        return response()->json(['flag' => $flag]); 

    }

    public function updateOrder(Request $request){
        try {
            $post = $request->input();
            Log::info('updateOrder called with:', $post);
            
            $serviceInterfaceNamespace = '\App\Services\\' . ucfirst($post['model']) . 'Service';
            
            if (!class_exists($serviceInterfaceNamespace)) {
                Log::error('Service class not found: ' . $serviceInterfaceNamespace);
                return response()->json(['flag' => false, 'error' => 'Service not found']);
            }
            
            $serviceInstance = app($serviceInterfaceNamespace);
            $flag = $serviceInstance->updateOrder($post);
            
            Log::info('updateOrder result:', ['flag' => $flag]);
            return response()->json(['flag' => $flag]);
            
        } catch (\Exception $e) {
            Log::error('updateOrder error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'post' => $request->input()
            ]);
            return response()->json(['flag' => false, 'error' => $e->getMessage()]);
        }
    }

    public function getMenu(Request $request){
        $model = $request->input('model');
        $page = ($request->input('page')) ?? 1;
        $keyword = ($request->string('keyword')) ?? null;

        $serviceInterfaceNamespace = '\App\Repositories\\' . ucfirst($model) . 'Repository';
        if (class_exists($serviceInterfaceNamespace)) {
            $serviceInstance = app($serviceInterfaceNamespace);
        }
        
        $agruments = $this->paginationAgrument($model, $keyword);
        $object = $serviceInstance->pagination(...array_values($agruments));
        
        return response()->json($object); 
    }

    private function paginationAgrument(string $model = '', string $keyword): array{
        $model = Str::snake($model);
        $join = [
            [$model.'_language as tb2', 'tb2.'.$model.'_id', '=', $model.'s.id'],
        ];
        if(strpos($model, '_catalogue') === false){
            $join[] = [''.$model.'_catalogue_'.$model.' as tb3', ''.$model.'s.id', '=', 'tb3.'.$model.'_id'];
        }

        $condition = [
            'where' => [
                ['tb2.language_id', '=', $this->language],
            ],
        ];
        if(!is_null($keyword)){
            $condition['keyword'] = addslashes($keyword);
        }
        return [
            'column' => ['id','name','canonical'],
            'condition' => $condition,
            'perpage' => 20,
            'extend' => [
                'path' => $model.'.index', 
                'groupBy' => ['id','name']
            ],
            'orderBy' => [$model.'s.id', 'DESC'],
            'join' => $join,
            'relations' => [],
        ];
    }

    

    public function findModelObject(Request $request){
        $get = $request->input();
        $alias = Str::snake($get['model']).'_language';
        $class = loadClass($get['model']);
        $object = $class->findWidgetItem([
            ['name','LIKE', '%'.$get['keyword'].'%'],
        ], $this->language, $alias);
        return response()->json($object); 
    }

    public function findPromotionObject(Request $request){
        $get = $request->input();
        $model = $get['option']['model'];
        $keyword = $get['search'];
        $alias = Str::snake($model).'_language';
        $class = loadClass($model);
        $object = $class->findWidgetItem([
            ['name','LIKE', '%'.$keyword.'%'],
        ], $this->language, $alias);

        $temp = [];
        if(count($object)){
            foreach($object as $key => $val){
                $temp[] = [
                    'id' => $val->id,
                    'text' => $val->languages->first()->pivot->name,
                ];
            }
        }

        return response()->json(array('items' => $temp)); 
    }


    public function getPromotionConditionValue(Request $request){
        try {
            $get = $request->input();
            switch ($get['value']) {
                case 'staff_take_care_customer':
                    $class = loadClass('User');
                    $object = $class->all()->toArray();
                    break;
                case 'customer_group':
                    $class = loadClass('CustomerCatalogue');
                    $object = $class->all()->toArray();
                    break;
                case 'customer_gender':
                    $object = __('module.gender');
                    break;
                case 'customer_birthday':
                    $object = __('module.day');
                    break;
            }
            $temp = [];
            if(!is_null($object) && count($object)){
                foreach($object as $key => $val){
                    $temp[] = [
                        'id' => $val['id'],
                        'text' => $val['name'],
                    ];
                }
            }
            return response()->json([
                'data' => $temp,
                'error' => false,
            ]);

        }catch(\Exception $e ){
            Log::error($e->getMessage());
            return response()->json([
                'error' => true,
                'messages' =>  $e->getMessage(),
            ]);
        }
        
    }

    public function findInformationObject(Request $request)
    {
        $get = $request->input();
        $class = loadClass($get['model']);
        $object = $class->searchInformation([
            ['name', 'LIKE', '%' . $get['keyword'] . '%'],
            ['phone', 'LIKE', '%' . $get['keyword'] . '%', 'orWhere'],
            ['code', 'LIKE', '%' . $get['keyword'] . '%', 'orWhere'],
        ]);
    
        return response()->json($object); 
    }

    public function refreshNotifications()
    {
        try {
            $notificationService = new \App\Services\NotificationService();
            $unreadCount = $notificationService->getUnreadCount();
            // ✅ TẤT CẢ chưa đọc + 5 đã đọc (mặc định)
            $systemNotifications = $notificationService->getSystemRecentNotifications();
            $messageNotifications = $notificationService->getMessageRecentNotifications();
            
            // ✅ Lấy chat notifications có phân quyền và format dữ liệu
            $chatNotifications = $notificationService->getFilteredChatMessages(3);
            
            // Format chat notifications để frontend dễ xử lý
            $formattedChatNotifications = $chatNotifications->map(function($chat) {
                return [
                    'session_id' => $chat->session_id,
                    'url' => $chat->url ?? (route('admin-chat.index') . ($chat->session_id ? '?session_id=' . urlencode($chat->session_id) : '')),
                    'customer_name' => $chat->customer_name,
                    'customer_email' => $chat->customer_email,
                    'customer_phone' => $chat->customer_phone,
                    'unread_count' => $chat->unread_count ?? 0,
                    'message_count' => $chat->message_count ?? 0,
                    'last_message_at' => $chat->last_message_at ? 
                        \Carbon\Carbon::parse($chat->last_message_at)->toISOString() : null
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => [
                    'total' => $unreadCount['total'],
                    'system_count' => $unreadCount['system'],
                    'message_count' => $unreadCount['messages'],
                    'chat_count' => $unreadCount['chat'],
                    'system_notifications' => $systemNotifications,
                    'message_notifications' => $messageNotifications,
                    'chat_notifications' => $formattedChatNotifications
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to refresh notifications'
            ]);
        }
    }

}
