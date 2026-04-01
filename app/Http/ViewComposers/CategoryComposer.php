<?php  
namespace App\Http\ViewComposers;

use Illuminate\View\View;
use App\Repositories\Interfaces\ProductCatalogueRepositoryInterface  as ProductCatalogueRepository;

class CategoryComposer
{

    protected $language;
    protected $productCatalogueRepository;
    public function __construct(
        ProductCatalogueRepository $productCatalogueRepository,
        $language
    ){
        $this->productCatalogueRepository = $productCatalogueRepository;
        $this->language = $language;
    }

    public function compose(View $view)
    {
        // Cache category để tránh load TẤT CẢ products mỗi page load - cực kỳ tốn tài nguyên!
        $category = \Cache::remember("category_with_products_lang_{$this->language}", 3600, function(){
            $language = $this->language;
            $category = $this->productCatalogueRepository->all(
                [
                    'languages' => function($query) use ($language){
                        $query->where('language_id', $language);
                    }
                ]
            );
            return recursive($category);
        });
        $view->with('category', $category);
    }

   

}