<div class="ibox slide-setting slide-normal">
    <div class="ibox-title">
        <h5>{{ __('content.configuration.slide.general_settings') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12 mb10">
                <div class="form-row">
                    <div for="" class="control-label text-left">{{ __('content.configuration.slide.slide_name') }} <span class="text-danger">(*)</span></div>
                    <input 
                        type="text"
                        name="name"
                        value="{{ old('name', ($slide->name) ?? '' ) }}"
                        class="form-control"
                        placeholder=""
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="col-lg-12">
                <div class="form-row">
                    <div for="" class="control-label text-left">{{ __('content.configuration.slide.slide_keyword') }}<span class="text-danger">(*)</span></div>
                    <input 
                        type="text"
                        name="keyword"
                        value="{{ old('keyword', ($slide->keyword) ?? '' ) }}"
                        class="form-control"
                        placeholder=""
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="slide-setting">
                    <div class="setting-item">
                        <div class="uk-flex uk-flex-middle">
                            <span data-toggle="tooltip" data-placement="top" title="" data-original-title="Tooltip on top" class="setting-text">{{ __('content.configuration.slide.width') }} <i class="fa fa-info-circle" aria-hidden="true"></i></span>
                            <div class="setting-value">
                                <input 
                                    type="text" 
                                    name="setting[width]" 
                                    class="form-control int"
                                    value="{{ old('setting.width', ($slide->setting['width']) ?? null) }}"
                                >
                                <span class="px">px</span>
                            </div>
                        </div>
                    </div>
                    <div class="setting-item">
                        <div class="uk-flex uk-flex-middle">
                            <span class="setting-text">{{ __('content.configuration.slide.height') }}</span>
                            <div class="setting-value">
                                <input 
                                    type="text" 
                                    name="setting[height]" 
                                    class="form-control int"
                                    value="{{ old('setting.height', ($slide->setting['height']) ?? null) }}"
                                >
                                <span class="px">px</span>
                            </div>
                        </div>
                    </div>
                    <div class="setting-item">
                        <div class="uk-flex uk-flex-middle">
                            <span class="setting-text">{{ __('content.configuration.slide.effect') }}</span>
                            <div class="setting-value">
                                <select name="setting[animation]" id="" class="form-control setupSelect2">
                                    @foreach(__('module.effect') as $key => $val)
                                    <option {{ 
                                        $key == old('setting.animation', ($slide->setting['animation']) ?? null) ? 'selected' : '' 
                                        }} 
                                    value="{{ $key }}">{{ $val }}</option>
                                    @endforeach 
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="setting-item">
                        <div class="uk-flex uk-flex-middle">
                            <span class="setting-text">{{ __('content.configuration.slide.arrow') }}</span>
                            <div class="setting-value">
                                <input 
                                    type="checkbox" 
                                    name="setting[arrow]" 
                                    value="accept"
                                    @if(!old() || (old('setting.arrow', ($slide->setting['arrow'] ?? null)) == 'accept'))
                                        checked="checked"
                                    @endif
                                >
                            </div>
                        </div>
                    </div>
                    <div class="setting-item">
                        <div class="uk-flex uk-flex-middle">
                            <span class="setting-text">{{ __('content.configuration.slide.navigation') }}</span>
                            <div class="setting-value">
                                @foreach(__('module.navigate') as $key => $val)
                                <div class="nav-setting-item uk-flex uk-flex-middle">
                                    <input 
                                        {{ old('setting.navigate') }}
                                        type="radio" 
                                        value="{{ $key }}" 
                                        name="setting[navigate]" 
                                        id="navitate_{{ $key }}"
                                        {{ old('setting.navigate', (!old()) ? 'dots' : ($slide->setting['navigate']) ?? null) === $key ? 'checked' : '' }}
                                    >
                                    <label for="navitate_{{ $key }}">{{ $val }}</label>
                                </div>
                                @endforeach
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="ibox slide-setting slide-advance">
    <div class="ibox-title uk-flex uk-flex-middle uk-flex-space-between">
        <h5>{{ __('content.configuration.slide.advanced_settings') }}</h5>
        <div class="ibox-tools">
            <a class="collapse-link">
                <i class="fa fa-chevron-up"></i>
            </a>
        </div>
    </div>
    <div class="ibox-content">
        <div class="setting-item">
            <div class="uk-flex uk-flex-middle">
                <span class="setting-text">{{ __('content.configuration.slide.autoplay') }}</span>
                <div class="setting-value">
                    <input 
                        type="checkbox" 
                        name="setting[autoplay]" 
                        value="accept"
                        @if(!old() || old('setting.autoplay', ($slide->setting['autoplay']) ?? null) == 'accept') checked="checked" @endif
                    >
                </div>
            </div>
        </div>
        <div class="setting-item">
            <div class="uk-flex uk-flex-middle">
                <span class="setting-text">{{ __('content.configuration.slide.pause_hover') }}</span>
                <div class="setting-value">
                    <input 
                        type="checkbox" 
                        name="setting[pauseHover]" 
                        value="accept"
                        @if(!old() || old('setting.pauseHover', ($slide->setting['pauseHover']) ?? null) == 'accept') checked="checked" @endif
                    >
                </div>
            </div>
        </div>
        <div class="setting-item">
            <div class="uk-flex uk-flex-middle">
                <span class="setting-text">{{ __('content.configuration.slide.transition_delay') }}</span>
                <div class="setting-value">
                    <input 
                        type="text" 
                        name="setting[animationDelay]" 
                        class="form-control int"
                        value="{{ old('setting.animationDelay', ($slide->setting['animationDelay']) ?? null) }}"
                    >
                    <span class="px">ms</span>
                </div>
            </div>
        </div>
        <div class="setting-item">
            <div class="uk-flex uk-flex-middle">
                <span class="setting-text">{{ __('content.configuration.slide.transition_speed') }}</span>
                <div class="setting-value">
                    <input 
                        type="text" 
                        name="setting[animationSpeed]" 
                        class="form-control int"
                        value="{{ old('setting.animationSpeed', ($slide->setting['animationSpeed']) ?? null) }}"
                    >
                    <span class="px">ms</span>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="ibox slide-setting slide-advance">
    <div class="ibox-title uk-flex uk-flex-middle uk-flex-space-between">
        <h5>{{ __('content.configuration.slide.ad_image_settings') }}</h5>
        <div class="ibox-tools">
            <a class="collapse-link">
                <i class="fa fa-chevron-up"></i>
            </a>
        </div>
    </div>
    <div class="ibox-content">
        <div class="setting-item">
            <div class="uk-flex uk-flex-middle">
                <span class="setting-text">{{ __('content.configuration.slide.display_ad_image') }}</span>
                <div class="setting-value">
                    @php
                        $displayAnhQuangCao = old('setting.display_anhquangcao');
                        if($displayAnhQuangCao === null) {
                            $displayAnhQuangCao = isset($slide->setting['display_anhquangcao']) 
                                ? $slide->setting['display_anhquangcao'] 
                                : 'false';
                        }
                    @endphp
                    <input 
                        type="checkbox" 
                        name="setting[display_anhquangcao]" 
                        value="true"
                        @if($displayAnhQuangCao == 'true' || $displayAnhQuangCao === true) checked="checked" @endif
                    >
                </div>
            </div>
        </div>
        <div class="setting-item">
            <div class="uk-flex uk-flex-middle">
                <span class="setting-text">
                    <small>
                        <i class="fa fa-info-circle"></i> 
                        {{ __('content.configuration.slide.ad_image_note') }}
                    </small>
                </span>
            </div>
        </div>
    </div>
</div>
<div class="ibox short-code">
    <div class="ibox-title">
        <h5>Short Code</h5>
    </div>
    <div class="ibox-content">
        <textarea name="short_code" class="textarea form-control">{{ old('short_code', ($slide->short_code) ?? null) }}</textarea>
    </div>
</div>