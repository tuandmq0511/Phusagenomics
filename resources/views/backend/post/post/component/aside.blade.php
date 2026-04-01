<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('messages.parent') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <select name="post_catalogue_id" class="form-control setupSelect2" id="">
                        @foreach($dropdown as $key => $val)
                        <option {{ 
                            $key == old('post_catalogue_id', (isset($post->post_catalogue_id)) ? $post->post_catalogue_id : '') ? 'selected' : '' 
                            }} value="{{ $key }}">{{ $val }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        @php
            $catalogue = [];
            if(isset($post)){
                foreach($post->post_catalogues as $key => $val){
                    $catalogue[] = $val->id;
                }
            }
        @endphp
        <div class="row">
            <div class="col-lg-12">
                <div class="form-row">
                    <label class="control-label">{{ __('messages.subparent') }}</label>
                    <select multiple name="catalogue[]" class="form-control setupSelect2" id="">
                        @foreach($dropdown as $key => $val)
                        <option 
                            @if(is_array(old('catalogue', (
                                isset($catalogue) && count($catalogue)) ?   $catalogue : [])
                                ) && isset($post->post_catalogue_id) && $key !== $post->post_catalogue_id &&  in_array($key, old('catalogue', (isset($catalogue)) ? $catalogue : []))
                            )
                            selected
                            @endif value="{{ $key }}">{{ $val }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="ibox w">
    <div class="ibox-title">
        <h5>{{ __('content.post.linked_product') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <label class="control-label">{{ __('content.post.choose_product_optional') }}</label>
                    <select name="product_id" class="form-control setupSelect2" id="product_id">
                        <option value="">{{ __('content.post.no_selection') }}</option>
                        @if(isset($products))
                            @foreach($products as $product)
                                @php
                                    $productName = $product->languages->first()->pivot->name ?? 'N/A';
                                    $selected = old('product_id', (isset($post->product_id)) ? $post->product_id : '') == $product->id;
                                @endphp
                                <option value="{{ $product->id }}" {{ $selected ? 'selected' : '' }}>{{ $productName }}</option>
                            @endforeach
                        @endif
                    </select>
                    <small class="text-muted">{{ __('content.post.product_linked_help') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="ibox w">
    <div class="ibox-title">
       
            <div class="uk-flex uk-flex-middle uk-flex-space-between">
                <h5>{{ __('content.post.video_clip') }}</h5>
                <a href="" class="upload-video">{{ __('content.post.upload_video') }}</a>
            </div>
        
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12">
                <div class="form-row">
                    <textarea name="video" class="form-control video-target" style="height:168px;">{{ old('video', (isset($post->video)) ? $post->video : '') }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>

@include('backend.dashboard.component.publish', ['model' => ($post) ?? null])
