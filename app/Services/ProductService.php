<?php

namespace App\Services;

use App\Services\Interfaces\ProductServiceInterface;
use App\Services\BaseService;
use App\Repositories\Interfaces\ProductRepositoryInterface as ProductRepository;
use App\Repositories\Interfaces\RouterRepositoryInterface as RouterRepository;
use App\Repositories\Interfaces\PromotionRepositoryInterface as PromotionRepository;
use App\Models\ProductDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Pagination\Paginator;
use SimpleSoftwareIO\QrCode\Facades\QrCode;


/**
 * Class ProductService
 * @package App\Services
 */
class ProductService extends BaseService implements ProductServiceInterface
{
    protected $productRepository;
    protected $routerRepository;
    protected $promotionRepository;
    
    public function __construct(
        ProductRepository $productRepository,
        RouterRepository $routerRepository,
        PromotionRepository $promotionRepository,
    ){
        $this->productRepository = $productRepository;
        $this->routerRepository = $routerRepository;
        $this->promotionRepository = $promotionRepository;
        $this->controllerName = 'ProductController';
    }

    private function whereRaw($request, $languageId, $productCatalogue = null){
        $rawCondition = [];
        if($request->integer('product_catalogue_id') > 0 || !is_null($productCatalogue)){
            $catId = ($request->integer('product_catalogue_id') > 0) ? $request->integer('product_catalogue_id') : $productCatalogue->id;
            // Cho phép cả ngôn ngữ hiện tại và ngôn ngữ mặc định (1) để có thể fallback
            $rawCondition['whereRaw'] =  [
                [
                    'tb3.product_catalogue_id IN (
                        SELECT DISTINCT product_catalogues.id
                        FROM product_catalogues
                        JOIN product_catalogue_language ON product_catalogues.id = product_catalogue_language.product_catalogue_id
                        WHERE lft >= (SELECT lft FROM product_catalogues as pc WHERE pc.id = ?)
                        AND rgt <= (SELECT rgt FROM product_catalogues as pc WHERE pc.id = ?)
                        AND product_catalogue_language.language_id IN ('.$languageId.', 1)
                    )',
                    [$catId, $catId]
                ]
            ];
            
        }
        return $rawCondition;
    }

    public function paginate($request, $languageId, $productCatalogue = null, $page = 1, $extend = []){
        if($request->is('admin/*') && is_null($productCatalogue)){
            return $this->productRepository->paginateWithLanguageFallback($request, $languageId, 1);
        }

        // Set current page resolver if page is provided or if it's a product catalogue
        if(!is_null($productCatalogue) || $page > 1){
            Paginator::currentPageResolver(function () use ($request, $page) {
                // Get page from request query string if available, otherwise use provided $page
                return $request->query('page', $page);
            });
        }
     
        $perPage = (!is_null($productCatalogue))  ? 9 : 9;

        // Thử load với ngôn ngữ hiện tại trước
        // Đối với frontend, mặc định chỉ hiển thị sản phẩm đã xuất bản (publish = 2)
        // Đối với admin, lấy từ request hoặc null để hiển thị tất cả
        $publishValue = null;
        if ($request->has('publish')) {
            $publishValue = $request->integer('publish');
        } elseif (!$request->is('admin/*')) {
            // Frontend: mặc định chỉ hiển thị sản phẩm đã xuất bản
            $publishValue = 2;
        }
        
        $condition = [
            'keyword' => addslashes($request->input('keyword')),
            'publish' => $publishValue,
            'where' => [
                ['tb2.language_id', '=', $languageId],
            ],
        ];
        // Determine the correct path based on the request
        $defaultPath = $request->is('admin/*') ? 'admin/product/index' : 'product/index';
        $paginationConfig = [
            'path' => ($extend['path']) ?? $defaultPath, 
            'groupBy' => $this->paginateSelect()
        ];

        // Sắp xếp theo order hoặc theo tham số từ request
        $sortBy = $request->input('sortBy', 'order');
        $sortOrder = $request->input('sortOrder', 'asc');
        
        // Validate sortOrder
        $sortOrder = strtolower($sortOrder) === 'desc' ? 'DESC' : 'ASC';
        
        // Xử lý sắp xếp
        if ($sortBy === 'order') {
            $orderBy = [
                ['products.order', $sortOrder],
                ['products.id', 'DESC']
            ];
        } else {
            // Mặc định sắp xếp theo order ASC, sau đó id DESC
            $orderBy = [
                ['products.order', 'ASC'],
                ['products.id', 'DESC']
            ];
        }

        $relations = ['product_catalogues'];

        $rawQuery = $this->whereRaw($request, $languageId, $productCatalogue);

        $joins = [
            ['product_language as tb2', 'tb2.product_id', '=', 'products.id'],
            ['product_catalogue_product as tb3', 'products.id', '=', 'tb3.product_id'],
        ];

        $products = $this->productRepository->pagination(
            $this->paginateSelect(), 
            $condition, 
            $perPage,
            $paginationConfig,  
            $orderBy,
            $joins,  
            $relations,
            $rawQuery
        ); 

        // Nếu không có products với ngôn ngữ hiện tại, thử fallback về ngôn ngữ mặc định (1)
        if($products->total() == 0 && $languageId != 1){
            $condition['where'] = [
                ['tb2.language_id', '=', 1], // Fallback về tiếng Việt
            ];
            // Tạo lại rawQuery với languageId = 1
            $rawQuery = $this->whereRaw($request, 1, $productCatalogue);
            $products = $this->productRepository->pagination(
                $this->paginateSelect(), 
                $condition, 
                $perPage,
                $paginationConfig,  
                $orderBy,
                $joins,  
                $relations,
                $rawQuery
            );
        }

        return $products;
    }

    public function create($request, $languageId){
        DB::beginTransaction();
        try{
            $product = $this->createProduct($request);
            if($product->id > 0){
                $this->updateLanguageForProduct($product, $request, $languageId);
                $this->updateCatalogueForProduct($product, $request);
                $this->syncVariants($product, $request);
                $this->syncDocuments($product, $request);
                $this->createRouter($product, $request, $this->controllerName, $languageId);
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
            $product = $this->uploadProduct($id, $request);
            if($product){
                $this->updateLanguageForProduct($product, $request, $languageId);
                $this->updateCatalogueForProduct($product, $request);
                $this->syncVariants($product, $request);
                $this->syncDocuments($product, $request);
                $this->updateRouter(
                    $product, $request, $this->controllerName, $languageId
                );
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

    public function destroy($id){
        DB::beginTransaction();
        try{
            $product = $this->productRepository->delete($id);
            $this->routerRepository->forceDeleteByCondition([
                ['module_id', '=', $id],
                ['controllers', '=', 'App\Http\Controllers\Frontend\ProductController'],
            ]);
            DB::commit();
            return true;
        }catch(\Exception $e ){
            DB::rollBack();
            // Log::error($e->getMessage());
            // echo $e->getMessage();die();
            return false;
        }
    }

    private function qrCode($request){
        $canonical = write_url($request->input('canonical'));
        $name = str_replace('-', '_', $request->input('canonical'));
        $path = public_path('qrcodes/'.$name.'.jpg');
        
        try {
            $qrCode = QrCode::size(400)->generate($canonical);
        } catch (\Exception $e) {
            // Nếu lỗi imagick, sử dụng Bacon QR Code
            Log::warning('SimpleSoftwareIO QR Code failed in ProductService, using Bacon QR Code: ' . $e->getMessage());
            $qrCode = $this->generateBaconQrCode($canonical);
        }

        return $qrCode;
    }

    /**
     * Tạo QR code sử dụng Bacon QR Code (không cần imagick)
     */
    private function generateBaconQrCode($content)
    {
        try {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(400),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            
            $writer = new \BaconQrCode\Writer($renderer);
            $svgContent = $writer->writeString($content);
            
            return $svgContent;
        } catch (\Exception $e) {
            Log::error('Bacon QR Code generation failed in ProductService: ' . $e->getMessage());
            // Fallback: tạo SVG đơn giản với text
            return $this->generateSimpleSvgQrCode($content);
        }
    }

    /**
     * Tạo SVG QR code đơn giản với text (fallback cuối cùng)
     */
    private function generateSimpleSvgQrCode($content)
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">';
        $svg .= '<rect width="400" height="400" fill="white" stroke="black" stroke-width="2"/>';
        $svg .= '<text x="200" y="200" text-anchor="middle" dy=".3em" font-family="Arial, sans-serif" font-size="14" fill="black">';
        $svg .= htmlspecialchars($content);
        $svg .= '</text>';
        $svg .= '</svg>';
        
        return $svg;
    }

    private function createProduct($request){
        $payload = $request->only($this->payload());
        $payload['user_id'] = Auth::id();
        $payload['album'] = $this->formatAlbum($request);
        $payload['price'] = convert_price(($payload['price']) ?? 0);
        
        // ✅ Xử lý vat_rate: Luôn lấy trực tiếp từ request input
        $vatRate = $request->input('vat_rate');
        if ($vatRate !== null && $vatRate !== '') {
            $vatRateFloat = (float)$vatRate;
            $payload['vat_rate'] = ($vatRateFloat >= 0 && $vatRateFloat <= 100) ? $vatRateFloat : 10.00;
        } else {
            // Chỉ set mặc định nếu thực sự không có giá trị
            $payload['vat_rate'] = 10.00;
        }
        
        $payload['has_variants'] = $request->boolean('has_variants') ? 1 : 0;
        $payload['require_express_delivery'] = $request->boolean('require_express_delivery') ? 1 : 0;
        
        // Xử lý processing_deadline_days: convert sang int, cho phép null
        if ($request->has('processing_deadline_days') && $request->input('processing_deadline_days') !== null && $request->input('processing_deadline_days') !== '') {
            $payload['processing_deadline_days'] = (int) $request->input('processing_deadline_days');
        } else {
            $payload['processing_deadline_days'] = null;
        }

        // Xử lý min_order_quantity: convert sang int, cho phép null
        if ($request->has('min_order_quantity') && $request->input('min_order_quantity') !== null && $request->input('min_order_quantity') !== '') {
            $payload['min_order_quantity'] = (int) $request->input('min_order_quantity');
        } else {
            $payload['min_order_quantity'] = null;
        }

        $payload['qrcode'] = $this->qrCode($request);

        $product = $this->productRepository->create($payload);
        return $product;
    }

    private function uploadProduct($id, $request){
        // ✅ Lấy vat_rate TRƯỚC KHI gọi only() để đảm bảo lấy được giá trị thực từ form
        $vatRate = $request->input('vat_rate');
        
        $payload = $request->only($this->payload());
        $payload['album'] = $this->formatAlbum($request);
        $payload['price'] = convert_price($payload['price']);
        
        // ✅ Xử lý vat_rate: Luôn override giá trị từ only() bằng giá trị từ input()
        // Vì only() có thể trả về empty string hoặc giá trị cũ
        if ($vatRate !== null && $vatRate !== '') {
            // Convert sang float và validate
            $vatRateFloat = (float)$vatRate;
            // Đảm bảo giá trị trong khoảng 0-100
            if ($vatRateFloat >= 0 && $vatRateFloat <= 100) {
                $payload['vat_rate'] = $vatRateFloat;
            } else {
                $payload['vat_rate'] = 10.00;
            }
        } else {
            // Nếu không có hoặc empty, set về mặc định 10
            $payload['vat_rate'] = 10.00;
        }
        
        $payload['has_variants'] = $request->boolean('has_variants') ? 1 : 0;
        $payload['require_express_delivery'] = $request->boolean('require_express_delivery') ? 1 : 0;
        
        // Xử lý processing_deadline_days: convert sang int, cho phép null
        if ($request->has('processing_deadline_days') && $request->input('processing_deadline_days') !== null && $request->input('processing_deadline_days') !== '') {
            $payload['processing_deadline_days'] = (int) $request->input('processing_deadline_days');
        } else {
            $payload['processing_deadline_days'] = null;
        }

        // Xử lý min_order_quantity: convert sang int, cho phép null
        if ($request->has('min_order_quantity') && $request->input('min_order_quantity') !== null && $request->input('min_order_quantity') !== '') {
            $payload['min_order_quantity'] = (int) $request->input('min_order_quantity');
        } else {
            $payload['min_order_quantity'] = null;
        }
        
        $payload['qrcode'] = $this->qrCode($request);
        
        // Debug: Log để kiểm tra
        \Log::info('Product Update VAT Rate', [
            'product_id' => $id,
            'vat_rate_input' => $vatRate,
            'vat_rate_input_type' => gettype($vatRate),
            'vat_rate_in_payload_from_only' => $payload['vat_rate'] ?? 'not set',
            'vat_rate_final' => $payload['vat_rate'],
            'request_has_vat_rate' => $request->has('vat_rate'),
            'all_request_keys' => array_keys($request->all())
        ]);
        
        $result = $this->productRepository->update($id, $payload);
        // Refresh model để đảm bảo lấy giá trị mới nhất từ DB
        $result->refresh();
        
        // Debug: Log sau khi update
        \Log::info('Product Updated VAT Rate', [
            'product_id' => $id,
            'vat_rate_in_db' => $result->vat_rate
        ]);
        
        return $result;
    }

   
    private function updateLanguageForProduct($product, $request, $languageId){
        $payload = $request->only($this->payloadLanguage());
        $payload = $this->formatLanguagePayload($payload, $product->id, $languageId);
        $product->languages()->detach([$languageId, $product->id]);
        return $this->productRepository->createPivot($product, $payload, 'languages');
    }

    private function updateCatalogueForProduct($product, $request){
        $product->product_catalogues()->sync($this->catalogue($request));
    }

    /**
     * Đồng bộ các biến thể (thuộc tính) sản phẩm từ form backend.
     *
     * Mỗi dòng trong bảng "Thuộc tính / Biến thể sản phẩm" sẽ map vào 1 record product_variants:
     * - code          => Mã sản phẩm (VD: RP gen Primer-Probe Mix)
     * - specification => Quy cách (VD: 500 preps)
     * - delivery_time => Thời gian giao hàng (VD: 5-7 ngày)
     * - price         => Giá riêng cho biến thể
     */
    private function syncVariants($product, $request){
        // Chỉ dùng thuộc tính khi checkbox "has_variants" được bật
        if (!$request->boolean('has_variants')) {
            // Nếu trước đó có variants mà giờ tắt, xóa hết để tránh dùng nhầm
            $product->product_variants()->delete();
            return;
        }

        $variants = $request->input('variants', []);

        // Nếu không gửi gì lên thì không đụng tới variants
        if(empty($variants) || !is_array($variants)){
            return;
        }

        $existingIds = $product->product_variants()->pluck('id')->toArray();
        $keptIds = [];
        $orderIndex = 0; // Bắt đầu từ 0 để lưu thứ tự từ form

        foreach($variants as $row){
            $code          = trim($row['code'] ?? '');
            $specification = trim($row['specification'] ?? '');
            $deliveryTime  = trim($row['delivery_time'] ?? '');
            $priceRaw      = $row['price'] ?? '';

            // Bỏ qua dòng trống hoàn toàn
            if($code === '' && $specification === '' && $deliveryTime === '' && $priceRaw === ''){
                continue;
            }

            $payload = [
                'code'          => $code !== '' ? $code : null,
                'specification' => $specification !== '' ? $specification : null,
                'delivery_time' => $deliveryTime !== '' ? $deliveryTime : null,
                'price'         => convert_price($priceRaw ?: 0),
                'publish'       => 1,
                'order'         => $orderIndex, // Lưu thứ tự từ form
            ];
            $orderIndex++; // Tăng order cho variant tiếp theo

            if(!empty($row['id'])){
                // Update variant đã tồn tại: không thay đổi user_id (giữ nguyên user_id ban đầu)
                // Điều này tránh lỗi foreign key khi user đã bị xóa
                $variant = $product->product_variants()->where('id', $row['id'])->first();
                if($variant){
                    $variant->update($payload);
                    $keptIds[] = $variant->id;
                }
            }else{
                // Tạo mới variant: set user_id = Auth::id()
                // Kiểm tra user có tồn tại không để tránh lỗi foreign key
                $userId = Auth::id();
                if($userId && User::find($userId)){
                    $payload['user_id'] = $userId;
                } else {
                    // Fallback: sử dụng user_id của product nếu Auth::id() không hợp lệ
                    // Nếu product->user_id cũng không tồn tại, tìm user đầu tiên trong hệ thống
                    $fallbackUserId = $product->user_id ?? null;
                    if($fallbackUserId && User::find($fallbackUserId)){
                        $payload['user_id'] = $fallbackUserId;
                    } else {
                        // Tìm user đầu tiên trong hệ thống làm fallback cuối cùng
                        $firstUser = User::first();
                        $payload['user_id'] = $firstUser ? $firstUser->id : 1;
                    }
                }
                // Generate UUID for new variant
                $payload['uuid'] = Str::uuid()->toString();
                $variant = $product->product_variants()->create($payload);
                $keptIds[] = $variant->id;
            }
        }

        // Xóa những variant cũ không còn trong form
        $toDelete = array_diff($existingIds, $keptIds);
        if(count($toDelete)){
            $product->product_variants()->whereIn('id', $toDelete)->delete();
        }
    }

    /**
     * Đồng bộ tài liệu sản phẩm từ form backend.
     */
    private function syncDocuments($product, $request){
        // Xóa tài liệu được đánh dấu xóa
        $documentsToDelete = $request->input('documents_to_delete', []);
        if(!empty($documentsToDelete) && is_array($documentsToDelete)){
            foreach($documentsToDelete as $docId){
                $doc = ProductDocument::find($docId);
                if($doc && $doc->product_id == $product->id){
                    // Xóa file nếu có
                    if($doc->file_path && Storage::disk('public')->exists($doc->file_path)){
                        Storage::disk('public')->delete($doc->file_path);
                    }
                    $doc->delete();
                }
            }
        }

        // Cập nhật tài liệu hiện có
        $documents = $request->input('documents', []);
        if(!empty($documents) && is_array($documents)){
            foreach($documents as $index => $docData){
                if(!empty($docData['id'])){
                    $doc = ProductDocument::find($docData['id']);
                    if($doc && $doc->product_id == $product->id){
                        $doc->update([
                            'name' => $docData['name'] ?? $doc->name,
                            'order' => $index,
                        ]);
                    }
                }
            }
        }

        // Upload tài liệu mới
        $newDocuments = $request->file('new_documents', []);
        if(!empty($newDocuments) && is_array($newDocuments)){
            foreach($newDocuments as $index => $file){
                if($file && $file->isValid()){
                    $fileName = $file->getClientOriginalName();
                    $fileExtension = $file->getClientOriginalExtension();
                    $fileSize = $file->getSize();
                    
                    // Lưu file
                    $path = $file->store('product_documents', 'public');
                    
                    // Sử dụng user_id từ product (đã có và hợp lệ) thay vì Auth::id()
                    $userId = $product->user_id ?? Auth::id();
                    
                    // Đảm bảo thư mục tồn tại trong public/storage (cho Windows)
                    $publicDir = public_path('storage/product_documents');
                    if (!file_exists($publicDir)) {
                        mkdir($publicDir, 0755, true);
                    }
                    
                    // Copy file vào public/storage để có thể truy cập qua web
                    $sourceFile = Storage::disk('public')->path($path);
                    $destFile = $publicDir . '/' . basename($path);
                    if (file_exists($sourceFile) && !file_exists($destFile)) {
                        copy($sourceFile, $destFile);
                    }
                    
                    // Tạo URL đúng cách, tránh double slash
                    $fileUrl = asset('storage/product_documents/' . basename($path));
                    
                    // Tạo record
                    ProductDocument::create([
                        'product_id' => $product->id,
                        'name' => $fileName, // Dùng tên file đầy đủ (có extension) để hiển thị
                        'file_name' => $fileName,
                        'file_path' => $path,
                        'file_url' => $fileUrl,
                        'file_type' => $fileExtension,
                        'file_size' => $fileSize,
                        'order' => $product->documents()->count() + $index,
                        'user_id' => $userId,
                    ]);
                }
            }
        }
    }

    private function formatLanguagePayload($payload, $productId, $languageId){
        $payload['canonical'] = Str::slug($payload['canonical']);
        $payload['language_id'] =  $languageId;
        $payload['product_id'] = $productId;
        return $payload;
    }


    private function catalogue($request){
        if($request->input('catalogue') != null){
            return array_unique(array_merge($request->input('catalogue'), [$request->product_catalogue_id]));
        }
        return [$request->product_catalogue_id];
    }
    
    
    private function paginateSelect(){
        return [
            'products.id', 
            'products.publish',
            'products.image',
            'products.order',
            'products.price',
            'products.vat_rate',
            'products.require_express_delivery',
            'products.processing_deadline_days',
            'tb2.name', 
            'tb2.canonical',
        ];
    }

    private function payload(){
        return [
            'follow',
            'publish',
            'image',
            'album',
            'price',
            // ✅ KHÔNG thêm vat_rate vào đây vì sẽ xử lý riêng trong uploadProduct()
            'has_variants',
            'require_express_delivery',
            'processing_deadline_days',
            'min_order_quantity',
            'made_in',
            'code',
            'product_catalogue_id',
            'iframe',
            'guarantee',
            'order'
        ];
    }

    private function payloadLanguage(){
        return [
            'name',
            'description',
            'content',
            'ordering_guide',
            'meta_title',
            'meta_keyword',
            'meta_description',
            'canonical'
        ];
    }

    public function combineProductAndPromotion($productId, $products, $flag = false){

        $promotions = $this->promotionRepository->findByProduct($productId);

        if($promotions){

            if($flag == true){
                $products->promotions = ($promotions[0]) ?? [];
                return $products;
            }

            foreach($products as $index => $product){
                foreach($promotions as $key => $promotion){
                    if($promotion->product_id == $product->id){
                        $products[$index]->promotions = $promotion;
                    }
                }
            }
        }
        return $products;
    }

    public function filter($request){

        $perpage = $request->input('perpage');
        $param['priceQuery'] = $this->priceQuery($request);
        $param['rateQuery'] = $this->rateQuery($request);
        $param['productCatalogueQuery'] = $this->productCatalogueQuery($request);
       

        $query = $this->combineFilterQuery($param);
        $orderBy = $this->orderByQuery($query['join'], $request);

        $products = $this->productRepository->filter($query, $perpage, $orderBy);
        $productId = $products->pluck('id')->toArray();
        if(count($productId) && !is_null($productId)){
            $products = $this->combineProductAndPromotion($productId, $products);
        }

        return $products;
       
    }

    private function orderByQuery($joins, $request){
        return 'products.id';
    }

    private function combineFilterQuery($param){
        $query = [];

        foreach ($param as $array) {
            foreach ($array as $key => $value) {
                if (!isset($query[$key])) {
                    $query[$key] = [];
                }
        
                if (is_array($value)) {
                    $query[$key] = array_merge($query[$key], $value);
                } else {
                    $query[$key][] = $value;
                }
            }
        }   
        return $query;
    }

    private function productCatalogueQuery($request){

        $productCatalogueId = $request->input('productCatalogueId');
        $query['join'] = null;
        $query['whereRaw'] = null;
        if($productCatalogueId > 0){
            $query['join'] = [
                ['product_catalogue_product as pcp', 'pcp.product_id', '=', 'products.id']
            ];
            $query['whereRaw'] = [
                [
                    'pcp.product_catalogue_id IN (
                        SELECT id
                        FROM product_catalogues
                        WHERE lft >= (SELECT lft FROM product_catalogues as pc WHERE pc.id = ?)
                        AND rgt <= (SELECT rgt FROM product_catalogues as pc WHERE pc.id = ?)
                    )',
                    [$productCatalogueId, $productCatalogueId]
                ]
            ];
        }
        return $query;
    }

    
    private function rateQuery($request){
        $rates = $request->input('rate');
        $query['join'] = null;
        $query['having'] = null;

        if(!is_null($rates) && count($rates)){
            $query['join'] = [
                ['reviews', 'reviews.reviewable_id', '=', 'products.id']
            ];
            $rateCondition = [];
            $bindings = [];

            foreach($rates as $rate){
                if($rate != 5){
                    $minRate = $rate;
                    $maxRate = $rate.'.9';
                    $rateCondition[] = '(AVG(reviews.score) >= ? AND AVG(reviews.score) <= ?)';
                    $bindings[] = $minRate;
                    $bindings[] = $maxRate;
                }else{
                    $rateCondition[] = 'AVG(reviews.score) = ?';
                    $bindings[] = 5;
                }
            }

            $query['where'] = function($query){
                $query->where('reviews.reviewable_type', '=', 'App\\Models\\Product');
            };
            $query['having'] = function($query) use ($rateCondition, $bindings){
                $query->havingRaw(implode(' OR ', $rateCondition), $bindings);
            };
        }
        return $query;
    }


    private function priceQuery($request){
        $price = $request->input('price');
        $priceMin = str_replace('đ', '', convert_price($price['price_min']));
        $priceMax = str_replace('đ', '', convert_price($price['price_max']));
        $query['select'] = null;
        $query['join'] = null;
        $query['having'] = null;

        if($priceMax > $priceMin){
            $query['join'] = [
                ['promotion_product_variant as ppv', 'ppv.product_id', '=', 'products.id'],
                ['promotions', 'ppv.promotion_id', '=', 'promotions.id']
            ];
            $query['select'] = "
                (products.price - MAX(
                    IF(promotions.maxDiscountValue != 0,
                        LEAST(
                            CASE 
                                WHEN discountType = 'cash' THEN discountValue
                                WHEN discountType = 'percent' THEN products.price * discountValue / 100
                            ELSE 0
                            END,
                            promotions.maxDiscountValue 
                        ),
                        CASE 
                                WHEN discountType = 'cash' THEN discountValue
                                WHEN discountType = 'percent' THEN products.price * discountValue / 100
                        ELSE 0
                        END
                    )
                )) as discounted_price
            ";

            $query['having'] = function($query) use ($priceMin, $priceMax){
                $query->havingRaw('discounted_price >= ? AND discounted_price <= ?', [$priceMin, $priceMax]);
            };

        }
        return $query;
    }

    /**
     * Override updateStatus để xử lý riêng cho field require_express_delivery
     * Field này là boolean (0/1) chứ không phải publish (1/2)
     */
    public function updateStatus($post = []){
        // Nếu là field require_express_delivery, xử lý riêng
        if (isset($post['field']) && $post['field'] === 'require_express_delivery') {
            DB::beginTransaction();
            try{
                $modelId = $post['modelId'] ?? $post['id'] ?? null;
                if (!$modelId) {
                    throw new \Exception('Model ID is required');
                }
                
                // Với require_express_delivery: checked = 1, unchecked = 0
                $value = $post['value'] ?? null;
                if ($value === null) {
                    // Nếu không có value, tính từ checked state
                    $isChecked = isset($post['checked']) ? $post['checked'] : false;
                    $value = $isChecked ? 1 : 0;
                } else {
                    // Đảm bảo value là 0 hoặc 1
                    $value = ($value == 1) ? 1 : 0;
                }
                
                $payload['require_express_delivery'] = $value;
                $this->productRepository->update($modelId, $payload);

                DB::commit();
                return true;
            }catch(\Exception $e ){
                DB::rollBack();
                Log::error('ProductService updateStatus (require_express_delivery) error: ' . $e->getMessage());
                return false;
            }
        }
        
        // Với các field khác, dùng logic mặc định từ BaseService
        return parent::updateStatus($post);
    }

    
}
