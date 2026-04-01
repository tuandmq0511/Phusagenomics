@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

<form action="{{ route('chatbot.knowledge.destroy', $knowledge->id) }}" method="POST" class="box">
    @csrf
    @method('DELETE')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-5">
                <div class="panel-head">
                    <div class="panel-title">Thông tin chung</div>
                    <div class="panel-description">
                        <p>Bạn đang muốn xóa knowledge này</p>
                        <p>Lưu ý: Không thể khôi phục sau khi xóa. Hãy chắc chắn bạn muốn thực hiện chức năng này</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="ibox">
                    <div class="ibox-content">
                        <div class="row mb15">
                            <div class="col-lg-12">
                                <div class="form-row">
                                    <label class="control-label text-left">Danh mục</label>
                                    <input 
                                        type="text"
                                        value="{{ $knowledge->category }}"
                                        class="form-control"
                                        readonly
                                    >
                                </div>
                                <br>
                                <div class="form-row">
                                    <label class="control-label text-left">Câu hỏi</label>
                                    <input 
                                        type="text"
                                        value="{{ $knowledge->question }}"
                                        class="form-control"
                                        readonly
                                    >
                                </div>
                                <br>
                                <div class="form-row">
                                    <label class="control-label text-left">Câu trả lời</label>
                                    <textarea 
                                        class="form-control"
                                        rows="4"
                                        readonly
                                    >{{ $knowledge->answer }}</textarea>
                                </div>
                                <br>
                                <div class="form-row">
                                    <label class="control-label text-left">Keywords</label>
                                    <input 
                                        type="text"
                                        value="{{ is_array($knowledge->keywords) ? implode(', ', $knowledge->keywords) : (is_string($knowledge->keywords) ? implode(', ', json_decode($knowledge->keywords, true) ?? []) : '') }}"
                                        class="form-control"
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
            <button class="btn btn-danger" type="submit" name="send" value="send">
                <i class="fa fa-trash"></i> Xóa dữ liệu
            </button>
            <a href="{{ route('chatbot.knowledge.index') }}" class="btn btn-default">
                <i class="fa fa-times"></i> Hủy
            </a>
        </div>
    </div>
</form>
@endsection

