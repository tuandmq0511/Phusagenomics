@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo'][$config['method']]['title'] ?? 'Thêm phòng lab'])
@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<form action="" method="post" class="box">
    @csrf
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-9">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>{{ __('messages.tableHeading') }}</h5>
                    </div>
                    <div class="ibox-content">
                        
                            <div class="row mb15">
                                <div class="col-lg-12">
                                    <div class="form-row">
                                        <label for="" class="control-label text-left">Tên phòng<span class="text-danger">(*)</span></label>
                                        <input 
                                            type="text"
                                            name="name"
                                            value="{{ old('name', ($model->name) ?? 'xxx' ) }}"
                                            class="form-control change-title"
                                            data-flag = "{{ (isset($model->name)) ? 1 : 0 }}"
                                            placeholder=""
                                            autocomplete="off"
                                            {{ (isset($disabled)) ? 'disabled' : '' }}
                                        >
                                    </div>

                                    
                                </div>
                            </div>
                           
                            <div class="row mb30">
                                <div class="col-lg-12">
                                    <div class="form-row">
                                        <label for="" class="control-label text-left">Địa điểm<span class="text-danger">(*)</span></label>
                                        <input 
                                            type="text"
                                            name="name"
                                            value="{{ old('name', ($model->name) ?? 'xxx' ) }}"
                                            class="form-control change-title"
                                            data-flag = "{{ (isset($model->name)) ? 1 : 0 }}"
                                            placeholder=""
                                            autocomplete="off"
                                            {{ (isset($disabled)) ? 'disabled' : '' }}
                                        >
                                    </div>
                                </div>
                            </div>
                            
                    </div>
                </div>
                <div class="text-right mb15 fixed-bottom">
                    <button class="btn btn-primary" type="submit" name="send" value="send">Lưu</button>
                </div>
            </div>
            <div class="col-lg-3">
                
            </div>
        </div>
        
    </div>
</form>
