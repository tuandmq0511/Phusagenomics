@extends('backend.dashboard.layout')

@section('title', $config['seo']['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['meta_title']])

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>{{ $config['seo']['meta_title'] }}</h5>
                <div class="ibox-tools">
                    <a href="{{ route('chatbot.knowledge.create') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus"></i> Thêm mới
                    </a>
                    <a href="{{ route('chatbot.knowledge.export') }}?language=vn" class="btn btn-success btn-sm">
                        <i class="fa fa-download"></i> Export
                    </a>
                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#importModal">
                        <i class="fa fa-upload"></i> Import
                    </button>
                </div>
            </div>
            <div class="ibox-content">
                @include('backend.chatbot.knowledge.component.filter')
                @include('backend.chatbot.knowledge.component.table')
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('chatbot.knowledge.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Knowledge Base</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="file">Chọn file JSON</label>
                        <input type="file" class="form-control" name="file" accept=".json" required>
                        <small class="form-text text-muted">Chỉ chấp nhận file JSON, tối đa 2MB</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

