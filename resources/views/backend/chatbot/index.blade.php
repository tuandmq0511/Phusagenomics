@extends('backend.dashboard.layout')

@section('title', $seo['meta_title'])

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => 'Quản lý Chatbot'])

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>Quản lý Chatbot</h5>
                <div class="ibox-tools">
                    <a href="{{ route('chatbot.create') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus"></i> Tạo cấu hình mới
                    </a>
                </div>
            </div>
            <div class="ibox-content">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tên</th>
                                    <th>Nhà cung cấp</th>
                                    <th>Trạng thái</th>
                                    <th>Hiển thị</th>
                                    <th>Vị trí</th>
                                    <th>Ngôn ngữ</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($chatbots as $chatbot)
                                    <tr>
                                        <td>{{ $chatbot->id }}</td>
                                        <td>
                                            <strong>{{ $chatbot->name }}</strong>
                                            @if($chatbot->id == ($activeChatbot->id ?? null))
                                                <span class="badge badge-success ml-2">Đang hoạt động</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-info">{{ ucfirst($chatbot->provider) }}</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm {{ $chatbot->is_active ? 'btn-success' : 'btn-secondary' }} toggle-active" 
                                                    data-id="{{ $chatbot->id }}">
                                                {{ $chatbot->is_active ? 'Hoạt động' : 'Tạm dừng' }}
                                            </button>
                                        </td>
                                        <td>
                                            <small>
                                                @if($chatbot->show_on_desktop)
                                                    <i class="fas fa-desktop text-primary" title="Desktop"></i>
                                                @endif
                                                @if($chatbot->show_on_mobile)
                                                    <i class="fas fa-mobile-alt text-success" title="Mobile"></i>
                                                @endif
                                            </small>
                                        </td>
                                        <td>{{ ucfirst(str_replace('-', ' ', $chatbot->position)) }}</td>
                                        <td>{{ strtoupper($chatbot->language) }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-info test-config" data-id="{{ $chatbot->id }}" title="Test">
                                                    <i class="fas fa-vial"></i>
                                                </button>
                                                <a href="{{ route('chatbot.edit', $chatbot->id) }}" class="btn btn-sm btn-warning" title="Chỉnh sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="btn btn-sm btn-danger delete-chatbot" data-id="{{ $chatbot->id }}" title="Xóa">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">Chưa có cấu hình chatbot nào</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
            </div>
        </div>
    </div>
</div>

<!-- Test Modal -->
<div class="modal fade" id="testModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Test Cấu hình Chatbot</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="test-result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Toggle active status
    $('.toggle-active').click(function() {
        var id = $(this).data('id');
        var button = $(this);
        
        $.ajax({
            url: '{{ route("chatbot.toggle-active", ":id") }}'.replace(':id', id),
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.message || @json(__('messages.error.request_fail')));
                }
            },
            error: function() {
                alert(@json(__('messages.error.request_fail')));
            }
        });
    });

    // Test configuration
    $('.test-config').click(function() {
        var id = $(this).data('id');
        
        $.ajax({
            url: '{{ route("chatbot.test", ":id") }}'.replace(':id', id),
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    var result = response.data;
                    var html = '<div class="alert alert-' + (result.valid ? 'success' : 'danger') + '">';
                    html += '<h6>' + (result.valid ? @json(__('messages.chatbot.config_valid')) : @json(__('messages.chatbot.config_invalid'))) + '</h6>';
                    
                    if (result.errors && result.errors.length > 0) {
                        html += '<ul>';
                        result.errors.forEach(function(error) {
                            html += '<li>' + error + '</li>';
                        });
                        html += '</ul>';
                    }
                    
                    if (result.script) {
                        html += '<h6>' + @json(__('messages.chatbot.generated_script')) + '</h6>';
                        html += '<pre class="bg-light p-2"><code>' + result.script + '</code></pre>';
                    }
                    
                    html += '</div>';
                    
                    $('#test-result').html(html);
                    $('#testModal').modal('show');
                } else {
                    alert(response.message || @json(__('messages.error.request_fail')));
                }
            },
            error: function() {
                alert(@json(__('messages.error.request_fail')));
            }
        });
    });

    // Delete chatbot
    $('.delete-chatbot').click(function() {
        var id = $(this).data('id');
        
        if (confirm(@json(__('messages.common.confirm_delete')))) {
            $.ajax({
                url: '{{ route("chatbot.destroy", ":id") }}'.replace(':id', id),
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.message || @json(__('messages.error.request_fail')));
                    }
                },
                error: function() {
                    alert(@json(__('messages.error.request_fail')));
                }
            });
        }
    });
});
</script>
@endpush
