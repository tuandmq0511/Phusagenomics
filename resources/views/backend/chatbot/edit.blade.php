@extends('backend.dashboard.layout')

@section('title', $seo['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => 'Chỉnh sửa cấu hình Chatbot'])

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>Chỉnh sửa cấu hình Chatbot</h5>
                <div class="ibox-tools">
                    <a href="{{ route('chatbot.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fa fa-arrow-left"></i> Quay lại
                    </a>
                </div>
            </div>
            <div class="ibox-content">
                    <form action="{{ route('chatbot.update', $chatbot->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name">Tên cấu hình <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                           id="name" name="name" value="{{ old('name', $chatbot->name) }}" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="provider">Nhà cung cấp <span class="text-danger">*</span></label>
                                    <select class="form-control @error('provider') is-invalid @enderror" 
                                            id="provider" name="provider" required>
                                        <option value="chatling" {{ old('provider', $chatbot->provider) == 'chatling' ? 'selected' : '' }}>Chatling</option>
                                    </select>
                                    @error('provider')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Chatling Configuration -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="chatbot_id">Chatbot ID <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('chatbot_id') is-invalid @enderror" 
                                           id="chatbot_id" name="chatbot_id" value="{{ old('chatbot_id', $chatbot->chatbot_id) }}">
                                    <small class="form-text text-muted">ID của chatbot từ Chatling</small>
                                    @error('chatbot_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>


                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="position">Vị trí hiển thị</label>
                                    <select class="form-control @error('position') is-invalid @enderror" 
                                            id="position" name="position">
                                        <option value="bottom-right" {{ old('position', $chatbot->position) == 'bottom-right' ? 'selected' : '' }}>Góc dưới bên phải</option>
                                        <option value="bottom-left" {{ old('position', $chatbot->position) == 'bottom-left' ? 'selected' : '' }}>Góc dưới bên trái</option>
                                        <option value="top-right" {{ old('position', $chatbot->position) == 'top-right' ? 'selected' : '' }}>Góc trên bên phải</option>
                                        <option value="top-left" {{ old('position', $chatbot->position) == 'top-left' ? 'selected' : '' }}>Góc trên bên trái</option>
                                    </select>
                                    @error('position')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="theme">Giao diện</label>
                                    <select class="form-control @error('theme') is-invalid @enderror" 
                                            id="theme" name="theme">
                                        <option value="light" {{ old('theme', $chatbot->theme) == 'light' ? 'selected' : '' }}>Sáng</option>
                                        <option value="dark" {{ old('theme', $chatbot->theme) == 'dark' ? 'selected' : '' }}>Tối</option>
                                        <option value="custom" {{ old('theme', $chatbot->theme) == 'custom' ? 'selected' : '' }}>Tùy chỉnh</option>
                                    </select>
                                    @error('theme')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="language">Ngôn ngữ</label>
                                    <select class="form-control @error('language') is-invalid @enderror" 
                                            id="language" name="language">
                                        <option value="vi" {{ old('language', $chatbot->language) == 'vi' ? 'selected' : '' }}>Tiếng Việt</option>
                                        <option value="en" {{ old('language', $chatbot->language) == 'en' ? 'selected' : '' }}>English</option>
                                    </select>
                                    @error('language')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Hiển thị trên</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="show_on_desktop" 
                                               name="show_on_desktop" value="1" 
                                               {{ old('show_on_desktop', $chatbot->show_on_desktop) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="show_on_desktop">
                                            Desktop
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="show_on_mobile" 
                                               name="show_on_mobile" value="1" 
                                               {{ old('show_on_mobile', $chatbot->show_on_mobile) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="show_on_mobile">
                                            Mobile
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_active" 
                                               name="is_active" value="1" 
                                               {{ old('is_active', $chatbot->is_active) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">
                                            Kích hoạt
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="custom_css">CSS tùy chỉnh</label>
                                    <textarea class="form-control @error('custom_css') is-invalid @enderror" 
                                              id="custom_css" name="custom_css" rows="4" 
                                              placeholder="Thêm CSS tùy chỉnh cho chatbot">{{ old('custom_css', $chatbot->custom_css) }}</textarea>
                                    @error('custom_css')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="custom_js">JavaScript tùy chỉnh</label>
                                    <textarea class="form-control @error('custom_js') is-invalid @enderror" 
                                              id="custom_js" name="custom_js" rows="4" 
                                              placeholder="Thêm JavaScript tùy chỉnh cho chatbot">{{ old('custom_js', $chatbot->custom_js) }}</textarea>
                                    @error('custom_js')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Cập nhật cấu hình
                            </button>
                            <a href="{{ route('chatbot.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Hủy
                            </a>
                        </div>
                    </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Show/hide provider-specific configuration
    // Provider is always Chatling, no need to toggle
});
</script>
@endpush
