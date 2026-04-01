@php
    $catName = $val->languages->first()->pivot->name;
    $catCanonical = write_url($val->languages->first()->pivot->canonical);
@endphp

<div class="panel-news">
    <div class="panel-head">
        <h2 class="heading-2"><span>{{ $catName }}</span></h2>
    </div>
    <div class="panel-body">
        @if (count($val->posts))
            <div class="uk-grid uk-grid-medium">
                @foreach ($val->posts as $post)
                    @php
                        $name = $post->languages->first()->pivot->name;
                        $canonical = write_url($post->languages->first()->pivot->canonical);
                        $createdAt = convertDateTime($post->created_at, 'd/m/Y');
                        $description = cutnchar(strip_tags($post->languages->first()->pivot->description), 100);
                        $image = $post->image;
                    @endphp
                    <div class="uk-width-1-2 uk-width-small-1-2 uk-width-medium-1-3 uk-width-large-1-5">
                        <div class="news-item">
                            <a href="{{ $canonical }}" class="image img-cover">
                                <img src="{{ $image }}" alt="{{ $name }}">
                            </a>
                            <div class="info">
                                <h3 class="title">
                                    <a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a>
                                </h3>
                                <div class="description">{!! $description !!}</div>
                                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                                    <a href="{{ $canonical }}" class="readmore">Xem thêm</a>
                                    <span class="created_at">{{ $createdAt }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>