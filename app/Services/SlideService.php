<?php
namespace App\Services;

use App\Services\Interfaces\SlideServiceInterface;
use App\Repositories\Interfaces\SlideRepositoryInterface as SlideRepository;
use App\Models\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Class SlideService
 * @package App\Services
 */
class SlideService extends BaseService implements SlideServiceInterface 
{
    protected $slideRepository;
    

    public function __construct(
        SlideRepository $slideRepository
    ){
        $this->slideRepository = $slideRepository;
    }

    

    public function paginate($request){
        $condition['keyword'] = addslashes($request->input('keyword'));
        $condition['publish'] = $request->integer('publish');
        $perPage = $request->integer('perpage');
        $slides = $this->slideRepository->pagination(
            $this->paginateSelect(), 
            $condition, 
            $perPage,
            ['path' => 'slide/index'], 
        );
        
        // dd($slides);

        
        return $slides;
    }

    public function create($request, $languageId){
        DB::beginTransaction();
        try{
            $payload = $request->only(['_token', 'name', 'keyword', 'short_code']);
            $payload['item'] = $this->handleSlideItem($request, $languageId);
            
            // Lấy tất cả các trường trong setting, bao gồm cả các trường mới
            $setting = $request->input('setting', []);
            
            // Xử lý checkbox: nếu không được gửi lên (không check), set thành 'false'
            if (!isset($setting['display_anhquangcao'])) {
                $setting['display_anhquangcao'] = 'false';
            }
            
            $payload['setting'] = $setting;
            $slide = $this->slideRepository->create($payload);
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('Slide create error: ' . $e->getMessage());
            return false;
        }
    }


    public function update($id, $request, $languageId){
        DB::beginTransaction();
        try{
            $slide = $this->slideRepository->findById($id);
            $slideItem = $slide->item;
            unset($slideItem[$languageId]);
            $payload = $request->only(['_token', 'name', 'keyword', 'short_code']);
            $payload['item'] = $this->handleSlideItem($request, $languageId) + $slideItem;
            
            // Lấy tất cả các trường trong setting, bao gồm cả các trường mới
            $newSetting = $request->input('setting', []);
            
            // Merge với setting cũ để giữ lại các trường không được gửi lên
            $oldSetting = is_array($slide->setting) ? $slide->setting : (json_decode($slide->setting, true) ?? []);
            
            // Xử lý checkbox: nếu không được gửi lên (không check), set thành 'false'
            if (!isset($newSetting['display_anhquangcao'])) {
                $newSetting['display_anhquangcao'] = 'false';
            }
            
            // Merge: ưu tiên giá trị mới từ form
            // Đặc biệt xử lý width và height: nếu có trong newSetting (kể cả null), dùng giá trị mới
            $mergedSetting = $oldSetting;
            foreach ($newSetting as $key => $value) {
                // Với width và height, luôn cập nhật nếu có trong request (kể cả null)
                if ($key === 'width' || $key === 'height') {
                    $mergedSetting[$key] = $value; // Cập nhật giá trị mới, kể cả null
                } else {
                    // Với các trường khác, merge bình thường
                    $mergedSetting[$key] = $value;
                }
            }
            
            $payload['setting'] = $mergedSetting;
            
            $slide = $this->slideRepository->update($id, $payload);
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            Log::error('Slide update error: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy($id){
        DB::beginTransaction();
        try{
            $slide = $this->slideRepository->delete($id);

            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            echo $e->getMessage();die();
            return false;
        }
    }

    private function handleSlideItem($request, $languageId){
        $slide = $request->input('slide');
        $temp = [];
        
        // Kiểm tra slide data có tồn tại và có media (image hoặc video) không
        if(!$slide || (!isset($slide['image']) && !isset($slide['video'])) || (!is_array($slide['image'] ?? []) && !is_array($slide['video'] ?? []))){
            return $temp;
        }
        
        // Xử lý hình ảnh
        if(isset($slide['image']) && is_array($slide['image'])){
            foreach($slide['image'] as $key => $val){
                $temp[$languageId][] = [
                    'type' => 'image',
                    'media' => $val,
                    'name' => isset($slide['name'][$key]) ? $slide['name'][$key] : '',
                    'description' => isset($slide['description'][$key]) ? $slide['description'][$key] : '',
                    'canonical' => isset($slide['canonical'][$key]) ? $slide['canonical'][$key] : '',
                    'alt' => isset($slide['alt'][$key]) ? $slide['alt'][$key] : '',
                    'window' => (isset($slide['window'][$key])) ? $slide['window'][$key] : '',
                    'image' => $val, // Giữ lại cho backward compatibility
                ];
            }
        }
        
        // Xử lý video
        if(isset($slide['video']) && is_array($slide['video'])){
            foreach($slide['video'] as $key => $val){
                $temp[$languageId][] = [
                    'type' => 'video',
                    'media' => $val,
                    'name' => isset($slide['video_name'][$key]) ? $slide['video_name'][$key] : '',
                    'description' => isset($slide['video_description'][$key]) ? $slide['video_description'][$key] : '',
                    'canonical' => isset($slide['video_canonical'][$key]) ? $slide['video_canonical'][$key] : '',
                    'alt' => isset($slide['video_alt'][$key]) ? $slide['video_alt'][$key] : '',
                    'window' => (isset($slide['video_window'][$key])) ? $slide['video_window'][$key] : '',
                    'poster' => isset($slide['video_poster'][$key]) ? $slide['video_poster'][$key] : '', // Thumbnail cho video
                ];
            }
        }
        
        return $temp;
    }

    public function updateSlideOrder($post, $language){
        $slideId = $post[0]['id'];
        
        $temp = array_map(function($item){
            unset($item['id']);
            return $item;
        }, $post);
        $slide = $this->slideRepository->findById($slideId);
        $slideItem = $slide->item;
        unset($slideItem[$language]);

        $payload['item'][$language] = $temp + $slideItem;
        $slide = $this->slideRepository->update($slideId, $payload);
    }
    

    public function converSlideArray(array $slide = []): array{
        $temp = [];
        
        foreach($slide as $key => $val){
            $type = $val['type'] ?? 'image';
            
            if($type === 'video'){
                // Xử lý video slides
                $temp['video'][] = $val['media'] ?? '';
                $temp['video_description'][] = $val['description'] ?? '';
                $temp['video_canonical'][] = $val['canonical'] ?? '';
                $temp['video_name'][] = $val['name'] ?? '';
                $temp['video_alt'][] = $val['alt'] ?? '';
                $temp['video_window'][] = $val['window'] ?? '';
                $temp['video_poster'][] = $val['poster'] ?? '';
            } else {
                // Xử lý image slides
                $temp['image'][] = $val['image'] ?? $val['media'] ?? '';
                $temp['description'][] = $val['description'] ?? '';
                $temp['canonical'][] = $val['canonical'] ?? '';
                $temp['name'][] = $val['name'] ?? '';
                $temp['alt'][] = $val['alt'] ?? '';
                $temp['window'][] = $val['window'] ?? '';
            }
        }
        
        return $temp;
    }
    
    private function paginateSelect(){
        return [
            'id', 
            'name',
            'keyword',
            'item',
            'publish',
        ];
    }

    public function getSlide($array = [], $language = 1){
        $slides = $this->slideRepository->findByCondition(...$this->getSlideAgrument($array));
        $temp = [];
        $fallbackLanguageId = Language::query()->where('canonical', 'vn')->value('id') ?: 1;
        foreach($slides as $key => $val){
            // Kiểm tra xem slide có item cho language hiện tại không
            $item = [];
            if (isset($val->item[$language]) && is_array($val->item[$language]) && !empty($val->item[$language])) {
                // Ưu tiên items của language hiện tại
                $item = $val->item[$language];
            } elseif (isset($val->item[$fallbackLanguageId]) && is_array($val->item[$fallbackLanguageId]) && !empty($val->item[$fallbackLanguageId])) {
                // Fallback về tiếng Việt (theo canonical 'vn') nếu không có items cho language hiện tại
                $item = $val->item[$fallbackLanguageId];
            } elseif (isset($val->item) && is_array($val->item)) {
                // Fallback: lấy items từ language đầu tiên có dữ liệu
                foreach ($val->item as $langId => $langItems) {
                    if (is_array($langItems) && !empty($langItems)) {
                        $item = $langItems;
                        break;
                    }
                }
            }
            $temp[$val->keyword]['item'] = $item;
            $temp[$val->keyword]['setting'] = $val->setting;
            $temp[$val->keyword]['publish'] = $val->publish ?? 0;
        }
        return $temp;
    }

    private function getSlideAgrument($array){
        return [
            'condition' => [
                // Bỏ filter publish để view có thể tự kiểm tra publish status
                // Admin có thể quyết định tắt/mở popup thông qua publish field
                // Không dùng: config('apps.general.defaultPublish')
            ],
            'flag' => TRUE,
            'relation' => [],
            'orderBy' => ['id', 'desc'],
            'param' => [
                'whereIn' => $array,
                'whereInField' => 'keyword'
            ]
        ];
    }

}
