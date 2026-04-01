<?php   

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if(!function_exists('convertRevenueChartData')){
    function convertRevenueChartData($chartData, $data = 'monthly_revenue', $label = 'month' , $text = 'Tháng'){
        $newArray = [];
        if(!is_null($chartData) && count($chartData)){
            foreach($chartData as $key => $val){
                $newArray['data'][] = $val->{$data};
                $newArray['label'][] = $text.' '.$val->{$label};
            }
        }
        return $newArray;
    }
}


if(!function_exists('growHtml')){
    function growHtml($grow){
        if($grow > 0){
            return '<div class="stat-percent font-bold text-success">'.$grow.'% <i class="fa fa-level-up"></i></div>';
        }else{
            return '<div class="stat-percent font-bold text-danger">'.$grow.'% <i class="fa fa-level-down"></i></div>';
        }
    }
}

if(!function_exists('growth')){
    function growth($currentValue, $previousValue){
        $divison = ($previousValue == 0) ? 1 : $previousValue;
        $grow =  ($currentValue - $previousValue) / $divison * 100;
        return number_format($grow, 1);
    }
}

if(!function_exists('pre')){
    function pre($data = ''){
        echo '<pre>';
        print_r($data);
        echo '<pre>';
        die();
    }
}

if(!function_exists('image')){
    function image($image){
        
        // Nếu image là null hoặc rỗng, trả về logo thay vì placeholder
        if(is_null($image) || empty($image)) {
            // Lấy logo từ system config (database) - kiểm tra hàm có tồn tại không
            $logo = null;
            if(function_exists('getSystemConfig')) {
                $logo = getSystemConfig('logo', null);
            }
            // Nếu không có trong database, dùng logo từ config file
            if(empty($logo)) {
                $logo = config('apps.general.homepage_logo', '/userfiles/image/logo/PHUSA.png');
            }
            // Xử lý đường dẫn logo để đảm bảo đúng format
            if (!empty($logo)) {
                // Đảm bảo đường dẫn bắt đầu bằng /
                if (substr($logo, 0, 1) !== '/') {
                    $logo = '/' . $logo;
                }
                return $logo;
            }
            // Fallback về placeholder nếu không tìm thấy logo
            return '/frontend/resources/img/placeholder.jpg';
        }

        // Nếu đã là URL đầy đủ, trả về luôn
        if (filter_var($image, FILTER_VALIDATE_URL) || strpos($image, 'http://') === 0 || strpos($image, 'https://') === 0) {
            return $image;
        }

        // Xử lý đường dẫn - loại bỏ query string nếu có
        $image = strtok($image, '?');
        
        // Xử lý đường dẫn
        $image = str_replace('/public/', '/', $image);
        
        // Đảm bảo đường dẫn bắt đầu bằng /
        if (substr($image, 0, 1) !== '/') {
            $image = '/' . $image;
        }
        
        // Nếu đã có prefix /storage/, trả về luôn
        if (strpos($image, '/storage/') === 0) {
            return $image;
        }
        
        // Kiểm tra xem file có tồn tại không
        $imagePath = public_path(str_replace('/', DIRECTORY_SEPARATOR, ltrim($image, '/')));
        
        // Nếu file không tồn tại, thử các đường dẫn khác
        if (!file_exists($imagePath)) {
            // Thử với storage path (cho avatars, uploads từ Laravel storage)
            $storagePath = public_path('storage' . str_replace('/', DIRECTORY_SEPARATOR, $image));
            if (file_exists($storagePath)) {
                return '/storage' . $image;
            }
            
            // Nếu đường dẫn đã có userfiles, không bỏ /userfiles đi
            // Chỉ thử decode URL và trả về đường dẫn gốc nếu hợp lệ
            if (strpos($image, 'userfiles') !== false) {
                // Thử decode URL nếu có ký tự đặc biệt (ví dụ: khoảng trắng được encode)
                $decodedImage = urldecode($image);
                if ($decodedImage !== $image) {
                    $decodedPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, ltrim($decodedImage, '/')));
                    if (file_exists($decodedPath)) {
                        return $decodedImage;
                    }
                }
                
                // Nếu đường dẫn có userfiles và bắt đầu bằng /, trả về đường dẫn gốc
                // (để browser có thể load qua web, ngay cả khi file_exists() trả về false)
                if (substr($image, 0, 1) === '/') {
                    return $image;
                }
            }
            
            // Thử với userfiles nếu đường dẫn không có
            if (strpos($image, 'userfiles') === false) {
                $alternativePath = public_path('userfiles' . str_replace('/', DIRECTORY_SEPARATOR, $image));
                if (file_exists($alternativePath)) {
                    return '/userfiles' . $image;
                }
            }
            
            // Thử decode URL nếu có ký tự đặc biệt (cho các trường hợp khác)
            $decodedImage = urldecode($image);
            if ($decodedImage !== $image) {
                $decodedPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, ltrim($decodedImage, '/')));
                if (file_exists($decodedPath)) {
                    return $decodedImage;
                }
            }
            
            // Nếu vẫn không tìm thấy, nhưng đường dẫn có vẻ hợp lệ, trả về đường dẫn gốc
            // (có thể file chưa được upload hoặc đường dẫn là URL từ bên ngoài)
            if (filter_var($image, FILTER_VALIDATE_URL) || strpos($image, 'http') === 0) {
                return $image;
            }
            
            // Nếu đường dẫn có vẻ hợp lệ (bắt đầu bằng /), vẫn trả về để thử hiển thị
            // (có thể file chưa được upload nhưng đường dẫn đúng)
            if (substr($image, 0, 1) === '/') {
                return $image;
            }
            
            // Nếu vẫn không tìm thấy, trả về placeholder
            return '/frontend/resources/img/placeholder.jpg';
        }

        return $image;
    }
}


if(!function_exists('convert_price')){
    function convert_price(mixed $price = '', $flag = false){
        if($price === null) return 0;
        return ($flag === false) ? str_replace('.','', $price) : number_format($price, 0, ',', '.');
    }
}

if(!function_exists('getPercent')){
    function getPercent($product = null, $discountValue = 0){
        if (!$product || !isset($product->price)) return 0;
        return ($product->price > 0) ? round($discountValue/$product->price*100) : 0;
    
    }
}

if(!function_exists('getPromotionPrice')){
    function getPromotionPrice($priceMain = 0, $discountValue = 0){
       

        return $priceMain - $discountValue;
    
    }
}


if(!function_exists('getPrice')){
    function getPrice($product = null){
        if (!$product) {
            return ['price' => 0, 'priceSale' => 0, 'percent' => 0, 'html' => ''];
        }
        $result = [
            'price' => $product->price ?? 0, 
            'priceSale' => 0,
            'percent' => 0, 
            'html' => ''
        ];

        // ✅ Lấy VAT rate từ sản phẩm (mặc định 10% nếu không có)
        $vatRate = (float)($product->vat_rate ?? 10);

        // Thử lấy giá từ các biến thể (nếu có) cho BẤT KỲ sản phẩm nào
        if ($product && isset($product->id)) {
            if (method_exists($product, 'relationLoaded') && $product->relationLoaded('product_variants')) {
                $variants = $product->product_variants;
            } else {
                // Query trực tiếp trong trường hợp listing không load quan hệ
                $variants = \App\Models\ProductVariant::where('product_id', $product->id)->get();
            }

            $variants = $variants->where('price', '>', 0);

            if ($variants->count() > 0) {
                $minPrice = $variants->min('price');
                $maxPrice = $variants->max('price');

                // ✅ Tính giá bao gồm VAT
                $minPriceWithVat = round($minPrice * (1 + $vatRate / 100));
                $maxPriceWithVat = round($maxPrice * (1 + $vatRate / 100));

                $result['price'] = $minPriceWithVat; // Lưu giá bao gồm VAT
                $result['priceSale'] = 0;
                $result['percent'] = 0;

                $result['html'] .= '<div class="price uk-flex uk-flex-middle mt10">';
                if ($minPrice == $maxPrice) {
                    // Tất cả biến thể cùng một giá
                    $result['html'] .= '<div class="price-sale">' . convert_price($minPriceWithVat, true) . 'đ</div>';
                } else {
                    // Hiển thị khoảng giá min - max (bao gồm VAT)
                    $result['html'] .= '<div class="price-sale">'
                                     . convert_price($minPriceWithVat, true)
                                     . 'đ - '
                                     . convert_price($maxPriceWithVat, true)
                                     . 'đ</div>';
                }
                $result['html'] .= '</div>';

                return $result;
            }
        }

        if($product->price == 0){

            $result['html'] .= '<div class="price mt10">';
                $result['html'] .= '<div class="price-sale">'.__('messages.product_detail.contact').'</div>';
            $result['html'] .= '</div>';
            return $result;
        }

        // ✅ Tính giá bao gồm VAT
        $priceWithVat = round($product->price * (1 + $vatRate / 100));
        $result['price'] = $priceWithVat; // Lưu giá bao gồm VAT

        if(isset($product->promotions) && isset($product->promotions->discountType)){
            $result['percent'] = getPercent($product, $product->promotions->discount);
            if($product->promotions->discountValue > 0){
                // ✅ Áp dụng discount trên giá bao gồm VAT
                $result['priceSale'] = getPromotionPrice($priceWithVat, $product->promotions->discount);
            }
        }
        $result['html'] .= '<div class="price uk-flex uk-flex-middle mt10">';
            $result['html'] .= '<div class="price-sale">'.(($result['priceSale'] > 0) ? convert_price($result['priceSale'], true) : convert_price($result['price'], true) ).'đ</div>';
            if($result['priceSale'] > 0){
                $result['html'] .= '<div class="price-old uk-flex uk-flex-middle">'.convert_price($result['price'], true).'đ <div class="percent"><div class="percent-value">-'.$result['percent'].'%</div></div></div>';
                
            }
        $result['html'] .= '</div>';
        return $result;
    }
}

if(!function_exists('getVariantPrice')){
    function getVariantPrice($variant, $variantPromotion){
        $result = [
            'price' => $variant->price, 
            'priceSale' => 0,
            'percent' => 0, 
            'html' => ''
        ];

        if($variant->price == 0){

            $result['html'] .= '<div class="price mt10">';
                $result['html'] .= '<div class="price-sale">'.__('messages.product_detail.contact').'</div>';
            $result['html'] .= '</div>';
            return $result;
        }

        // ✅ Lấy VAT rate từ sản phẩm (mặc định 10% nếu không có)
        $vatRate = 10; // Mặc định
        if ($variant && $variant->product) {
            $vatRate = (float)($variant->product->vat_rate ?? 10);
        }

        // ✅ Tính giá bao gồm VAT
        $priceWithVat = round($variant->price * (1 + $vatRate / 100));
        $result['price'] = $priceWithVat; // Lưu giá bao gồm VAT

        if(!is_null($variantPromotion)){
            $result['percent'] = getPercent($variant, $variantPromotion->discount);
            // ✅ Áp dụng discount trên giá bao gồm VAT
            $result['priceSale'] = getPromotionPrice($priceWithVat, $variantPromotion->discount);
        }

        $result['html'] .= '<div class="price-sale">'.(($result['priceSale'] > 0) ? convert_price($result['priceSale'], true) : convert_price($result['price'], true) ).'đ</div>';
        if($result['priceSale'] !== $result['price']){
            $result['html'] .= '<div class="price-old">'.convert_price($result['price'], true).'đ <div class="percent"><div class="percent-value">-'.$result['percent'].'%</div></div></div>';
        }
        return $result;
    }
}


if(!function_exists('getReview')){
    function getReview($product = ''){
        // Kiểm tra nếu product không hợp lệ hoặc không có relationship reviews
        if(empty($product) || !method_exists($product, 'reviews')){
            return [
                'star' => 0,
                'count' => 0,
                'rate' => '0',
            ];
        }
        
        try {
            // Chỉ lấy parent reviews đã được duyệt (parent_id = 0, không tính replies)
            $parentReviews = $product->reviews()
                ->where('publish', 1)
                ->where('parent_id', 0);
            
            $totalReviews = $parentReviews->count();
            
            // Chỉ tính trung bình từ các parent reviews có score > 0
            $reviewsWithScore = $parentReviews->where('score', '>', 0);
            $avgScore = $reviewsWithScore->count() > 0 ? (float) $reviewsWithScore->avg('score') : 0;
            $totalRate = $avgScore > 0 ? number_format($avgScore, 1) : '0';
            $starPercent = $avgScore > 0 ? ($avgScore / 5 * 100) : 0;
            
            // Đảm bảo starPercent trong khoảng 0-100
            $starPercent = max(0, min(100, $starPercent));
        } catch (\Exception $e) {
            // Xử lý lỗi nếu có vấn đề với query
            return [
                'star' => 0,
                'count' => 0,
                'rate' => '0',
            ];
        }

        return [
            'star' => $starPercent,
            'count' => $totalReviews,
            'rate' => $totalRate,
        ];
    }
}


if(!function_exists('convert_array')){
    function convert_array($system = null, $keyword = '', $value = ''){
        $temp = [];
        if(is_array($system)){
            foreach($system as $key => $val){
                $temp[$val[$keyword]] = $val[$value];
            }
        }
        if(is_object($system)){
            foreach($system as $key => $val){
                $temp[$val->{$keyword}] = $val->{$value};
            }
        }

        return $temp;
    }
}

if(!function_exists('convertDateTime')){
    function convertDateTime(string $date = '', string $format = 'd/m/Y H:i', string $inputDateFormat = 'Y-m-d H:i:s'){
       $carbonDate = \Carbon\Carbon::createFromFormat($inputDateFormat, $date);

       return $carbonDate->format($format);
    }
}

if(!function_exists('renderDiscountInformation')){
    function renderDiscountInformation($promotion = []){
        if($promotion->method === 'product_and_quantity'){
            $discountValue = $promotion->discountInformation['info']['discountValue'];
            $discountType = ($promotion->discountInformation['info']['discountType'] == 'percent') ? '%' : 'đ';
            return '<span class="label label-success">'.$discountValue.$discountType.' </span>';
        }
        return  '<div><a href="'.route('promotion.edit', $promotion->id).'">Xem chi tiết</a></div>';
    }
}

if(!function_exists('renderSystemInput')){
    function renderSystemInput(string $name = '', $systems = null){
        return '<input 
            type="text"
            name="config['.$name.']"
            value="'.old($name, ($systems[$name]) ?? '').'"
            class="form-control"
            placeholder=""
            autocomplete="off"
        >';
    }
}


if(!function_exists('renderSystemImages')){
    function renderSystemImages(string $name = '', $systems = null){
        return '<input 
            type="text"
            name="config['.$name.']"
            value="'.old($name, ($systems[$name]) ?? '').'"
            class="form-control upload-image"
            placeholder=""
            autocomplete="off"
        >';
    }
}


if(!function_exists('renderSystemTextarea')){
    function renderSystemTextarea(string $name = '', $systems = null){
        return '<textarea name="config['.$name.']" class="form-control system-textarea">'.old($name, ($systems[$name]) ?? '').'</textarea>';
    }
}

if(!function_exists('renderSystemEditor')){
    function renderSystemEditor(string $name = '', $systems = null){
        return '<textarea name="config['.$name.']" id="'.$name.'" class="form-control system-textarea ck-editor">'.old($name, ($systems[$name]) ?? '').'</textarea>';
    }
}

if(!function_exists('renderSystemLink')){
    function renderSystemLink(array $item = [], $systems = null){
        return (isset($item['link'])) ? '<a class="system-link" target="'.$item['link']['target'].'" href="'.$item['link']['href'].'">'.$item['link']['text'].'</a>' : '';
    }
}

if(!function_exists('renderSystemTitle')){
    function renderSystemTitle(array $item = [], $systems = null){
        return (isset($item['title'])) ? '<span class="system-link text-danger">'.$item['title'].'</span>' : '';
    }
}

if(!function_exists('renderSystemSelect')){
    function renderSystemSelect(array $item, string $name = '', $systems = null){
       $html = '<select name="config['.$name.']" class="form-control">';
            foreach($item['option'] as $key => $val){
                $html .= '<option '.((isset($systems[$name]) && $key == $systems[$name]) ? 'selected' : '').' value="'.$key.'">'.$val.'</option>';
            }
       $html .= '</select>';

       return $html;
    }
}

if (!function_exists('normalize_internal_canonical')) {
    /**
     * Chuẩn hóa slug đường dẫn nội bộ (không áp dụng URL đầy đủ http/https).
     * Gộp mọi khoảng trắng Unicode (kể cả NBSP U+00A0 hay dán từ Word) thành gạch ngang
     * để khớp route `{canonical}` và tránh 404 do %C2%A0 trong URL.
     */
    function normalize_internal_canonical($canonical)
    {
        if (!is_string($canonical) || $canonical === '') {
            return $canonical;
        }
        if (strpos($canonical, 'http') !== false) {
            return $canonical;
        }
        $canonical = preg_replace('/\s+/u', '-', $canonical);
        $canonical = preg_replace('/-+/', '-', $canonical);

        return trim($canonical, '-');
    }
}

if(!function_exists('write_url')){
    function write_url($canonical = null, bool $fullDomain = true, $suffix = true){
        $canonical = ($canonical) ?? '';
        if(strpos($canonical, 'http') !== false){
            return $canonical;
        }

        $canonical = normalize_internal_canonical($canonical);
        
        // Kiểm tra xem canonical đã có suffix chưa
        $suffixValue = config('apps.general.suffix');
        $shouldAddSuffix = ($suffix === true) && !empty($suffixValue);
        
        if($shouldAddSuffix) {
            // Kiểm tra xem canonical đã kết thúc bằng suffix chưa
            if(substr($canonical, -strlen($suffixValue)) !== $suffixValue) {
                $canonical = $canonical . $suffixValue;
            }
        }
        
        $fullUrl = (($fullDomain === true) ? config('app.url') : '') . $canonical;
        return $fullUrl;
    }
}

if(!function_exists('seo')){
    function seo($model = null, $page = 1){
        $canonical = ($page > 1) ? write_url($model->canonical, true, false).'/trang-'.$page.config('apps.general.suffix'): write_url($model->canonical, true, true);
        return [
            'meta_title' => ($model->meta_title) ?? $model->name,
            'meta_keyword' => ($model->meta_keyword) ?? '',
            'meta_description' => ($model->meta_description) ?? cut_string_and_decode($model->descipriont, 168),
            'meta_image' => $model->image,
            'canonical' => $canonical,
        ];
    }
}

if(!function_exists('recursive')){
    function recursive($data, $parentId = 0){
        $temp = [];
        if(!is_null($data) && count($data)){
            foreach($data as $key => $val){
                if($val->parent_id == $parentId){
                    $temp[] = [
                        'item' => $val,
                        'children' => recursive($data, $val->id)
                    ];
                }
            }
        }
        return $temp;
    }
}

if(!function_exists('frontend_recursive_menu')){
    function frontend_recursive_menu(array $data = [], int $parentId = 0, int $count = 1, $type = 'html'){
        $html = '';
        if(isset($data) && !is_null($data) && count($data)){
            if($type == 'html'){
                foreach($data as $key => $val){
                    // Kiểm tra null trước khi truy cập pivot
                    if(!isset($val['item']) || !$val['item'] || !$val['item']->languages || $val['item']->languages->count() == 0) {
                        continue; // Bỏ qua nếu không có item hoặc languages
                    }
                    
                    // Lấy language_id hiện tại để ưu tiên
                    $currentLocale = app()->getLocale();
                    try {
                        $currentLanguage = \App\Models\Language::where('canonical', $currentLocale)->first();
                        $currentLanguageId = $currentLanguage ? $currentLanguage->id : 1;
                    } catch(\Exception $e) {
                        $currentLanguageId = 1; // Default language ID nếu có lỗi
                    }
                    
                    // Ưu tiên lấy theo language_id hiện tại, nếu không có thì lấy first
                    $language = $val['item']->languages->where('id', $currentLanguageId)->first();
                    if(!$language) {
                        $language = $val['item']->languages->first();
                    }
                    
                    if(!$language || !isset($language->pivot)) {
                        continue; // Bỏ qua nếu không có language hoặc pivot
                    }
                    
                    $name = $language->pivot->name ?? '';
                    if(empty($name)) {
                        continue; // Bỏ qua nếu không có name
                    }
                    $canonical = write_url($language->pivot->canonical ?? '', true, true);
                    $ulClass = ($count >= 1) ? 'menu-level__'.($count + 1) : '';
                    $html .= '<li class="'.(($count == 1 && count($val['children'])) ? 'children' : '').'">';
                        $html .= '<a href="'.(($name == 'Trang chủ') ? '.' : $canonical).'" title="'.$name.'">'.$name.'</a>';
                        if(count($val['children'])){
                            $html .= '<div class="dropdown-menu">';
                                $html .= '<ul class="uk-list uk-clearfix menu-style '.$ulClass.'">';
                                    $html .= frontend_recursive_menu($val['children'], $val['item']->parent_id,  $count + 1, $type);
                                $html .= '</ul>';
                            $html .='</div>';
                        }
                    $html .= '</li>';
                }
                return $html;
            } 
        }
        return $data;
       
    }
}


if(!function_exists('recursive_menu')){
    function recursive_menu($data){
        $html = '';
        $currentLanguageId = \App\Models\Language::where('canonical', app()->getLocale())->value('id') ?: 1;
        $fallbackLanguageId = \App\Models\Language::where('canonical', 'vn')->value('id') ?: $currentLanguageId;
        if(count($data)){
            foreach($data as $key => $val){
                $itemId = $val['item']->id;
                $selectedLanguage = $val['item']->languages->firstWhere('id', $currentLanguageId)
                    ?: $val['item']->languages->firstWhere('id', $fallbackLanguageId)
                    ?: $val['item']->languages->first();
                $itemName = $selectedLanguage?->pivot?->name ?? ('#' . $itemId);
                $itemUrl = route('menu.children', ['id' => $itemId]);


                $html .= "<li class='dd-item' data-id='$itemId'>" ;
                    $html .= "<div class='dd-handle'>";
                        $html .= "<span class='label label-info'><i class='fa fa-arrows'></i></span> $itemName";
                    $html .= "</div>";
                    $manageChildMenuText = __('content.configuration.menu.manage_child_menu');
                    $html .= "<a class='create-children-menu' href='$itemUrl'> $manageChildMenuText </a>";

                    if(count($val['children'])){
                        $html .= "<ol class='dd-list'>";
                            $html .= recursive_menu($val['children']);
                        $html .= '</ol>';
                    }
                $html .= "</li>";
            }
        }
        return $html;
    }
}


if(!function_exists('buildMenu')){
    function buildMenu($menus = null, $parent_id = 0, $prefix = ''){
        $output = [];
        $count = 1;

        if(count($menus)){
            foreach($menus as $key => $val){
                if($val->parent_id == $parent_id){
                    $val->position = $prefix.$count;
                    $output[] = $val;
                    $output = array_merge($output, buildMenu($menus, $val->id, $val->position . '.'));
                    $count++;
                }
            }
        }
        return $output;
    }
}

if(!function_exists('loadClass')){
    function loadClass(string $model = '', $folder = 'Repositories', $interface = 'Repository'){
        $serviceInterfaceNamespace = '\App\\'.$folder.'\\' . ucfirst($model) . $interface;
        if (class_exists($serviceInterfaceNamespace)) {
            $serviceInstance = app($serviceInterfaceNamespace);
        }
        return $serviceInstance;
    }
}

if(!function_exists('convertArrayByKey')){
    function convertArrayByKey($object = null, $fields = []){
        $temp = [];
        foreach($object as $key => $val){
            foreach($fields as $field){
                if(is_array($object)){
                    $temp[$field][] = $val[$field];
                }else{
                    $extract = explode('.', $field);
                    if(count($extract) == 2){
                        if($extract[1] == 'languages'){
                            $firstLanguage = $val->{$extract[1]}->first();
                            $temp[$extract[0]][] = $firstLanguage->pivot->{$extract[0]} ?? null;
                        }else{
                            $temp[$extract[0]][] = $val->pivot->{$extract[0]} ?? null;
                        }
                        
                    }else{
                        $temp[$field][] = $val->{$field}; 
                    }
                    
                }
            }
        }
        return $temp;
    }
}

if(!function_exists('renderQuickBuy')){
    function renderQuickBuy($product, string $canonical = '', string $name = ''){

        $class = 'btn-addCart';
        $openModal = '';
        if(isset($product->product_variants) && count($product->product_variants)){
            $class = '';
            $canonical = '#popup';
            $openModal = 'data-uk-modal';
        }

        $html = '<a href="'.$canonical.'" '.$openModal.' title="'.$name.'" class="'.$class.'">
                <svg width="25" height="25" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g>
                    <path d="M24.4941 3.36652H4.73614L4.69414 3.01552C4.60819 2.28593 4.25753 1.61325 3.70863 1.12499C3.15974 0.636739 2.45077 0.366858 1.71614 0.366516L0.494141 0.366516V2.36652H1.71614C1.96107 2.36655 2.19748 2.45647 2.38051 2.61923C2.56355 2.78199 2.68048 3.00626 2.70914 3.24952L4.29414 16.7175C4.38009 17.4471 4.73076 18.1198 5.27965 18.608C5.82855 19.0963 6.53751 19.3662 7.27214 19.3665H20.4941V17.3665H7.27214C7.02705 17.3665 6.79052 17.2764 6.60747 17.1134C6.42441 16.9505 6.30757 16.7259 6.27914 16.4825L6.14814 15.3665H22.3301L24.4941 3.36652ZM20.6581 13.3665H5.91314L4.97214 5.36652H22.1011L20.6581 13.3665Z" fill="#253D4E"></path>
                    <path d="M7.49414 24.3665C8.59871 24.3665 9.49414 23.4711 9.49414 22.3665C9.49414 21.2619 8.59871 20.3665 7.49414 20.3665C6.38957 20.3665 5.49414 21.2619 5.49414 22.3665C5.49414 23.4711 6.38957 24.3665 7.49414 24.3665Z" fill="#253D4E"></path>
                    <path d="M17.4941 24.3665C18.5987 24.3665 19.4941 23.4711 19.4941 22.3665C19.4941 21.2619 18.5987 20.3665 17.4941 20.3665C16.3896 20.3665 15.4941 21.2619 15.4941 22.3665C15.4941 23.4711 16.3896 24.3665 17.4941 24.3665Z" fill="#253D4E"></path>
                    </g>
                    <defs>
                    <clipPath>
                    <rect width="24" height="24" fill="white" transform="translate(0.494141 0.366516)"></rect>
                    </clipPath>
                    </defs>
                </svg>
        </a>';
    return $html;
    }
}

if(!function_exists('cutnchar')){
	function cutnchar($str = NULL, $n = 320){
		if(strlen($str) < $n) return $str;
		$html = substr($str, 0, $n);
		$html = substr($html, 0, strrpos($html,' '));
		return $html.'...';
	}
}

if(!function_exists('cut_string_and_decode')){
	function cut_string_and_decode($str = NULL, $n = 200){
        $str = html_entity_decode($str);
        $str = strip_tags($str);
        $str = cutnchar($str, $n);
        return $str;
	}
}

if(!function_exists('categorySelectRaw')){
    function categorySelectRaw($table = 'products'){
        $rawQuery = "
            (
                SELECT COUNT(id) 
                FROM {$table}s
                JOIN {$table}_catalogue_{$table} as tb3 ON tb3.{$table}_id = {$table}s.id
                WHERE tb3.{$table}_catalogue_id IN (
                    SELECT id
                    FROM {$table}_catalogues as parent_category
                    WHERE lft >= (SELECT lft FROM {$table}_catalogues as pc WHERE pc.id = {$table}_catalogues.id)
                    AND rgt <= (SELECT rgt FROM {$table}_catalogues as pc WHERE pc.id = {$table}_catalogues.id)
                )
            ) as {$table}s_count 
        "; 
        return $rawQuery;
    }
}


if(!function_exists('sortString')){
    function sortString($string = ''){
        $extract = explode(',', $string);
        $extract = array_map('trim', $extract);
        sort($extract, SORT_NUMERIC);
        $newArray = implode(',', $extract);
        return $newArray;
    }
}


if(!function_exists('sortAttributeId')){
    function sortAttributeId(array $attributeId = []){
        sort($attributeId, SORT_NUMERIC);
        $attributeId = implode(',', $attributeId);
        return $attributeId;
    }
}


if(!function_exists('vnpayConfig')){
    function vnpayConfig(){
        return [
            'vnp_Url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
            'vnp_Returnurl' => env('VNPAY_RETURN_URL', write_url('return/vnpay')),
            'vnp_TmnCode' => env('VNPAY_TMN_CODE', 'RLE42FCR'),
            'vnp_HashSecret' => env('VNPAY_HASH_SECRET', 'OQPUUZRVSSJASOQVUQHHURHBXGDIMBTU'),
            'vnp_apiUrl' => env('VNPAY_API_URL', 'http://sandbox.vnpayment.vn/merchant_webapi/merchant.html'),
            'apiUrl' => env('VNPAY_TRANSACTION_API', 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction')
        ];
    }
}


if(!function_exists('momoConfig')){
    function momoConfig(){
        return [
            'partnerCode' => env('MOMO_PARTNER_CODE', 'MOMOBKUN20180529'),
            'accessKey' => env('MOMO_ACCESS_KEY', 'klm05TvNBzhg7h7j'),
            'secretKey' => env('MOMO_SECRET_KEY', 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa'),
        ];
    }
}

if(!function_exists('zaloConfig')){
    function zaloConfig(){
        return [
            'appid' => env('ZALOPAY_APPID', '553'),
            'key1' => env('ZALOPAY_KEY1', '9phuAOYhan4urywHTh0ndEXiV3pKHr5Q'),
            'key2' => env('ZALOPAY_KEY2', 'Iyz2habzyr7AG8SgvoBCbKwKi3UzlLi3'),
        ];
    }
}

if(!function_exists('execPostRequest')){
    function execPostRequest($url, $data){
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($data))
        );
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        //execute post
        $result = curl_exec($ch);
        //close connection
        curl_close($ch);
        return $result;
    }
}


if(!function_exists('getReviewName')){
    function getReviewName($string){
        // $string = Nguyễn Công Tuấn
        $words = explode(' ', $string);
        $initialize = '';
        foreach($words as $key => $val){
            $initialize .= strtoupper(substr($val, 0, 1));
        }
        return $initialize;
    }
}


if(!function_exists('generateStar')){
    function generateStar($rating){
        $rating = max(1, min(5, $rating));
        $output = '<div class="review-star">';
            for($i = 1; $i <= $rating; $i++){
                $output .= '<i class="fa fa-star"></i>';
            }
            for($i = $rating + 1; $i <= 5; $i++){
                $output .= '<i class="fa fa-star-o"></i>';
            }
        $output .= '</div>';
        return $output;
    }
}


if(!function_exists('convertCombineArray')){
    function convertCombineArray(mixed $data, $mix_1 = ''){
        $array = [];
        foreach($data as $key => $val){
            $array[$val->id] = (($mix_1 != '') ? $val->{$mix_1} : $val->code).' / '.$val->phone;
        }
        return $array;
    }
}


if(!function_exists('convertArray')){
    function convertArray($datas){
        $id = [];
        foreach ($datas as $data) {
            $id[]= $data->id;
        }
        return $id;
    }
}

if(!function_exists('convertToIdNameArray')){
    function convertToIdNameArray($customers)
    {
        $result = [];
        foreach($customers as $customer){
            $result[$customer->id] = $customer->name;
        }
        return $result;
    }
}

if(!function_exists('generateBookingGroupId')){
    function generateBookingGroupId()
    {
        // Insert vào bảng sequence và lấy id tự tăng
        $id = DB::table('booking_group_sequences')->insertGetId([]);
        return $id;
    }
}

if(!function_exists('formatBookingGroupId')){
    function formatBookingGroupId($number)
    {
        return 'BOOK' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}

if(!function_exists('generatePOCode')){
    /**
     * Tạo mã PO tự động theo quy định - SIMPLIFIED VERSION
     * Format: PREFIX-PO#mã khách hàng-ngày tạo đơn-thứ tự đơn trong ngày
     * 
     * Sequence tăng dần liên tục cho TẤT CẢ loại sản phẩm trong cùng ngày:
     * VD: OLI-001, OLI-002, IST-003, BIO-004, OLI-005...
     * 
     * @param array $products Danh sách sản phẩm trong đơn hàng
     * @param int $customerId ID khách hàng
     * @return string Mã PO được tạo
     */
    function generatePOCode($products, $customerId = null)
    {
        try {
            // Xác định prefix dựa trên loại sản phẩm
            $prefix = determinePOPrefix($products);
            
            // Lấy mã khách hàng thực tế từ database
            $customerCode = '00000'; // Mặc định
            if ($customerId) {
                try {
                    $customer = \App\Models\Customer::find($customerId);
                    if ($customer && !empty($customer->code)) {
                        $customerCode = $customer->code;
                    } else {
                        // Fallback: sử dụng ID nếu chưa có mã
                        $customerCode = str_pad($customerId, 5, '0', STR_PAD_LEFT);
                    }
                } catch (\Exception $e) {
                    // Nếu có lỗi khi lấy customer, sử dụng ID làm fallback
                    \Log::warning('Error retrieving customer for PO code generation', [
                        'customer_id' => $customerId,
                        'error' => $e->getMessage()
                    ]);
                    $customerCode = str_pad($customerId, 5, '0', STR_PAD_LEFT);
                }
            }
            
            // Ngày tạo đơn (format: DDMMYY)
            $orderDate = now()->format('dmy');
            
            // Luôn sử dụng sequence chung tăng dần cho tất cả loại sản phẩm
            $orderSequence = getPOCodeSequenceForToday();
            
            // ✅ Nếu không có prefix, chỉ trả về PO#... (không có prefix và dấu "-")
            if (empty($prefix)) {
                $poCode = 'PO#' . $customerCode . '-' . $orderDate . '-' . $orderSequence;
            } else {
                $poCode = $prefix . '-PO#' . $customerCode . '-' . $orderDate . '-' . $orderSequence;
            }
            
            // Log để debug
            \Log::info('Generated PO code', [
                'po_code' => $poCode,
                'prefix' => $prefix,
                'customer_id' => $customerId,
                'customer_code' => $customerCode,
                'order_date' => $orderDate,
                'sequence' => $orderSequence
            ]);
            
            return $poCode;
        } catch (\Exception $e) {
            \Log::error('Error generating PO code', [
                'customer_id' => $customerId,
                'products' => $products,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            // Fallback: Tạo mã PO đơn giản nếu có lỗi
            $customerCode = $customerId ? str_pad($customerId, 5, '0', STR_PAD_LEFT) : '00000';
            $orderDate = now()->format('dmy');
            $orderSequence = getPOCodeSequenceForToday();
            return 'PO#' . $customerCode . '-' . $orderDate . '-' . $orderSequence;
        }
    }
}

if(!function_exists('generatePOCodePreview')){
    /**
     * Tạo mã PO preview (không tăng sequence) để hiển thị trong giỏ hàng
     * Format: PREFIX-PO#mã khách hàng-ngày tạo đơn-XXX
     * 
     * @param array $products Danh sách sản phẩm trong đơn hàng
     * @param int $customerId ID khách hàng
     * @return string Mã PO preview
     */
    function generatePOCodePreview($products, $customerId = null)
    {
        // Xác định prefix dựa trên loại sản phẩm
        $prefix = determinePOPrefix($products);
        
        // Lấy mã khách hàng thực tế từ database
        $customerCode = '00000'; // Mặc định
        if ($customerId) {
            $customer = \App\Models\Customer::find($customerId);
            if ($customer && $customer->code) {
                $customerCode = $customer->code;
            } else {
                // Fallback: sử dụng ID nếu chưa có mã
                $customerCode = str_pad($customerId, 5, '0', STR_PAD_LEFT);
            }
        }
        
        // Ngày tạo đơn (format: DDMMYY)
        $orderDate = now()->format('dmy');
        
        // Sử dụng XXX để chỉ ra đây là preview
        $orderSequence = 'XXX';
        
        // ✅ Nếu không có prefix, chỉ trả về PO#... (không có prefix và dấu "-")
        if (empty($prefix)) {
            return 'PO#' . $customerCode . '-' . $orderDate . '-' . $orderSequence;
        }
        
        return $prefix . '-PO#' . $customerCode . '-' . $orderDate . '-' . $orderSequence;
    }
}

if(!function_exists('determinePOPrefix')){
    /**
     * Xác định prefix cho mã PO dựa trên nhóm sản phẩm trong database
     * 
     * @param array $products Danh sách sản phẩm
     * @return string Prefix tương ứng
     */
    function determinePOPrefix($products)
    {
        // Log để debug
        \Log::info('determinePOPrefix called', [
            'products_count' => count($products),
            'products' => array_map(function($p) {
                return [
                    'id' => $p['id'] ?? null,
                    'name' => $p['name'] ?? null,
                    'product_type' => $p['product_type'] ?? null,
                    'product_catalogue_id' => $p['product_catalogue_id'] ?? null,
                    'has_oligo_sequences' => isset($p['oligo_sequences']) && is_array($p['oligo_sequences']) && !empty($p['oligo_sequences'])
                ];
            }, $products)
        ]);
        
        // Kiểm tra từng sản phẩm trong đơn hàng
        foreach ($products as $product) {
            // ✅ Ưu tiên 0: Kiểm tra oligo_sequences (sản phẩm oligo chắc chắn)
            // Check cả trong product và options (vì có thể được lưu ở options)
            $hasOligoSequences = false;
            if (isset($product['oligo_sequences']) && is_array($product['oligo_sequences']) && !empty($product['oligo_sequences'])) {
                $hasOligoSequences = true;
            } elseif (isset($product['options']['oligo_sequences']) && is_array($product['options']['oligo_sequences']) && !empty($product['options']['oligo_sequences'])) {
                $hasOligoSequences = true;
            }
            
            if ($hasOligoSequences) {
                \Log::info('determinePOPrefix: Found oligo_sequences, returning OLI');
                return 'OLI';
            }
            
            // ✅ Ưu tiên 1: Kiểm tra product_type nếu có (case-insensitive)
            // ✅ QUAN TRỌNG: Chỉ sử dụng product_type khi có product_catalogue_id
            // Nếu không có product_catalogue_id, không sử dụng product_type được xác định từ tên sản phẩm
            // → Mã PO sẽ không có prefix (chỉ là PO#...)
            $hasProductCatalogueId = isset($product['product_catalogue_id']) && !empty($product['product_catalogue_id']);
            
            if ($hasProductCatalogueId) {
                // Chỉ kiểm tra product_type khi có product_catalogue_id
                $productType = null;
                if (isset($product['product_type']) && !empty($product['product_type'])) {
                    $productType = strtolower(trim($product['product_type']));
                } elseif (isset($product['options']['product_type']) && !empty($product['options']['product_type'])) {
                    $productType = strtolower(trim($product['options']['product_type']));
                } elseif (isset($product['options']['type']) && !empty($product['options']['type'])) {
                    // Check options['type'] = 'oligo'
                    $productType = strtolower(trim($product['options']['type']));
                }
                
                if ($productType) {
                    \Log::info('determinePOPrefix: Checking product_type (has catalogue_id)', [
                        'product_type' => $productType,
                        'source' => isset($product['product_type']) ? 'product' : (isset($product['options']['product_type']) ? 'options.product_type' : 'options.type')
                    ]);
                    switch ($productType) {
                        case 'equipment':
                            \Log::info('determinePOPrefix: Returning IST from product_type');
                            return 'IST';
                        case 'service':
                            \Log::info('determinePOPrefix: Returning SER from product_type');
                            return 'SER';
                        case 'bio':
                            \Log::info('determinePOPrefix: Returning BIO from product_type');
                            return 'BIO';
                        case 'oligo':
                            \Log::info('determinePOPrefix: Returning OLI from product_type');
                            return 'OLI';
                    }
                }
            } else {
                // Nếu không có product_catalogue_id, không sử dụng product_type
                \Log::info('determinePOPrefix: No product_catalogue_id, skipping product_type check');
            }
            
            // ✅ Ưu tiên 2: Kiểm tra nhóm sản phẩm từ database
            // CHỈ check catalogue nếu CHƯA xác định được từ oligo_sequences hoặc product_type
            // Vì oligo_sequences và product_type đã được check ở trên, nếu đến đây nghĩa là chưa xác định được
            if ($hasProductCatalogueId) {
                $prefix = getPOPrefixFromCatalogueId($product['product_catalogue_id']);
                \Log::info('determinePOPrefix: Checking product_catalogue_id', [
                    'catalogue_id' => $product['product_catalogue_id'],
                    'prefix' => $prefix
                ]);
                // ✅ FIX: Phân biệt null (Tất Cả) vs không tìm thấy
                // - Nếu trả về string → Dùng prefix đó
                // - Nếu trả về null → Sản phẩm thuộc "Tất Cả", fallback sang logic khác
                // - Nếu trả về false/empty → Không tìm thấy, tiếp tục
                if ($prefix !== null && $prefix !== false && $prefix !== '') {
                    \Log::info('determinePOPrefix: Returning prefix from catalogue', ['prefix' => $prefix]);
                    return $prefix;
                }
                // Nếu $prefix = null (catalogue "Tất Cả"), tiếp tục kiểm tra fallback
                // Chỉ fallback khi đã có product_catalogue_id nhưng trả về null
            }
            
            // ✅ Ưu tiên 3: Kiểm tra tên sản phẩm (fallback) - CHỈ khi đã có product_catalogue_id nhưng trả về null
            // ✅ QUAN TRỌNG: Nếu KHÔNG có product_catalogue_id, KHÔNG fallback sang kiểm tra tên sản phẩm
            // → Mã PO sẽ không có prefix (chỉ là PO#...)
            if ($hasProductCatalogueId) {
                // Chỉ kiểm tra tên sản phẩm khi đã có product_catalogue_id nhưng trả về null (nhóm "Tất Cả")
                $productName = $product['name'] ?? '';
                $productType = determineProductTypeFromName($productName);
                \Log::info('determinePOPrefix: Checking product name (has catalogue_id)', [
                    'name' => $productName,
                    'detected_type' => $productType
                ]);
                if (!empty($productType)) {
                    switch ($productType) {
                        case 'equipment':
                            \Log::info('determinePOPrefix: Returning IST from product name');
                            return 'IST';
                        case 'service':
                            \Log::info('determinePOPrefix: Returning SER from product name');
                            return 'SER';
                        case 'bio':
                            \Log::info('determinePOPrefix: Returning BIO from product name');
                            return 'BIO';
                        case 'oligo':
                            \Log::info('determinePOPrefix: Returning OLI from product name');
                            return 'OLI';
                    }
                }
            } else {
                // Nếu không có product_catalogue_id, không fallback sang kiểm tra tên
                // → Mã PO sẽ không có prefix
                \Log::info('determinePOPrefix: No product_catalogue_id, skipping name check', [
                    'product_name' => $product['name'] ?? ''
                ]);
            }
            
            // ✅ FIX QUAN TRỌNG: Nếu đến đây mà vẫn chưa xác định được prefix,
            // nhưng có product_type = 'oligo' hoặc oligo_sequences (có thể bị miss ở trên),
            // CHỈ áp dụng safety net khi đã có product_catalogue_id
            // Nếu không có product_catalogue_id, không áp dụng safety net → trả về prefix rỗng
            if ($hasProductCatalogueId) {
                if (isset($product['product_type']) && strtolower(trim($product['product_type'])) === 'oligo') {
                    \Log::warning('determinePOPrefix: Safety net - returning OLI from product_type (should have been caught earlier)');
                    return 'OLI';
                }
                if (isset($product['options']['type']) && strtolower(trim($product['options']['type'])) === 'oligo') {
                    \Log::warning('determinePOPrefix: Safety net - returning OLI from options.type (should have been caught earlier)');
                    return 'OLI';
                }
            }
            
            // ✅ Nếu không có product_catalogue_id, tiếp tục sản phẩm tiếp theo
            // (chỉ trả về empty khi tất cả sản phẩm đều không có product_catalogue_id)
        }
        
        // ✅ Nếu không chọn nhóm sản phẩm và không xác định được, trả về chuỗi rỗng (không có prefix)
        \Log::warning('determinePOPrefix: No prefix found, returning empty string');
        return '';
    }
}


if(!function_exists('getOrderSequenceForToday')){
    /**
     * Lấy thứ tự đơn hàng trong ngày hiện tại
     * Sử dụng database transaction với lock để tránh race condition
     */
    function getOrderSequenceForToday()
    {
        $today = now()->format('Y-m-d');
        
        // Sử dụng database transaction với lock để đảm bảo không trùng lặp
        return DB::transaction(function () use ($today) {
            // Đếm số đơn hàng đã tạo trong ngày với lock
            $count = DB::table('orders')
                ->whereDate('created_at', $today)
                ->lockForUpdate() // Khóa để tránh race condition
                ->count();
            
            // Số thứ tự = số lượng đơn hiện có + 1
            $sequence = $count + 1;
            
            return str_pad($sequence, 3, '0', STR_PAD_LEFT);
        });
    }
}

if(!function_exists('generateNextOrderCode')){
    /**
     * Tạo mã đơn hàng liên tục (tái sử dụng mã đơn đã bị hủy)
     * - Ưu tiên tái sử dụng mã đơn nhỏ nhất đã bị xóa (soft delete)
     * - Nếu không có mã nào bị xóa, mới tạo mã mới = MAX(code) + 1
     * - Chỉ xử lý các code là số nguyên nhỏ (< 1000000) để loại bỏ timestamp
     * Sử dụng database lock để tránh race condition
     * 
     * @return int Mã đơn hàng tiếp theo (tái sử dụng hoặc mã mới)
     */
    function generateNextOrderCode()
    {
        // Sử dụng database transaction với lock để đảm bảo không trùng lặp
        return DB::transaction(function () {
            $maxRetries = 10; // Số lần thử tối đa để tránh infinite loop
            $retryCount = 0;
            
            while ($retryCount < $maxRetries) {
                // ✅ BƯỚC 1: Tìm mã đơn nhỏ nhất đã bị xóa (soft delete) để tái sử dụng
                // Chỉ lấy các code là số nguyên nhỏ (< 1000000) để loại bỏ timestamp
                $deletedOrderCode = DB::table('orders')
                    ->whereNotNull('deleted_at') // Chỉ lấy order đã bị xóa
                    ->whereRaw('CAST(code AS UNSIGNED) < 1000000') // Loại bỏ timestamp (code < 1000000)
                    ->whereRaw('code REGEXP "^[0-9]+$"') // Chỉ lấy code là số nguyên
                    ->lockForUpdate() // Khóa để tránh race condition
                    ->orderByRaw('CAST(code AS UNSIGNED) ASC') // Sắp xếp theo số
                    ->value('code'); // Lấy giá trị nhỏ nhất
                
                // Nếu có mã đơn đã bị xóa, kiểm tra xem có đang được sử dụng không
                if ($deletedOrderCode !== null && is_numeric($deletedOrderCode)) {
                    $code = (int)$deletedOrderCode;
                    if ($code > 0 && $code < 1000000) {
                        // ✅ Kiểm tra xem code này có đang được sử dụng bởi order chưa bị xóa không
                        $exists = DB::table('orders')
                            ->whereNull('deleted_at')
                            ->where('code', $code)
                            ->lockForUpdate()
                            ->exists();
                        
                        // Nếu code chưa được sử dụng, tái sử dụng nó
                        if (!$exists) {
                            return $code;
                        }
                        // Nếu code đã được sử dụng, tiếp tục tìm code tiếp theo
                    }
                }
                
                // ✅ BƯỚC 2: Nếu không có mã nào bị xóa hoặc tất cả đã được sử dụng, tạo mã mới
                // Lấy mã đơn hàng lớn nhất từ các order chưa bị xóa
                // Chỉ lấy các code là số nguyên nhỏ (< 1000000) để loại bỏ timestamp
                $maxCode = DB::table('orders')
                    ->whereNull('deleted_at') // Chỉ đếm order chưa bị xóa
                    ->whereRaw('CAST(code AS UNSIGNED) < 1000000') // Loại bỏ timestamp
                    ->whereRaw('code REGEXP "^[0-9]+$"') // Chỉ lấy code là số nguyên
                    ->lockForUpdate() // Khóa để tránh race condition
                    ->orderByRaw('CAST(code AS UNSIGNED) DESC') // Sắp xếp theo số giảm dần
                    ->value('code'); // Lấy giá trị lớn nhất
                
                // Nếu chưa có order nào với code hợp lệ, bắt đầu từ 1
                if (!$maxCode || !is_numeric($maxCode)) {
                    $newCode = 1;
                } else {
                    $maxCodeInt = (int)$maxCode;
                    // Đảm bảo maxCode là số hợp lệ (< 1000000)
                    if ($maxCodeInt >= 1000000) {
                        $newCode = 1;
                    } else {
                        // Mã đơn hàng tiếp theo = MAX(code) + 1
                        $newCode = $maxCodeInt + 1;
                    }
                }
                
                // ✅ Kiểm tra xem code mới có đang được sử dụng không
                $exists = DB::table('orders')
                    ->whereNull('deleted_at')
                    ->where('code', $newCode)
                    ->lockForUpdate()
                    ->exists();
                
                // Nếu code chưa được sử dụng, trả về nó
                if (!$exists) {
                    return $newCode;
                }
                
                // Nếu code đã được sử dụng (race condition), thử lại với code lớn hơn
                $retryCount++;
                // Sleep ngắn để tránh busy loop
                usleep(10000); // 10ms
            }
            
            // Nếu vẫn không tìm được code sau nhiều lần thử, throw exception
            throw new \Exception('Không thể tạo mã đơn hàng duy nhất sau ' . $maxRetries . ' lần thử');
        });
    }
}

if(!function_exists('computeMaxPoSequenceFromOrdersForDate')){
    /**
     * Đọc MAX suffix sequence trong po_codes của orders (chưa xóa) trong ngày — chỉ dùng khi seed bảng po_code_sequences.
     */
    function computeMaxPoSequenceFromOrdersForDate(string $ymdDate, string $orderDateDmy): int
    {
        $maxSequence = 0;
        $orders = DB::table('orders')
            ->whereNull('deleted_at')
            ->whereDate('created_at', $ymdDate)
            ->whereNotNull('po_codes')
            ->select('id', 'po_codes')
            ->get();

        foreach ($orders as $order) {
            try {
                $poCodes = is_string($order->po_codes) ? json_decode($order->po_codes, true) : $order->po_codes;
                if (! is_array($poCodes)) {
                    continue;
                }
                foreach ($poCodes as $poData) {
                    if (empty($poData['po_code'] ?? null)) {
                        continue;
                    }
                    if (preg_match('/-' . preg_quote($orderDateDmy, '/') . '-(\d+)$/', $poData['po_code'], $matches)) {
                        $maxSequence = max($maxSequence, (int) $matches[1]);
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('computeMaxPoSequenceFromOrdersForDate: parse error', [
                    'order_id' => $order->id ?? null,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $maxSequence;
    }
}

if(!function_exists('getPOCodeSequenceForToday')){
    /**
     * Sequence PO theo ngày — một dòng po_code_sequences, lock ngắn.
     *
     * - Không quét orders trong transaction sau lock (đó là nguyên nhân timeout 60s).
     * - Nếu config ordering.po_sequence_sync_from_orders = true: khi last_sequence = 0,
     *   gọi computeMaxPoSequenceFromOrdersForDate() TRƯỚC khi lock (vẫn tốn thời gian nhưng không chặn user khác).
     * - Mặc định false: cold start = 001 (đặt PO_SEQUENCE_SYNC_FROM_ORDERS=true hoặc sửa tay last_sequence nếu cần khớp legacy).
     * - Nếu đang trong transaction (CartService::order), không bọc DB::transaction() thêm.
     */
    function getPOCodeSequenceForToday()
    {
        static $poSeqTableExists = null;
        if ($poSeqTableExists === null) {
            $poSeqTableExists = Schema::hasTable('po_code_sequences');
        }
        if (! $poSeqTableExists) {
            \Log::error('Bảng po_code_sequences chưa tồn tại. Chạy: php artisan migrate');

            throw new \RuntimeException('Thiếu bảng po_code_sequences. Vui lòng chạy migration.');
        }

        $today = now()->format('Y-m-d');
        $orderDate = now()->format('dmy');

        DB::table('po_code_sequences')->insertOrIgnore([
            'date' => $today,
            'last_sequence' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $peek = DB::table('po_code_sequences')->where('date', $today)->first();
        $preMaxFromOrders = null;
        if (
            $peek
            && (int) $peek->last_sequence === 0
            && config('ordering.po_sequence_sync_from_orders', false)
        ) {
            $preMaxFromOrders = computeMaxPoSequenceFromOrdersForDate($today, $orderDate);
        }

        $assignNext = function () use ($today, $preMaxFromOrders) {
            $row = DB::table('po_code_sequences')->where('date', $today)->lockForUpdate()->first();
            if (! $row) {
                throw new \RuntimeException('Không thể khóa sequence PO cho ngày ' . $today);
            }

            if ((int) $row->last_sequence === 0) {
                $next = (int) ($preMaxFromOrders ?? 0) + 1;
            } else {
                $next = (int) $row->last_sequence + 1;
            }

            DB::table('po_code_sequences')->where('id', $row->id)->update([
                'last_sequence' => $next,
                'updated_at' => now(),
            ]);

            return $next;
        };

        $sequence = DB::transactionLevel() > 0
            ? $assignNext()
            : DB::transaction($assignNext);

        return str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}

if(!function_exists('getPOCodeSequenceBatchForToday')){
    /**
     * Cấp một dải N sequence liên tiếp trong 1 lần lock — tránh N lần lock riêng lẻ.
     *
     * @param int $count Số lượng sequence cần cấp (>= 1)
     * @return int[] Mảng $count giá trị sequence nguyên (chưa format), tăng dần liên tiếp.
     */
    function getPOCodeSequenceBatchForToday(int $count = 1): array
    {
        if ($count <= 0) {
            return [];
        }

        static $poSeqTableExists = null;
        if ($poSeqTableExists === null) {
            $poSeqTableExists = Schema::hasTable('po_code_sequences');
        }
        if (! $poSeqTableExists) {
            \Log::error('Bảng po_code_sequences chưa tồn tại.');
            throw new \RuntimeException('Thiếu bảng po_code_sequences. Vui lòng chạy migration.');
        }

        $today     = now()->format('Y-m-d');
        $orderDate = now()->format('dmy');

        DB::table('po_code_sequences')->insertOrIgnore([
            'date'          => $today,
            'last_sequence' => 0,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $peek = DB::table('po_code_sequences')->where('date', $today)->first();
        $preMaxFromOrders = null;
        if (
            $peek
            && (int) $peek->last_sequence === 0
            && config('ordering.po_sequence_sync_from_orders', false)
        ) {
            $preMaxFromOrders = computeMaxPoSequenceFromOrdersForDate($today, $orderDate);
        }

        $assignBatch = function () use ($today, $count, $preMaxFromOrders) {
            $row = DB::table('po_code_sequences')->where('date', $today)->lockForUpdate()->first();
            if (! $row) {
                throw new \RuntimeException('Không thể khóa sequence PO cho ngày ' . $today);
            }

            $base = (int) $row->last_sequence === 0
                ? (int) ($preMaxFromOrders ?? 0)
                : (int) $row->last_sequence;

            $last = $base + $count;

            DB::table('po_code_sequences')->where('id', $row->id)->update([
                'last_sequence' => $last,
                'updated_at'    => now(),
            ]);

            // Trả về mảng: [base+1, base+2, ..., base+count]
            return range($base + 1, $last);
        };

        return DB::transactionLevel() > 0
            ? $assignBatch()
            : DB::transaction($assignBatch);
    }
}

if(!function_exists('getPOCodeSequenceForProductType')){
    /**
     * Lấy thứ tự mã PO theo loại sản phẩm trong ngày hiện tại
     * Tạo sequence riêng cho từng loại sản phẩm (OLI, BIO, SER, IST)
     * Sử dụng database lock để tránh race condition khi nhiều người đặt cùng lúc
     * 
     * @param string $productType Loại sản phẩm (oligo, bio, service, equipment)
     * @return string Sequence được format (001, 002, 003...)
     */
    function getPOCodeSequenceForProductType($productType = 'oligo')
    {
        $today = now()->format('Y-m-d');
        // Map product type to correct prefix
        $prefixMap = [
            'oligo' => 'OLI',
            'bio' => 'BIO', 
            'service' => 'SER',
            'equipment' => 'IST'
        ];
        $prefix = $prefixMap[$productType] ?? strtoupper(substr($productType, 0, 3));
        
        // Tạo bảng sequence nếu chưa có
        $tableName = "po_sequences_{$prefix}";
        
        // Kiểm tra và tạo bảng sequence nếu chưa tồn tại
        if (!DB::getSchemaBuilder()->hasTable($tableName)) {
            DB::statement("CREATE TABLE {$tableName} (
                id INT AUTO_INCREMENT PRIMARY KEY,
                date DATE NOT NULL,
                sequence INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_date (date)
            )");
        }
        
        // Sử dụng lockForUpdate bên trong transaction để tránh race condition
        $newSequence = DB::transaction(function () use ($tableName, $today) {
            $sequenceRecord = DB::table($tableName)
                ->where('date', $today)
                ->lockForUpdate()
                ->first();

            if ($sequenceRecord) {
                $next = $sequenceRecord->sequence + 1;
                DB::table($tableName)
                    ->where('date', $today)
                    ->update(['sequence' => $next, 'updated_at' => now()]);
                return $next;
            } else {
                DB::table($tableName)->insert([
                    'date'       => $today,
                    'sequence'   => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return 1;
            }
        });
        
        return str_pad($newSequence, 3, '0', STR_PAD_LEFT);
    }
}

if(!function_exists('getPOPrefixFromCatalogueId')){
    /**
     * Lấy prefix PO dựa trên ID nhóm sản phẩm
     * 
     * @param int $catalogueId ID nhóm sản phẩm
     * @return string|null Prefix tương ứng hoặc null
     */
    function getPOPrefixFromCatalogueId($catalogueId)
    {
        // ✅ DYNAMIC: Lấy product_type trực tiếp từ database
        // → Không cần sửa code khi thêm sản phẩm mới!
        
        try {
            $catalogue = \App\Models\ProductCatalogue::find($catalogueId);
            
            if ($catalogue) {
                // ✅ SPECIAL: Catalogue "Tất Cả Sản Phẩm" (ID: 31) có product_type = null
                // → Return null để đánh dấu là "nhận TẤT CẢ"
                if ($catalogue->product_type === null) {
                    return null; // Catalogue đặc biệt: Tất Cả Sản Phẩm
                }
                
                return $catalogue->product_type; // IST, SER, BIO, OLI
            }
        } catch (\Exception $e) {
            // Fallback nếu có lỗi database
        }
        
        // Fallback: Mapping tĩnh cho các catalogues cũ (chỉ sử dụng khi cột product_type chưa được cấu hình)
        $fallbackMapping = [
            36 => 'OLI',
            37 => 'OLI',
            38 => 'OLI',
            39 => 'OLI', // Oligo
            34 => 'BIO',
            35 => 'BIO', // Bio
            32 => 'IST', // Thiết bị
            31 => null,  // Tất cả sản phẩm
        ];

        // Nếu không tìm thấy trong mapping fallback thì trả về null để cho determineProductTypeFromName() xử lý
        return $fallbackMapping[$catalogueId] ?? null;
    }
}

if(!function_exists('determineProductTypeFromName')){
    /**
     * Xác định loại sản phẩm dựa trên tên sản phẩm (fallback)
     * 
     * @param string $productName Tên sản phẩm
     * @return string Loại sản phẩm
     */
    function determineProductTypeFromName($productName)
    {
        $name = strtolower($productName);
        
        // Kiểm tra thiết bị
        if (strpos($name, 'thiết bị') !== false || strpos($name, 'equipment') !== false || 
            strpos($name, 'máy') !== false || strpos($name, 'device') !== false ||
            strpos($name, 'spotcheck') !== false || strpos($name, 'machine') !== false) {
            return 'equipment';
        }
        
        // Kiểm tra dịch vụ
        if (strpos($name, 'dịch vụ') !== false || strpos($name, 'service') !== false || 
            strpos($name, 'xét nghiệm') !== false) {
            return 'service';
        }
        
        // Kiểm tra sinh phẩm
        if (strpos($name, 'hóa chất') !== false || strpos($name, 'kit') !== false || 
            strpos($name, 'pcr') !== false || strpos($name, 'reagent') !== false ||
            strpos($name, 'buffer') !== false || strpos($name, 'enzyme') !== false ||
            strpos($name, 'bio') !== false) {
            return 'bio';
        }
        
        // Kiểm tra oligo
        if (strpos($name, 'oligo') !== false || strpos($name, 'primer') !== false || 
            strpos($name, 'probe') !== false || strpos($name, 'taqman') !== false) {
            return 'oligo';
        }
        
        // Mặc định là oligo
        return 'oligo';
    }
}

if(!function_exists('generateMultiplePOCodes')){
    /**
     * Tạo nhiều mã PO cho từng sản phẩm trong đơn hàng - SIMPLIFIED VERSION
     * 
     * Mỗi sản phẩm sẽ tạo mã PO mới với sequence tăng dần liên tục:
     * VD: OLI-001, OLI-002, IST-003, BIO-004, OLI-005...
     * 
     * Nếu sản phẩm đã có mã PO, sử dụng mã đó.
     * 
     * @param array $products Danh sách sản phẩm trong đơn hàng
     * @param int $customerId ID khách hàng
     * @return array Mảng các mã PO với thông tin sản phẩm
     */
    function generateMultiplePOCodes($products, $customerId = null)
    {
        $poCodes = [];

        // --- Bước 1: Lấy mã khách hàng một lần ---
        $customerCode = '00000';
        if ($customerId) {
            try {
                $customer = \App\Models\Customer::find($customerId);
                $customerCode = ($customer && !empty($customer->code))
                    ? $customer->code
                    : str_pad($customerId, 5, '0', STR_PAD_LEFT);
            } catch (\Exception $e) {
                $customerCode = str_pad($customerId, 5, '0', STR_PAD_LEFT);
            }
        }

        $orderDate = now()->format('dmy');

        // --- Bước 2: Đếm số sản phẩm cần cấp sequence mới (chưa có existing_po_code) ---
        $needSequence = 0;
        foreach ($products as $product) {
            if (empty($product['existing_po_code'])) {
                $needSequence++;
            }
        }

        // --- Bước 3: Cấp toàn bộ sequence cần thiết trong 1 lần lock ---
        $sequences = $needSequence > 0
            ? getPOCodeSequenceBatchForToday($needSequence)
            : [];

        // --- Bước 4: Xây dựng po_codes array ---
        $seqIdx = 0;
        foreach ($products as $product) {
            // Xác định product_type dựa trên product_catalogue_id nếu có
            $productType = $product['product_type'] ?? 'oligo';
            if (isset($product['product_catalogue_id'])) {
                $prefix = getPOPrefixFromCatalogueId($product['product_catalogue_id']);
                if ($prefix !== null && $prefix !== false && $prefix !== '') {
                    $productType = strtolower($prefix);
                }
            }

            // Nếu sản phẩm đã có mã PO sẵn, sử dụng mã đó
            if (!empty($product['existing_po_code'])) {
                $poCode = $product['existing_po_code'];
            } else {
                // Lấy sequence từ batch đã cấp sẵn (không lock lại)
                $seq = $sequences[$seqIdx++] ?? 1;
                $sequenceStr = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                $rawPrefix = determinePOPrefix([$product]);
                $poCode = empty($rawPrefix)
                    ? 'PO#' . $customerCode . '-' . $orderDate . '-' . $sequenceStr
                    : $rawPrefix . '-PO#' . $customerCode . '-' . $orderDate . '-' . $sequenceStr;

                \Log::info('Generated PO code (batch)', [
                    'po_code'       => $poCode,
                    'prefix'        => $rawPrefix,
                    'customer_code' => $customerCode,
                    'sequence'      => $sequenceStr,
                ]);
            }

            // Mỗi sản phẩm luôn có một entry riêng để mapping theo index hoạt động đúng
            $poCodes[] = [
                'po_code'      => $poCode,
                'product_type' => $productType,
                'product_count' => 1,
                'products'     => [[
                    'id'    => $product['id'],
                    'name'  => $product['name'],
                    'qty'   => $product['qty'],
                    'price' => $product['price'] ?? 0,
                ]],
            ];
        }

        return $poCodes;
    }
}

if(!function_exists('resolvePOCodeForOrderProduct')){
    /**
     * Tìm mã PO tương ứng với một sản phẩm trong đơn hàng dựa trên mapping products trong po_codes
     *
     * @param mixed $order    Đối tượng Order đã load quan hệ products (nếu cần)
     * @param mixed $productId ID sản phẩm cần tìm mã PO
     * @return string|null    Mã PO trùng khớp hoặc null nếu không tìm thấy
     */
    function resolvePOCodeForOrderProduct($order, $productId): ?string
    {
        if (!$order || $productId === null) {
            return null;
        }

        $poCodes = $order->po_codes ?? null;

        if ($poCodes instanceof \Illuminate\Support\Collection) {
            $poCodes = $poCodes->toArray();
        }

        if (!is_array($poCodes)) {
            return null;
        }

        foreach ($poCodes as $poData) {
            $poCode = $poData['po_code'] ?? null;
            if (!$poCode) {
                continue;
            }

            $products = $poData['products'] ?? [];
            if ($products instanceof \Illuminate\Support\Collection) {
                $products = $products->toArray();
            }

            if (!is_array($products)) {
                continue;
            }

            foreach ($products as $productInfo) {
                $productInfoId = $productInfo['id'] ?? $productInfo['product_id'] ?? null;
                if ($productInfoId !== null && (string)$productInfoId === (string)$productId) {
                    return $poCode;
                }

                if (isset($productInfo['order_product_id']) && isset($order->products)) {
                    foreach ($order->products as $orderProduct) {
                        $pivotId = $orderProduct->pivot->id ?? null;
                        if ($pivotId !== null && (string)$pivotId === (string)$productInfo['order_product_id']) {
                            return $poCode;
                        }
                    }
                }
            }
        }

        return null;
    }
}

if(!function_exists('generatePOCodeWithSequence')){
    /**
     * Tạo mã PO với sequence đã cho sẵn
     * 
     * @param array $products Danh sách sản phẩm
     * @param int $customerId ID khách hàng
     * @param string $sequence Sequence đã cho sẵn
     * @return string Mã PO được tạo
     */
    function generatePOCodeWithSequence($products, $customerId = null, $sequence = '001')
    {
        // Xác định prefix dựa trên loại sản phẩm
        $prefix = determinePOPrefix($products);
        
        // Lấy mã khách hàng thực tế từ database
        $customerCode = '00000'; // Mặc định
        if ($customerId) {
            $customer = \App\Models\Customer::find($customerId);
            if ($customer && $customer->code) {
                $customerCode = $customer->code;
            } else {
                // Fallback: sử dụng ID nếu chưa có mã
                $customerCode = str_pad($customerId, 5, '0', STR_PAD_LEFT);
            }
        }
        
        // Ngày tạo đơn (format: DDMMYY)
        $orderDate = now()->format('dmy');
        
        // ✅ Nếu không có prefix, chỉ trả về PO#... (không có prefix và dấu "-")
        if (empty($prefix)) {
            return 'PO#' . $customerCode . '-' . $orderDate . '-' . $sequence;
        }
        
        return $prefix . '-PO#' . $customerCode . '-' . $orderDate . '-' . $sequence;
    }
}

if(!function_exists('currentAdminUser')){
    /**
     * Lấy user hiện tại đang đăng nhập vào admin area
     * Hỗ trợ cả User (guard web) và Customer (guard customer)
     * 
     * Nếu cả 2 guard đều active (customer vào admin):
     * - Ưu tiên Customer để hiển thị đúng người đang thao tác
     * 
     * @return \App\Models\User|\App\Models\Customer|null
     */
    function currentAdminUser()
    {
        // Ưu tiên Customer nếu đang login (customer truy cập admin)
        if(Auth::guard('customer')->check()) {
            $customer = Auth::guard('customer')->user();
            // Load permissions nếu chưa load
            if ($customer && !$customer->relationLoaded('user_catalogues')) {
                $customer->load('user_catalogues.permissions');
            }
            return $customer;
        }
        
        // Nếu không có customer, kiểm tra web (admin user)
        if(Auth::guard('web')->check()) {
            return Auth::guard('web')->user();
        }
        
        return null;
    }
}

if(!function_exists('phusa_render_menu')){
    /**
     * Render menu cho Phusa header với class phù hợp
     * @param array $menuData Menu data từ recursive()
     * @param int $level Level của menu (1, 2, 3...)
     * @return string HTML
     */
    function phusa_render_menu(array $menuData = [], int $level = 1): string {
        $html = '';
        if(empty($menuData) || !is_array($menuData)) {
            return $html;
        }
        
        // Lấy language_id hiện tại để đảm bảo lấy đúng ngôn ngữ
        $currentLocale = app()->getLocale();
        try {
            $currentLanguage = \App\Models\Language::where('canonical', $currentLocale)->first();
            $currentLanguageId = $currentLanguage ? $currentLanguage->id : 1;
        } catch(\Exception $e) {
            $currentLanguageId = 1; // Default language ID nếu có lỗi
        }
        
        foreach($menuData as $item) {
            if(!isset($item['item']) || !$item['item']) {
                continue;
            }
            
            $menuItem = $item['item'];
            $children = $item['children'] ?? [];
            $hasChildren = !empty($children) && count($children) > 0;
            
            // Lấy name và canonical từ pivot theo ngôn ngữ hiện tại
            $name = '';
            $canonical = '';
            if($menuItem->languages && $menuItem->languages->count() > 0) {
                // Ưu tiên lấy theo language_id hiện tại
                $menuLanguage = $menuItem->languages->where('id', $currentLanguageId)->first();
                // Nếu không tìm thấy, fallback về first
                if(!$menuLanguage) {
                    $menuLanguage = $menuItem->languages->first();
                }
                if($menuLanguage && isset($menuLanguage->pivot)) {
                    $name = $menuLanguage->pivot->name ?? '';
                    $canonical = $menuLanguage->pivot->canonical ?? '';
                }
            }
            
            if(empty($name)) {
                continue;
            }
            
            $url = !empty($canonical) ? write_url($canonical, true, true) : '#';
            if($name === 'Trang chủ') {
                $url = route('home.index');
            }
            
            // Render menu item
            if($level == 1) {
                // Desktop menu - level 1
                if($hasChildren) {
                    $html .= '<li class="phusa-dropdown">';
                    $html .= '<a href="' . $url . '" class="phusa-dropdown-toggle">' . strtoupper($name) . ' <i class="fas fa-chevron-down"></i></a>';
                    $html .= '<ul class="phusa-dropdown-menu">';
                    // Đệ quy render children (cấp 2+)
                    $html .= phusa_render_menu($children, $level + 1);
                    $html .= '</ul>';
                    $html .= '</li>';
                } else {
                    $html .= '<li><a href="' . $url . '">' . strtoupper($name) . '</a></li>';
                }
            } else {
                // Desktop menu - level 2+
                if($hasChildren) {
                    $html .= '<li class="phusa-dropdown-sub phusa-menu-level-' . $level . '">';
                    $html .= '<a href="' . $url . '" class="phusa-dropdown-toggle-sub">' . $name . ' <i class="fas fa-chevron-right"></i></a>';
                    $html .= '<ul class="phusa-dropdown-menu-sub phusa-menu-level-' . ($level + 1) . '">';
                    // Đệ quy render children (cấp 3+)
                    $html .= phusa_render_menu($children, $level + 1);
                    $html .= '</ul>';
                    $html .= '</li>';
                } else {
                    $html .= '<li class="phusa-menu-level-' . $level . '"><a href="' . $url . '">' . $name . '</a></li>';
                }
            }
        }
        
        return $html;
    }
}

if (! function_exists('getCurrentLanguageId')) {
    /**
     * ID ngôn ngữ hiện tại (theo app locale → bảng languages). Dùng trong Blade (header/footer…).
     */
    function getCurrentLanguageId(): int
    {
        try {
            $id = \App\Models\Language::where('canonical', app()->getLocale())->value('id');

            return $id ? (int) $id : 1;
        } catch (\Throwable $e) {
            return 1;
        }
    }
}

if(!function_exists('phusa_render_mobile_menu')){
    /**
     * Render menu cho Phusa mobile sidebar với đệ quy đầy đủ các cấp
     * @param array $menuData Menu data từ recursive()
     * @param int $level Level của menu (1, 2, 3...)
     * @param int $currentLanguageId ID ngôn ngữ hiện tại
     * @return string HTML
     */
    function phusa_render_mobile_menu(array $menuData = [], int $level = 1, int $currentLanguageId = 1): string {
        $html = '';
        if(empty($menuData) || !is_array($menuData)) {
            return $html;
        }
        
        foreach($menuData as $item) {
            if(!isset($item['item']) || !$item['item']) {
                continue;
            }
            
            $menuItem = $item['item'];
            $children = $item['children'] ?? [];
            $hasChildren = !empty($children) && count($children) > 0;
            
            // Lấy name và canonical từ pivot theo ngôn ngữ hiện tại
            $name = '';
            $canonical = '';
            if($menuItem->languages && $menuItem->languages->count() > 0) {
                // Ưu tiên lấy theo language_id hiện tại
                $menuLanguage = $menuItem->languages->where('id', $currentLanguageId)->first();
                // Nếu không tìm thấy, fallback về first
                if(!$menuLanguage) {
                    $menuLanguage = $menuItem->languages->first();
                }
                if($menuLanguage && isset($menuLanguage->pivot)) {
                    $name = $menuLanguage->pivot->name ?? '';
                    $canonical = $menuLanguage->pivot->canonical ?? '';
                }
            }
            
            if(empty($name)) {
                continue;
            }
            
            $url = !empty($canonical) ? write_url($canonical, true, true) : '#';
            
            // Render menu item
            if($hasChildren) {
                $html .= '<li class="phusa-mobile-dropdown phusa-mobile-menu-level-' . $level . '">';
                $html .= '<a href="' . $url . '" class="phusa-mobile-dropdown-toggle">' . strtoupper($name) . ' <i class="fas fa-chevron-right"></i></a>';
                $html .= '<ul class="phusa-mobile-dropdown-menu phusa-mobile-menu-level-' . ($level + 1) . '">';
                // Đệ quy render children (cấp 2+)
                $html .= phusa_render_mobile_menu($children, $level + 1, $currentLanguageId);
                $html .= '</ul>';
                $html .= '</li>';
            } else {
                $html .= '<li class="phusa-mobile-menu-level-' . $level . '"><a href="' . $url . '">' . strtoupper($name) . '</a></li>';
            }
        }
        
        return $html;
    }
}

if(!function_exists('getSystemConfig')){
    /**
     * Lấy giá trị cấu hình hệ thống theo keyword
     * @param string $keyword - Keyword của cấu hình (ví dụ: 'tax_vat_rate')
     * @param mixed $default - Giá trị mặc định nếu không tìm thấy
     * @param int|null $languageId - ID ngôn ngữ, nếu null sẽ lấy ngôn ngữ mặc định
     * @return mixed
     */
    function getSystemConfig($keyword, $default = null, $languageId = null){
        static $resolvedLanguageId = null;
        static $configCache = [];

        try {
            if ($languageId === null) {
                if ($resolvedLanguageId === null) {
                    try {
                        $language = \App\Models\Language::where('canonical', 'vn')->first();
                        if (!$language) {
                            $language = \App\Models\Language::first();
                        }
                        $resolvedLanguageId = $language ? $language->id : 1;
                    } catch(\Exception $e) {
                        \Log::error('Database error in getSystemConfig: ' . $e->getMessage());
                        $resolvedLanguageId = 1;
                    }
                }
                $languageId = $resolvedLanguageId;
            }

            $cacheKey = $languageId . ':' . $keyword;
            if (array_key_exists($cacheKey, $configCache)) {
                return $configCache[$cacheKey] ?? $default;
            }

            $system = \App\Models\System::where('keyword', $keyword)
                ->where('language_id', $languageId)
                ->first();

            $value = ($system && !empty($system->content) && trim($system->content) !== '')
                ? $system->content
                : null;

            $configCache[$cacheKey] = $value;
            return $value !== null ? $value : $default;
        } catch(\Exception $e) {
            return $default;
        }
    }
}

if(!function_exists('asset_url')){
    /**
     * Generate a URL for an asset using the asset helper
     * This is an alias/wrapper for Laravel's asset() function
     * @param string $path Path to the asset
     * @return string Full URL to the asset
     */
    function asset_url($path = '')
    {
        return asset($path);
    }
}
