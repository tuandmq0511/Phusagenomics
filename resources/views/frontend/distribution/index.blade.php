@extends('frontend.homepage.layout')
@section('content')
    <div class="page-breadcrumb background" main-content>      
        <div class="uk-container uk-container-center">
            <ul class="uk-list uk-clearfix">
                <li><a href="/"><i class="fi-rs-home mr5"></i>{{ __('frontend.home') }}</a></li>
                <li><a href="{{ route('distribution.list.index') }}" title="{{ __('messages.distribution_frontend.system') }}">{{ __('messages.distribution_frontend.system') }}</a></li>
                
            </ul>
        </div>
    </div>
    <div class="page-agency pt20 pb20">
        
        <div class="panel-agency mb50">
            <div class="uk-container uk-container-center">
                <div class="panel-head">
                    <h2 class="heading">
                        {{ __('messages.distribution_frontend.heading') }}
                    </h2>
                </div>
                <div class="panel-body">
                    <div class="uk-grid uk-grid-collapse uk-grid-match">
                        <div class="uk-width-large-1-3">
                            <div class="agency-search">
                                <form class="agency-search-form" method="get" action="" name="agency_search">
                                    <div class="form-row">
                                        <label>
                                            {{ __('messages.distribution_frontend.province_city') }}
                                        </label>
                                        <select name="cityid" id="city" class="city-select location agency-select setupSelect2 mb10" data-target="wards">
                                            @foreach($provinces as $key => $val)
                                                <option value="{{ $val->code }}" >
                                                    {{ $val->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-row mt20">
                                        <label>
                                            {{ __('messages.distribution_frontend.ward_commune') }}
                                        </label>
                                        <div class="ward-search">
                                            <select name="ward" id="ward" class="ward-select agency-select setupSelect2 wards">
                                                <option value="0">
                                                    {{ __('messages.distribution_frontend.select_ward_commune') }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <input type="submit" name="" value="{{ __('messages.distribution_frontend.search') }}" class="agency-submit">
                                </form>
                            </div>
                            <div class="agency-list">
    
                                @if(!is_null($distributions))
                                    @foreach($distributions as $key => $val)
                                        <div class="agency-item" data-id = "{{ $val->id }}">
                                            <div class="title">
                                                {{ $val->name }}
                                            </div>
                                            <div class="address">
                                                {{ $val->address }}
                                            </div>
                                            <div class="email">
                                                {{ $val->email }}
                                            </div>
                                            <div class="phone">
                                                {{ $val->phone }}
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                        <div class="uk-width-large-2-3">
                            <div class="agency-map">
                                @if(!is_null($distributions))
                                    @foreach($distributions as $key => $val)
                                        @if($key > 0) @break @endif
                                            {!! $val->map !!}
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    
    </div>
@endsection

<script>
    var province_id = '{{ (isset($order->province_id)) ? $order->province_id : old('province_id') }}'
    var ward_id = '{{ (isset($order->ward_id)) ? $order->ward_id : old('ward_id') }}'
</script>


