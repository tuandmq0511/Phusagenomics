@php
    $locale = strtolower((string) app()->getLocale());
    $modelLanguage = !is_null($model)
        ? ($model->languages->firstWhere('canonical', $locale) ?? $model->languages->first())
        : null;
    $modelName = $modelLanguage ? $modelLanguage->pivot->name : '';
@endphp
<div class="page-breadcrumb background">      
    <div class="uk-container uk-container-center">
        <ul class="uk-list uk-clearfix">
            <li><a href="/"><i class="fi-rs-home mr5"></i>{{ __('frontend.home') }}</a></li>
            @if(!is_null($breadcrumb) && $breadcrumb->isNotEmpty())
                @foreach($breadcrumb as $key => $val)
                @php
                    $language = $val->languages->firstWhere('canonical', $locale) ?? $val->languages->first();
                    if($language && isset($language->pivot)){
                        $name = $language->pivot->name ?? '';
                        $canonical = isset($language->pivot->canonical) ? write_url($language->pivot->canonical, true, true) : '#';
                    } else {
                        $name = '';
                        $canonical = '#';
                    }
                @endphp
                @if(!empty($name))
                    <li><a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a></li>
                @endif
                @endforeach
            @endif
        </ul>
    </div>
</div>