<div class="ibox">
    <div class="ibox-title slide-wrapper">
        <div class="uk-flex uk-flex-middle uk-flex-space-between">
            <h5>{{ __('content.configuration.slide.slides_list') }}</h5>
            <div>
                <button type="button" class="addSlide btn btn-primary mr5" data-type="image">{{ __('content.configuration.slide.add_image') }}</button>
                <button type="button" class="addSlide btn btn-success" data-type="video">{{ __('content.configuration.slide.add_video') }}</button>
            </div>
        </div>
    </div>
    @php
        $slides = old('slide', ($slideItem) ?? []);
        $i = 1;
    @endphp

    <div class="ibox-content">
        <div  id="sortable" class="row slide-list sortui ui-sortable">
            <div class="text-danger slide-notification {{ (count($slides) > 0) ? 'hidden' : '' }}">{{ __('content.configuration.slide.empty_media') }}</div>
           
            @if(is_array($slides) && count($slides) )
                {{-- Xử lý hình ảnh --}}
                @if(isset($slides['image']) && is_array($slides['image']))
                    @foreach($slides['image'] as $key => $val)
                    @if(!empty($val))
                    @php
                        $image = image($val);
                        $description = $slides['description'][$key] ?? '';
                        $canonical = $slides['canonical'][$key] ?? '';
                        $name = $slides['name'][$key] ?? '';
                        $alt = $slides['alt'][$key] ?? '';
                        $window = $slides['window'][$key] ?? '';
                    @endphp
                    <div class="col-lg-12 ui-state-default">
                        <div class="slide-item mb20">
                            <div class="row custom-row">
                                <div class="col-lg-3 mb-10">
                                    <span class="slide-image img-cover">
                                        <img src="{{ $image }}" alt="">
                                        <input type="hidden" name="slide[image][]" value="{{ $val }}">
                                        <span class="deleteSlide btn btn-danger"><i class="fa fa-trash"></i></span>
                                        <span class="select-image" data-type="image">{{ __('content.configuration.slide.select_image') }}</span>
                                        <span class="media-type-badge">IMG</span>
                                    </span>
                                </div>
                            <div class="col-lg-9">
                                <div class="tabs-container">
                                    <ul class="nav nav-tabs">
                                        <li class="active"><a data-toggle="tab" href="#tab{{ $i }}" aria-expanded="true"> {{ __('content.configuration.slide.general_info') }}</a></li>
                                        <li class=""><a data-toggle="tab" href="#tab{{ $i + 1 }}" aria-expanded="false">SEO</a></li>
                                    </ul>
                                    <div class="tab-content">
                                        <div id="tab{{$i}}" class="tab-pane active">
                                            <div class="panel-body">
                                                <div class="label-text mb5">{{ __('content.configuration.slide.description') }}</div>
                                                <div class="form-row mb10">
                                                    <textarea name="slide[description][]" class="form-control">{{ $description }}</textarea>
                                                </div>
                                                <div class="form-row form-row-url">
                                                    <input 
                                                        type="text" 
                                                        name="slide[canonical][]" 
                                                        class="form-control"
                                                        placeholder="URL"
                                                        value="{{ $canonical }}"
                                                    >
                                                    <div class="overlay">
                                                        <div class="uk-flex uk-flex-middle">
                                                            <label for="input_{{ $i }}">{{ __('content.configuration.slide.open_new_tab') }}</label>
                                                            <input 
                                                                type="checkbox"
                                                                name="slide[window][]"
                                                                value="_blank"
                                                                {{  
                                                                    ($window == '_blank' ) ? 'checked' : ''
                                                                }}
                                                                id="input_{{ $i }}"
                                                            >
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="tab{{ $i + 1 }}" class="tab-pane">
                                            <div class="panel-body">
                                                <div class="label-text mb5">{{ __('content.configuration.slide.image_title') }}</div>
                                                <div class="form-row form-row-url slide-seo-tab">
                                                    <input 
                                                        type="text" 
                                                        name="slide[name][]" 
                                                        class="form-control"
                                                        placeholder="Tiêu đề ảnh"
                                                        value="{{ $name }}"
                                                    >
                                                </div>
                                                <div class="label-text mb5 mt12">{{ __('content.configuration.slide.image_description') }}</div>
                                                <div class="form-row form-row-url slide-seo-tab">
                                                    <input 
                                                        type="text" 
                                                        name="slide[alt][]" 
                                                        class="form-control"
                                                        placeholder="Mô tả ảnh"
                                                        value="{{ $alt }}"
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    </div>
        
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                    @php
                        $i+= 2;
                    @endphp
                    @endif
                    @endforeach
                @endif
                
                {{-- Xử lý video --}}
                @if(isset($slides['video']) && is_array($slides['video']))
                    @foreach($slides['video'] as $key => $val)
                    @if(!empty($val))
                    @php
                        $video = $val;
                        $description = $slides['video_description'][$key] ?? '';
                        $canonical = $slides['video_canonical'][$key] ?? '';
                        $name = $slides['video_name'][$key] ?? '';
                        $alt = $slides['video_alt'][$key] ?? '';
                        $window = $slides['video_window'][$key] ?? '';
                        $poster = $slides['video_poster'][$key] ?? '';
                        $posterImage = !empty($poster) ? image($poster) : '';
                    @endphp
                    <div class="col-lg-12 ui-state-default">
                        <div class="slide-item mb20">
                            <div class="row custom-row">
                                <div class="col-lg-3 mb-10">
                                    <span class="slide-video img-cover">
                                        @if(!empty($posterImage))
                                            <img src="{{ $posterImage }}" alt="Video thumbnail">
                                        @else
                                            <div class="video-placeholder">
                                                <i class="fa fa-play-circle fa-3x"></i>
                                                <p>Video</p>
                                            </div>
                                        @endif
                                        <input type="hidden" name="slide[video][]" value="{{ $val }}">
                                        <span class="deleteSlide btn btn-danger"><i class="fa fa-trash"></i></span>
                                        <span class="select-image" data-type="video">{{ __('content.configuration.slide.select_video') }}</span>
                                        <span class="media-type-badge video">VIDEO</span>
                                    </span>
                                </div>
                                <div class="col-lg-9">
                                    <div class="tabs-container">
                                        <ul class="nav nav-tabs">
                                            <li class="active"><a data-toggle="tab" href="#tab{{ $i }}" aria-expanded="true"> {{ __('content.configuration.slide.general_info') }}</a></li>
                                            <li class=""><a data-toggle="tab" href="#tab{{ $i + 1 }}" aria-expanded="false">SEO</a></li>
                                        </ul>
                                        <div class="tab-content">
                                            <div id="tab{{$i}}" class="tab-pane active">
                                                <div class="panel-body">
                                                    <div class="label-text mb5">{{ __('content.configuration.slide.description') }}</div>
                                                    <div class="form-row mb10">
                                                        <textarea name="slide[video_description][]" class="form-control">{{ $description }}</textarea>
                                                    </div>
                                                    <div class="form-row form-row-url">
                                                        <input 
                                                            type="text" 
                                                            name="slide[video_canonical][]" 
                                                            class="form-control"
                                                            placeholder="URL"
                                                            value="{{ $canonical }}"
                                                        >
                                                        <div class="overlay">
                                                            <div class="uk-flex uk-flex-middle">
                                                                <label for="input_{{ $i }}">{{ __('content.configuration.slide.open_new_tab') }}</label>
                                                                <input 
                                                                    type="checkbox"
                                                                    name="slide[video_window][]"
                                                                    value="_blank"
                                                                    {{ ($window == '_blank' ) ? 'checked' : '' }}
                                                                    id="input_{{ $i }}"
                                                                >
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="label-text mb5 mt12">{{ __('content.configuration.slide.video_poster') }}</div>
                                                    <div class="form-row form-row-url">
                                                        <input 
                                                            type="text" 
                                                            name="slide[video_poster][]" 
                                                            class="form-control"
                                                            placeholder="{{ __('content.configuration.slide.thumbnail_path') }}"
                                                            value="{{ $poster }}"
                                                        >
                                                    <button type="button" class="btn btn-sm btn-info select-image" data-type="image" data-target="slide[video_poster][]">{{ __('content.configuration.slide.select_image') }}</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="tab{{ $i + 1 }}" class="tab-pane">
                                                <div class="panel-body">
                                                    <div class="label-text mb5">{{ __('content.configuration.slide.video_title') }}</div>
                                                    <div class="form-row form-row-url slide-seo-tab">
                                                        <input 
                                                            type="text" 
                                                            name="slide[video_name][]" 
                                                            class="form-control"
                                                            placeholder="Tiêu đề video"
                                                            value="{{ $name }}"
                                                        >
                                                    </div>
                                                    <div class="label-text mb5 mt12">{{ __('content.configuration.slide.video_description') }}</div>
                                                    <div class="form-row form-row-url slide-seo-tab">
                                                        <input 
                                                            type="text" 
                                                            name="slide[video_alt][]" 
                                                            class="form-control"
                                                            placeholder="Mô tả video"
                                                            value="{{ $alt }}"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @php
                        $i+= 2;
                    @endphp
                    @endif
                    @endforeach
                @endif
            @endif
        </div>
    </div>
</div>
