<div class="row">
    <div class="col-lg-4">
        <div class="panel-head">
            <div class="panel-title">{{ __('content.configuration.menu.menu_position') }}</div>
            <div class="panel-description">
                <p>+ {{ __('content.configuration.menu.select_position') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="ibox">
            <div class="ibox-content">
                <div class="row">
                    <div class="col-lg-12 mb10">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <div for="" class="text-bold">{{ __('content.configuration.menu.select_position') }} <span class="text-danger">(*)</span></div>
                            <button 
                                data-toggle="modal" 
                                data-target="#createMenuCatalogue" 
                                type="button" 
                                name="" 
                                class="createMenuCatalogue btn btn-danger"
                                >{{ __('content.configuration.menu.create_position') }}</button>
                        </div>
                    </div>
                    <div class="col-lg-12">
                        @if(count($menuCatalogues))
                        <select class="setupSelect2" name="menu_catalogue_id" id="">
                            <option value="0">[{{ __('content.configuration.menu.select_position') }}]</option>
                            @foreach($menuCatalogues as $key => $val)
                            <option {{ (isset($menuCatalogue) && $menuCatalogue->id == $val->id ) ? 'selected' : '' }} value="{{ $val->id }}">{{ $val->name }}</option>
                            @endforeach
                        </select>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>