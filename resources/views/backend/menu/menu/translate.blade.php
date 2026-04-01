@php
    $titleTemplate = data_get($config, 'seo.translate.title', __('messages.slide.translate.title'));
    $title = str_replace('{language}', $language->name, $titleTemplate) . ' ' . ($menuCatalogue->name ?? '');
@endphp
@include('backend.dashboard.component.breadcrumb', ['title' => $title])

<form action="{{ route('menu.translate.save', ['languageId' => $languageId]) }}" method="post">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-4">
                <div class="panel-title">{{ __('content.configuration.language.general_info') }}</div>
                <div class="panel-description">
                    <p>{{ __('content.configuration.menu.translate_help_1') }}</p>
                    <p>{{ __('content.configuration.menu.translate_help_2') }}</p>
                    <p>{{ __('content.configuration.menu.translate_help_3') }}</p>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title">
                        <div class="uk-flex uk-flex-middle uk-flex-space-between">
                            <h5 style="margin:0;">{{ __('content.configuration.menu.translation_list') }}</h5>
                        </div>
                    </div>
                    <div class="ibox-content">
                        @if(count($menus))
                            @foreach($menus as $key => $val )
                            @php
                                $menuLang = $val->languages->first();
                                $name = $menuLang?->pivot?->name ?? ('#' . $val->id);
                                $canonical = $menuLang?->pivot?->canonical ?? '';
                            @endphp
                            <div class="menu-translate-item">
                                <div class="row">
                                    <div class="col-lg-12 mb10"><div class="text-danger text-bold">{{ __('content.configuration.menu.menu_position_label') }}: {{ $val->position }}</div></div>
                                    <div class="col-lg-6">
                                        <div class="form-row">
                                            <div class="uk-flex uk-flex-middle" >
                                                <div class="menu-name">{{ __('content.configuration.menu.menu_name') }}</div>
                                                <input 
                                                    type="text" 
                                                    value="{{ $name }}" 
                                                    class="form-control"
                                                    placeholder="" 
                                                    autocomplete="off"
                                                    disabled
                                                >
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="uk-flex uk-flex-middle">
                                                <div class="menu-name">{{ __('content.configuration.menu.path') }}</div>
                                                <input 
                                                    type="text" 
                                                    value="{{ $canonical }}" 
                                                    class="form-control"
                                                    placeholder="" 
                                                    autocomplete="off"
                                                    disabled
                                                >
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-row">
                                            <input 
                                                type="text" 
                                                value="{{ ($val->translate_name) ?? '' }}" 
                                                name="translate[name][]"
                                                class="form-control"
                                                placeholder="{{ __('content.configuration.menu.translate_placeholder') }}" 
                                                autocomplete="off"
                                            >
                                        </div>
                                        <div class="form-row">
                                            <input 
                                                type="text" 
                                                value="{{ ($val->translate_canonical) ?? '' }}" 
                                                name="translate[canonical][]"
                                                class="form-control"
                                                placeholder="{{ __('content.configuration.menu.translate_placeholder') }}" 
                                                autocomplete="off"
                                            >
                                            <input 
                                                type="hidden" 
                                                value="{{ ($val->id) ?? '' }}" 
                                                name="translate[id][]"
                                                class="form-control"
                                                placeholder="{{ __('content.configuration.menu.translate_placeholder') }}" 
                                                autocomplete="off"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <hr />
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="text-right mb15">
            <button class="btn btn-primary" type="submit" name="send" value="send">{{ __('content.configuration.save') }}</button>
        </div>
    </div>
</form>