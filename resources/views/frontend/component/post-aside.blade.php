@if(!is_null($asidePost))
<aside class="aside">
    <div class="aside-news">
        <div class="aside-heading">{{ __('messages.post.latest_news') }}</div>
        <div class="aside-body">
            @foreach($asidePost as $key => $post)
            @php
                $postLanguage = $post->languages->first();
                if($postLanguage && isset($postLanguage->pivot)){
                    $name = $postLanguage->pivot->name ?? '';
                    $description = $postLanguage->pivot->description ?? '';
                    $canonical = isset($postLanguage->pivot->canonical) ? write_url($postLanguage->pivot->canonical) : '#';
                } else {
                    $name = '';
                    $description = '';
                    $canonical = '#';
                }
                $image = image($post->image);
                if($key > 10) break;
            @endphp
            <div class="aside-post-item uk-clearfix">
                <a href="{{ $canonical }}" class="image img-cover"><img src="{{ $image }}" alt="{{ $name }}"></a>
                <div class="info">
                    <h3 class="title"><a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a></h3>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</aside>
@endif