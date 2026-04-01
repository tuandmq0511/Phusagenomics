<div class="ibox slide-setting slide-normal">
    <div class="ibox-title">
        <h5>{{ __('messages.source.form.basic_settings') }}</h5>
    </div>
    <div class="ibox-content">
        <div class="row mb15">
            <div class="col-lg-12 mb10">
                <div class="form-row">
                    <div for="" class="control-label text-left">{{ __('messages.source.form.source_name') }} <span class="text-danger">(*)</span></div>
                    <input 
                        type="text"
                        name="name"
                        value="{{ old('name', ($source->name) ?? '' ) }}"
                        class="form-control"
                        placeholder=""
                        autocomplete="off"
                    >
                </div>
            </div>
            <div class="col-lg-12">
                <div class="form-row">
                    <div for="" class="control-label text-left">{{ __('messages.source.form.source_keyword') }}<span class="text-danger">(*)</span></div>
                    <input 
                        type="text"
                        name="keyword"
                        value="{{ old('keyword', ($source->keyword) ?? '' ) }}"
                        class="form-control"
                        placeholder=""
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>
    </div>
</div>
