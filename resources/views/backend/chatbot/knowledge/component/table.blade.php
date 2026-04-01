<table class="table table-striped table-bordered">
    <thead>
    <tr>
        <th style="width: 50px;">
            <input type="checkbox" value="" id="checkAll" class="input-checkbox">
        </th>
        <th>Danh mục</th>
        <th style="width: 300px;">Câu hỏi</th>
        <th>Câu trả lời</th>
        <th>Keywords</th>
        <th>Ngôn ngữ</th>
        <th>Ưu tiên</th>
        <th>Trạng thái</th>
        <th class="text-center" style="width: 150px;">Thao tác</th>
    </tr>
    </thead>
    <tbody>
        @if(isset($knowledges) && $knowledges->count() > 0)
            @foreach($knowledges as $knowledge)
            <tr>
                <td>
                    <input type="checkbox" value="{{ $knowledge->id }}" class="input-checkbox checkBoxItem">
                </td>
                <td>
                    <span class="badge badge-info">{{ $knowledge->category }}</span>
                </td>
                <td>
                    <strong>{{ Str::limit($knowledge->question, 60) }}</strong>
                </td>
                <td>
                    {{ Str::limit($knowledge->answer, 100) }}
                </td>
                <td>
                    @if($knowledge->keywords && is_array($knowledge->keywords))
                        @foreach($knowledge->keywords as $keyword)
                            <span class="badge badge-secondary">{{ $keyword }}</span>
                        @endforeach
                    @elseif($knowledge->keywords && is_string($knowledge->keywords))
                        @foreach(json_decode($knowledge->keywords, true) ?? [] as $keyword)
                            <span class="badge badge-secondary">{{ $keyword }}</span>
                        @endforeach
                    @endif
                </td>
                <td class="text-center">
                    <span class="badge badge-primary">{{ strtoupper($knowledge->language) }}</span>
                </td>
                <td class="text-center">
                    <span class="text-navy">{{ $knowledge->priority }}</span>
                </td>
                <td class="text-center">
                    @if($knowledge->is_active)
                        <span class="label label-success">Hoạt động</span>
                    @else
                        <span class="label label-danger">Tạm dừng</span>
                    @endif
                </td>
                <td class="text-center">
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm {{ $knowledge->is_active ? 'btn-warning' : 'btn-success' }} toggle-status" 
                                data-id="{{ $knowledge->id }}" title="{{ $knowledge->is_active ? 'Tạm dừng' : 'Kích hoạt' }}">
                            <i class="fa fa-power-off"></i>
                        </button>
                        <a href="{{ route('chatbot.knowledge.edit', $knowledge->id) }}" class="btn btn-sm btn-primary" title="Chỉnh sửa">
                            <i class="fa fa-edit"></i>
                        </a>
                        <a href="{{ route('chatbot.knowledge.delete', $knowledge->id) }}" class="btn btn-sm btn-danger" title="Xóa">
                            <i class="fa fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            @endforeach
        @else
            <tr>
                <td colspan="9" class="text-center">Chưa có knowledge nào</td>
            </tr>
        @endif
    </tbody>
</table>
{{ $knowledges->links('pagination::bootstrap-4') }}

@push('scripts')
<script>
$(document).ready(function() {
    $('.toggle-status').click(function() {
        var id = $(this).data('id');
        var button = $(this);
        
        $.ajax({
            url: '{{ route("chatbot.knowledge.toggle-active", ":id") }}'.replace(':id', id),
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
});
</script>
@endpush

