@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['show']['title']])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-4">
            <div class="uk-flex uk-flex-middle mb20">
                @foreach($languages as $language)
                @php
                    $url = (session('app_locale') === $language->canonical) ? route('menu.edit', ['id' => $id]) : route('menu.translate', ['languageId' => $language->id, 'id' => $id] );
                @endphp
                <a 
                    class="image img-cover system-flag"
                    href="{{ $url }}"><img src="{{ image($language->image) }}" alt=""></a>
                @endforeach
            </div>
            <div class="panel-title">{{ __('content.configuration.menu.menu_list') }}</div>
            <div class="panel-description">
                <p>{{ __('content.configuration.menu.help_line_1') }}</p>
                <p>{{ __('content.configuration.menu.help_line_2') }}</p>
                <p>{{ __('content.configuration.menu.help_line_3') }}</p>
                <p><span class="text-danger">{{ __('content.configuration.menu.help_line_4') }}</span></p>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="ibox">
                <div class="ibox-title">
                    <div class="uk-flex uk-flex-middle uk-flex-space-between">
                        <h5 style="margin:0;">{{ $menuCatalogue->name }}</h5>
                        <a href="{{ route('menu.editMenu', ['id' => $id]) }}" class="custom-button">{{ __('content.configuration.menu.update_level_1') }}</a>
                    </div>
                </div>
                <div class="ibox-content" id="dataCatalogue" data-catalogueId="{{ $id }}">
                    @php
                        $menus = recursive($menus);
                        $menuString = recursive_menu($menus);
                    @endphp
                    @if(count($menus))
                    <div class="dd" id="nestable2">
                        <ol class="dd-list">
                            {!! $menuString  !!}
                        </ol>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
