<?php

namespace App\Http\Controllers\Backend\Product;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Interfaces\ProductServiceInterface  as ProductService;
use App\Repositories\Interfaces\ProductRepositoryInterface  as ProductRepository;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Classes\Nestedsetbie;
use App\Models\Language;

class ProductController extends Controller
{
    protected $productService;
    protected $productRepository;
    protected $languageRepository;
    protected $language;

    public function __construct(
        ProductService $productService,
        ProductRepository $productRepository,
        
    ){
        $this->middleware(function($request, $next){
            $locale = app()->getLocale(); // vn en cn
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language->id;
            $this->initialize();
            return $next($request);
        });

        $this->productService = $productService;
        $this->productRepository = $productRepository;
        $this->initialize();
        
    }

    private function initialize(){
        $this->nestedset = new Nestedsetbie([
            'table' => 'product_catalogues',
            'foreignkey' => 'product_catalogue_id',
            'language_id' =>  $this->language,
        ]);
    } 

    public function index(Request $request){
        $this->authorize('modules', 'product.index');
        $products = $this->productService->paginate($request, $this->language);
        $config = [
            'js' => [
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js'
            ],
            'css' => [
                'backend/css/plugins/switchery/switchery.css',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css'
            ],
            'model' => 'Product'
        ];
        $config['seo'] = __('messages.product');
        $template = 'backend.product.product.index';
        $dropdown  = $this->nestedset->Dropdown();
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'dropdown',
            'products'
        ));
    }

    public function create(){
        $this->authorize('modules', 'product.create');
        $config = $this->configData();
            $config['seo'] = [
            'create' => [
                'title' => __('messages.product.create_title'),
            ],
        ];
        $config['method'] = 'create';
        $dropdown  = $this->nestedset->Dropdown();
        $template = 'backend.product.product.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'dropdown',
            'config',
        ));
    }

    public function store(StoreProductRequest $request){
        if($this->productService->create($request, $this->language)){
            return redirect()->route('product.index')->with('success', __('messages.success.create'));
        }
        return redirect()->route('product.index')->with('error', __('messages.error.create'));
    }

    public function edit($id, Request $request){
        $this->authorize('modules', 'product.update');
        $product = $this->productRepository->getProductById($id, $this->language);
        $queryUrl = $request->getQueryString();
        $config = $this->configData();
        $config['seo'] = __('messages.product');
        $config['method'] = 'edit';
        $dropdown  = $this->nestedset->Dropdown();
        $album = json_decode($product->album);
        $template = 'backend.product.product.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'dropdown',
            'product',
            'album',
            'queryUrl'
        ));
    }

    public function update($id, UpdateProductRequest $request){
        $queryUrl = base64_decode($request->getQueryString());
        if($this->productService->update($id, $request, $this->language)){
            return redirect()->route('product.index', $queryUrl)->with('success', __('messages.success.update'));
        }
        return redirect()->route('product.index')->with('error', __('messages.error.update'));
    }

    public function delete($id){
        $this->authorize('modules', 'product.destroy');
        $config['seo'] = __('messages.product');
        $product = $this->productRepository->getProductById($id, $this->language);
        $template = 'backend.product.product.delete';
        return view('backend.dashboard.layout', compact(
            'template',
            'product',
            'config',
        ));
    }

    public function destroy($id){
        if($this->productService->destroy($id, $this->language)){
            return redirect()->route('product.index')->with('success', __('messages.success.delete'));
        }
        return redirect()->route('product.index')->with('error', __('messages.error.delete'));
    }

    public function bulkDestroy(Request $request){
        $this->authorize('modules', 'product.destroy');
        $ids = $request->input('ids', []);
        
        if(empty($ids)){
            return redirect()->route('product.index')->with('error', __('messages.error.no_selection'));
        }
        
        if($this->productService->bulkDestroy($ids, $this->language)){
            return redirect()->route('product.index')->with('success', __('messages.success.bulk_delete'));
        }
        return redirect()->route('product.index')->with('error', __('messages.error.bulk_delete'));
    }

    public function bulkUpdateOrder(Request $request){
        $this->authorize('modules', 'product.update');
        $orders = $request->input('orders', []);
        
        if(empty($orders)){
            return redirect()->route('product.index')->with('error', __('messages.error.no_selection'));
        }
        
        if($this->productService->bulkUpdateOrder($orders, $this->language)){
            return redirect()->route('product.index')->with('success', __('messages.success.bulk_update'));
        }
        return redirect()->route('product.index')->with('error', __('messages.error.bulk_update'));
    }

    public function bulkUpdateCategory(Request $request){
        $this->authorize('modules', 'product.update');
        $ids = $request->input('ids', []);
        $categoryId = $request->input('category_id');
        
        if(empty($ids) || empty($categoryId)){
            return redirect()->route('product.index')->with('error', __('messages.error.no_selection'));
        }
        
        if($this->productService->bulkUpdateCategory($ids, $categoryId, $this->language)){
            return redirect()->route('product.index')->with('success', __('messages.success.bulk_update'));
        }
        return redirect()->route('product.index')->with('error', __('messages.error.bulk_update'));
    }

    public function duplicate($id){
        $this->authorize('modules', 'product.create');
        $product = $this->productRepository->getProductById($id, $this->language);
        $config = $this->configData();
        $config['seo'] = __('messages.product');
        $config['method'] = 'duplicate';
        $dropdown  = $this->nestedset->Dropdown();
        $album = json_decode($product->album);
        $template = 'backend.product.product.store';
        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'dropdown',
            'product',
            'album',
        ));
    }

    public function export(Request $request){
        $this->authorize('modules', 'product.index');
        $format = $request->input('format', 'csv');
        $products = $this->productService->getAllForExport($request, $this->language);
        
        if($format === 'csv'){
            return $this->exportToCsv($products);
        } elseif($format === 'excel'){
            return $this->exportToExcel($products);
        }
        
        return redirect()->route('product.index')->with('error', __('messages.error.export_failed'));
    }

    private function exportToCsv($products){
        $filename = 'products_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];
        
        $callback = function() use ($products) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Name', 'Category', 'Price', 'Status', 'Order', 'Created At']);
            
            foreach($products as $product){
                fputcsv($file, [
                    $product->id,
                    $product->name,
                    $product->category_name ?? '',
                    $product->price ?? '',
                    $product->publish == 2 ? 'Published' : 'Unpublished',
                    $product->order,
                    $product->created_at
                ]);
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }

    private function exportToExcel($products){
        // This would require a package like PhpSpreadsheet
        // For now, redirect to CSV export
        return redirect()->route('product.index')->with('error', __('messages.error.excel_not_supported'));
    }

    private function configData(){
        return [
            'js' => [
                'backend/plugins/ckeditor/ckeditor.js',
                'backend/plugins/ckfinder_2/ckfinder.js',
                'backend/library/finder.js',
                'backend/library/seo.js',
                'backend/js/plugins/switchery/switchery.js',
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
                'backend/plugins/nice-select/js/jquery.nice-select.min.js'
            ],
            'css' => [
                'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
                'backend/plugins/nice-select/css/nice-select.css',
                'backend/css/plugins/switchery/switchery.css',
            ]
          
        ];
    }

   

}
