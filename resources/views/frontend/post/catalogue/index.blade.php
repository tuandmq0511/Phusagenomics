@extends('frontend.homepage.layout')
@section('content')
    <div class="post-catalogue page-wrapper intro-wrapper" main-content>
        @if(!empty($postCatalogue->image))
        <span class="image img-cover"><img src="{{ image($postCatalogue->image) }}" alt=""></span>
        @endif
        @include('frontend.component.breadcrumb', ['model' => $postCatalogue, 'breadcrumb' => $breadcrumb])
        <div class="uk-container uk-container-center">
            <div class="post-container">
                <h1 class="heading-1"><span>{{ $postCatalogue->name }}</span></h1>
                @if(!is_null($posts))
                <div class="uk-grid uk-grid-medium">
                    @foreach($posts as $key => $post)
                    @php
                        $postLanguage = $post->languages->firstWhere('id', $config['language']) ?? $post->languages->first();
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
                    @endphp
                    <div class="uk-width-medium-1-1 uk-width-large-1-3 mb20">
                        <div class="blog-item uk-clearfix">
                            <a href="{{ $canonical }}" class="image img-cover"><img src="{{ $image }}" alt="{{ $name }}"></a>
                            <div class="info">
                                <h3 class="title"><a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a></h3>
                                <div class="description">
                                    {!! $description !!}
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                @include('frontend.component.pagination', ['model' => $posts])
            </div>
        </div>

    </div>
@endsection

