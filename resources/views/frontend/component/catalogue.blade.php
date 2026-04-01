
<div class="category-children">
    <ul class="uk-list uk-clearfix uk-flex uk-flex-middle">
        @foreach($category->object as $key => $val)
        @php
            $valLanguage = $val->languages->first();
            if($valLanguage && isset($valLanguage->pivot)){
                $name = $valLanguage->pivot->name ?? '';
                $canonical = isset($valLanguage->pivot->canonical) ? write_url($valLanguage->pivot->canonical) : '#';
            } else {
                $name = '';
                $canonical = '#';
            }
        @endphp
        @if(!empty($name))
        <li class=""><a href="{{ $canonical }}" title="{{ $name }}">{{ $name }}</a></li>
        @endif
        @endforeach
    </ul>
</div>
