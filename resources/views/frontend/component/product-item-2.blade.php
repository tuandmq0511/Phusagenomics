@php
    $postLanguage = $post->languages->first();
    if($postLanguage && isset($postLanguage->pivot)){
        $name = $postLanguage->pivot->name ?? '';
        $canonical = isset($postLanguage->pivot->canonical) ? write_url($postLanguage->pivot->canonical) : '#';
        $description = isset($postLanguage->pivot->description) ? cut_string_and_decode($postLanguage->pivot->description, 100) : '';
    } else {
        $name = '';
        $canonical = '#';
        $description = '';
    }
    $image = image($post->image);
@endphp
<div class="product-item-2 product">
    <a href="{{ $canonical }}" class="image img-scaledown img-zoomin"><img src="{{ $image }}" alt="{{ $name }}"></a>
    <div class="info">
        <div class="info-wrapper">
            <h3 class="title"><a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a></h3>
            <div class="description">
                {{ $description }}
            </div>
        </div>
    </div>
</div>