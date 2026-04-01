<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Get products by category
     * 
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function getProductsByCategory(Request $request)
    {
        // Validate input
        $request->validate([
            'catalogue_id' => 'required|integer'
        ]);

        $catalogueId = $request->input('catalogue_id');
        
        // Get products from the same category
        $products = Product::where('product_catalogue_id', $catalogueId)
            ->where('publish', 2) // Only published products
            ->with(['languages' => function ($query) {
                $query->select(
                    'languages.id as language_id', 
                    'product_language.product_id', 
                    'product_language.name', 
                    'product_language.canonical'
                );
            }])
            ->limit(10) // Limit results
            ->get();
            
        $formattedProducts = [];
        
        foreach ($products as $product) {
            if ($product->languages->count() > 0) {
                $formattedProducts[] = [
                    'id' => $product->id,
                    'name' => $product->languages->first()->pivot->name,
                    'canonical' => write_url($product->languages->first()->pivot->canonical),
                    'image' => $product->image,
                    'price' => getPrice($product),
                    'product_catalogue_id' => $product->product_catalogue_id
                ];
            }
        }
        
        return response()->json([
            'success' => true,
            'products' => $formattedProducts
        ]);
    }
}