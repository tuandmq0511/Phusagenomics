@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

<form action="{{ route('chatbot.knowledge.update', $knowledge->id) }}" method="POST" class="box">
    @csrf
    @method('PUT')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">Thông tin chung</div>
                    <div class="panel-description">
                        <p>Chỉnh sửa thông tin câu hỏi và câu trả lời</p>
                        <p>Lưu ý: Keywords giúp chatbot tìm kiếm chính xác hơn</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-6">
                                <div class="form-row">
                                    <label for="category" class="control-label text-left">Danh mục <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="category"
                                        value="{{ old('category', $knowledge->category) }}"
                                        class="form-control"
                                        placeholder="VD: Sản phẩm, Dịch vụ, Giá cả..."
                                        autocomplete="off"
                                        required
                                    >
                                    @error('category')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <div class="form-row">
                                    <label for="language" class="control-label text-left">Ngôn ngữ <span class="text-danger">(*)</span></label>
                                    <select name="language" class="form-control setupSelect2" required>
                                        <option value="vn" {{ old('language', $knowledge->language) == 'vn' ? 'selected' : '' }}>Tiếng Việt</option>
                                        <option value="en" {{ old('language', $knowledge->language) == 'en' ? 'selected' : '' }}>English</option>
                                        <option value="cn" {{ old('language', $knowledge->language) == 'cn' ? 'selected' : '' }}>中文</option>
                                    </select>
                                    @error('language')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-lg-3">
                                <div class="form-row">
                                    <label for="priority" class="control-label text-left">Độ ưu tiên</label>
                                    <input 
                                        type="number"
                                        name="priority"
                                        value="{{ old('priority', $knowledge->priority) }}"
                                        class="form-control"
                                        placeholder="0-100"
                                        min="0"
                                        max="100"
                                    >
                                    <small class="form-text text-muted">Số càng cao càng ưu tiên</small>
                                </div>
                            </div>
                        </div>

                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="question" class="control-label text-left">Câu hỏi <span class="text-danger">(*)</span></label>
                                    <input 
                                        type="text"
                                        name="question"
                                        value="{{ old('question', $knowledge->question) }}"
                                        class="form-control"
                                        placeholder="Nhập câu hỏi..."
                                        autocomplete="off"
                                        required
                                    >
                                    @error('question')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="answer" class="control-label text-left">Câu trả lời <span class="text-danger">(*)</span></label>
                                    <textarea 
                                        name="answer"
                                        class="form-control"
                                        placeholder="Nhập câu trả lời chi tiết..."
                                        rows="6"
                                        required
                                    >{{ old('answer', $knowledge->answer) }}</textarea>
                                    <small class="form-text text-muted">Có thể sử dụng HTML để định dạng</small>
                                    @error('answer')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label for="keywords" class="control-label text-left">Từ khóa (Keywords)</label>
                                    @php
                                        $keywordsStr = '';
                                        if (is_array($knowledge->keywords)) {
                                            $keywordsStr = implode(', ', $knowledge->keywords);
                                        } elseif (is_string($knowledge->keywords)) {
                                            $keywordsStr = implode(', ', json_decode($knowledge->keywords, true) ?? []);
                                        }
                                    @endphp
                                    <input 
                                        type="text"
                                        name="keywords"
                                        value="{{ old('keywords', $keywordsStr) }}"
                                        class="form-control"
                                        placeholder="Nhập từ khóa cách nhau bởi dấu phẩy. VD: oligo, dna, rna, pcr"
                                        autocomplete="off"
                                    >
                                    <small class="form-text text-muted">Cách nhau bởi dấu phẩy (,)</small>
                                    @error('keywords')
                                        <div class="text-danger mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_active" 
                                               name="is_active" value="1" {{ old('is_active', $knowledge->is_active) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">
                                            Kích hoạt
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       
        <div class="text-right mb15">
            <button class="btn btn-primary" type="submit" name="send" value="send">
                <i class="fa fa-save"></i> Cập nhật
            </button>
            <a href="{{ route('chatbot.knowledge.index') }}" class="btn btn-default">
                <i class="fa fa-times"></i> Hủy
            </a>
        </div>
    </div>
</form>
@endsection

