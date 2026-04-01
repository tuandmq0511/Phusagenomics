@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']])

<form action="{{ route('language.destroy', $language->id) }}" method="post" class="box">
    @csrf
    @method('DELETE')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">{{ __('content.configuration.language.general_info') }}</div>
                    <div class="panel-description">
                        <p>{!! __('content.configuration.language.delete_desc', ['name' => '<span class="text-danger">' . e($language->name) . '</span>']) !!}</p>
                        <p>{{ __('content.configuration.language.delete_warning') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="" class="control-label text-left">{{ __('content.configuration.language.group_name') }} <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="name"
                                        value="{{ old('name', ($language->name) ?? '' ) }}"
                                        class="form-control"
                                        placeholder=""
                                        autocomplete="off"
                                        readonly
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       
        <div class="text-right mb15">
            <button class="btn btn-danger" type="submit" name="send" value="send">{{ __('content.configuration.delete_data') }}</button>
        </div>
    </div>
</form>
