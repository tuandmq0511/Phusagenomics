@php
// dd($product);
    $currentLanguageId = function_exists('getCurrentLanguageId') ? getCurrentLanguageId() : 1;
    // Ưu tiên dữ liệu đã join theo ngôn ngữ hiện tại (tb2.name/tb2.canonical) để tránh bị lệch locale.
    $name = $product->name ?? null;
    $canonicalRaw = $product->canonical ?? null;

    if (empty($name) || empty($canonicalRaw)) {
        $productLanguage = null;
        if ($product && $product->languages) {
            $productLanguage = $product->languages->where('id', $currentLanguageId)->first() ?: $product->languages->first();
        }
        $name = $name ?: (($productLanguage && isset($productLanguage->pivot)) ? ($productLanguage->pivot->name ?? 'No name') : 'No name');
        $canonicalRaw = $canonicalRaw ?: (($productLanguage && isset($productLanguage->pivot->canonical)) ? $productLanguage->pivot->canonical : null);
    }

    $canonical = !empty($canonicalRaw) ? write_url($canonicalRaw) : '#';
    $image = $product ? image($product->image) : '';
    $price = $product ? getPrice($product) : ['html' => '<div class="price mt10"><div class="price-sale">'.__('messages.product_detail.contact').'</div></div>'];
    // dd($price);
    // $catName = array_map(function($category, $product){
    //     return ($category['id'] === $product->product_catalogue_id) ? $category['languages'][0]['pivot']['name'] : '';
    // }, $product->product_catalogues->toArray(), [$product])[0];
    $firstCatalogue = $product && $product->product_catalogues ? $product->product_catalogues->first() : null;
    $catLanguage = null;
    if ($firstCatalogue && $firstCatalogue->languages) {
        $catLanguage = $firstCatalogue->languages->where('id', $currentLanguageId)->first() ?: $firstCatalogue->languages->first();
    }
    $catName = ($catLanguage && isset($catLanguage->pivot)) ? ($catLanguage->pivot->name ?? 'No category') : 'No category';
    $review = $product ? getReview($product) : null;
@endphp
<div class="product-item product">
    
    <a href="{{ $canonical }}" class="image img-scaledown img-zoomin"><img src="{{ $image }}" alt="{{ $name }}"></a>
    <div class="info">
        {{-- <div class="category-title"><a href="{{ $canonical }}" title="{{ $name }}">{{ $catName }}</a></div> --}}
        <h3 class="title"><a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a></h3>
        {{-- <div class="rating">
            <div class="uk-flex uk-flex-middle">
                <div class="star-rating">
                    <div class="stars" style="--star-width: {{ $review['star'] }}%"></div>
                </div>
                <span class="rate-number">({{ $review['count'] }} đánh giá)</span>
            </div>
        </div> --}}
        <div class="product-group">
            {!! $price['html'] !!}
        </div>
    </div>
</div>