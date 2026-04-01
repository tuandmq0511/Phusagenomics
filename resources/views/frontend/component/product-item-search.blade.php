@php
// dd($product);
    $currentLanguageId = function_exists('getCurrentLanguageId') ? getCurrentLanguageId() : 1;
    // Ưu tiên dữ liệu đã join theo locale hiện tại.
    $name = $product->name ?? null;
    $canonicalRaw = $product->canonical ?? null;

    if (empty($name) || empty($canonicalRaw)) {
        $productLanguage = $product->languages->where('id', $currentLanguageId)->first() ?: $product->languages->first();
        $name = $name ?: (($productLanguage && isset($productLanguage->pivot)) ? ($productLanguage->pivot->name ?? 'No name') : 'No name');
        $canonicalRaw = $canonicalRaw ?: (($productLanguage && isset($productLanguage->pivot->canonical)) ? $productLanguage->pivot->canonical : null);
    }

    $canonical = !empty($canonicalRaw) ? write_url($canonicalRaw) : '#';
    $image = image($product->image);
    $price = getPrice($product);
    // dd($price);
    // $catName = array_map(function($category, $product){
    //     return ($category['id'] === $product->product_catalogue_id) ? $category['languages'][0]['pivot']['name'] : '';
    // }, $product->product_catalogues->toArray(), [$product])[0];
    $firstCatalogue = $product->product_catalogues->first();
    $catLanguage = $firstCatalogue && $firstCatalogue->languages ? ($firstCatalogue->languages->where('id', $currentLanguageId)->first() ?: $firstCatalogue->languages->first()) : null;
    $catName = ($catLanguage && isset($catLanguage->pivot)) ? ($catLanguage->pivot->name ?? 'No category') : 'No category';
    $review = getReview($product);
@endphp
<div class="product-item product" style="min-width: 210px">
    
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