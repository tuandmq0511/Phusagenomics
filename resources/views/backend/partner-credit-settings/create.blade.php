@extends('backend.dashboard.layout')

@section('title', $config['seo']['create']['title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['create']['title']])

<form action="{{ route('partner-credit-settings.store') }}" method="post" class="box">
    @csrf
    
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title">
                        <h5>Thông tin cấu hình</h5>
                    </div>
                    <div class="ibox-content">
                        <div class="form-group">
                            <label for="setting_key" class="control-label">Tên cấu hình <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="setting_key" 
                                   id="setting_key"
                                   value="{{ old('setting_key') }}"
                                   class="form-control @error('setting_key') is-invalid @enderror"
                                   placeholder="VD: custom_setting_key"
                                   required>
                            @error('setting_key')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="setting_value" class="control-label">Giá trị <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="setting_value" 
                                   id="setting_value"
                                   value="{{ old('setting_value') }}"
                                   class="form-control @error('setting_value') is-invalid @enderror"
                                   placeholder="Nhập giá trị cấu hình"
                                   required>
                            @error('setting_value')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="description" class="control-label">Mô tả</label>
                            <textarea name="description" 
                                      id="description"
                                      class="form-control @error('description') is-invalid @enderror"
                                      rows="3"
                                      placeholder="Mô tả về cấu hình này">{{ old('description') }}</textarea>
                            @error('description')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="setting_type" class="control-label">Kiểu dữ liệu <span class="text-danger">*</span></label>
                            <select name="setting_type" 
                                    id="setting_type"
                                    class="form-control @error('setting_type') is-invalid @enderror"
                                    required>
                                <option value="">Chọn kiểu dữ liệu</option>
                                <option value="string" {{ old('setting_type') == 'string' ? 'selected' : '' }}>String</option>
                                <option value="number" {{ old('setting_type') == 'number' ? 'selected' : '' }}>Number</option>
                                <option value="boolean" {{ old('setting_type') == 'boolean' ? 'selected' : '' }}>Boolean</option>
                                <option value="json" {{ old('setting_type') == 'json' ? 'selected' : '' }}>JSON</option>
                            </select>
                            @error('setting_type')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" 
                                           name="is_active" 
                                           value="1"
                                           {{ old('is_active') ? 'checked' : '' }}>
                                    Kích hoạt cấu hình
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-right mb15">
            <a href="{{ route('partner-credit-settings.index') }}" class="btn btn-secondary">
                <i class="fa fa-arrow-left"></i> Quay lại
            </a>
            <button class="btn btn-primary" type="submit">
                <i class="fa fa-save"></i> Tạo cấu hình
            </button>
        </div>
    </div>
</form>

@include('backend.dashboard.component.formError')
@endsection




