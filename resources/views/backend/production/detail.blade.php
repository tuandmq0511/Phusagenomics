@include('backend.dashboard.component.breadcrumb', ['title' => 'Chi tiết sản xuất'])

<div class="row mt20">
    <div class="col-lg-12">
        <div class="ibox float-e-margins">
            <div class="ibox-title">
                <h5>Thông tin chi tiết sản xuất</h5>
            </div>
            <div class="ibox-content">
                @if(isset($production))
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Thông tin khách hàng</h6>
                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>Tên khách hàng:</strong></td>
                                    <td>{{ $production->customer->name ?? 'Chưa có tên' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Số điện thoại:</strong></td>
                                    <td>{{ $production->customer->phone ?? 'Chưa có số điện thoại' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Email:</strong></td>
                                    <td>{{ $production->customer->email ?? 'Chưa có email' }}</td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h6>Thông tin đơn hàng</h6>
                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>Mã đơn hàng:</strong></td>
                                    <td>
                                        @php
                                            // Load order để lấy code nếu chưa có
                                            if (!$production->relationLoaded('order')) {
                                                $production->load('order');
                                            }
                                            $orderCode = $production->order->code ?? $production->order_id;
                                        @endphp
                                        <a href="{{ route('order.detail', $production->order_id) }}" class="text-primary">
                                            #{{ $orderCode }}
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Trạng thái đơn hàng:</strong></td>
                                    <td>
                                        @php
                                            $order = $production->order;
                                            $orderStatusClass = 'badge-secondary';
                                            $orderStatusText = 'N/A';
                                            
                                            if ($order) {
                                                switch($order->confirm) {
                                                    case 'pending':
                                                        $orderStatusClass = 'badge-warning';
                                                        $orderStatusText = 'Mới đặt';
                                                        break;
                                                    case 'confirm':
                                                        $orderStatusClass = 'badge-info';
                                                        $orderStatusText = 'Đã xác nhận';
                                                        break;
                                                    case 'cancle':
                                                        $orderStatusClass = 'badge-danger';
                                                        $orderStatusText = 'Đã hủy';
                                                        break;
                                                    default:
                                                        $orderStatusClass = 'badge-secondary';
                                                        $orderStatusText = $order->confirm;
                                                }
                                            }
                                        @endphp
                                        <span class="badge {{ $orderStatusClass }}">{{ $orderStatusText }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>PO Code:</strong></td>
                                    <td>{{ $production->po_code ?? 'Chưa có mã' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Sản phẩm:</strong></td>
                                    <td>
                                        @php
                                            $productName = 'Chưa có tên sản phẩm';
                                            if($production->product && $production->product->languages) {
                                                $vnProduct = $production->product->languages->where('canonical', 'vn')->first();
                                                if($vnProduct) {
                                                    $productName = $vnProduct->pivot->name;
                                                } else {
                                                    $productName = $production->product->languages->first()->pivot->name ?? 'Chưa có tên sản phẩm';
                                                }
                                            }
                                        @endphp
                                        {{ $productName }}
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Số lượng:</strong></td>
                                    <td>{{ $production->quantity ?? 0 }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Nhóm:</strong></td>
                                    <td>{{ ucfirst($production->group ?? 'Chưa phân nhóm') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Trạng thái sản xuất:</strong></td>
                                    <td>
                                        @php
                                            $statusClass = 'status-pending';
                                            $statusText = 'Chưa xử lý';
                                            
                                            switch($production->status) {
                                                case 'processing':
                                                    $statusClass = 'status-processing';
                                                    $statusText = 'Đang xử lý';
                                                    break;
                                                case 'completed':
                                                    $statusClass = 'status-completed';
                                                    $statusText = 'Đã hoàn thành';
                                                    break;
                                                case 'shipping':
                                                    $statusClass = 'status-shipping';
                                                    $statusText = 'Đang giao hàng';
                                                    break;
                                                case 'delivered':
                                                    $statusClass = 'status-delivered';
                                                    $statusText = 'Đã giao hàng';
                                                    break;
                                                case 'cancelled':
                                                    $statusClass = 'status-cancelled';
                                                    $statusText = 'Đã hủy';
                                                    break;
                                            }
                                        @endphp
                                        <span class="status-badge {{ $statusClass }}">{{ $statusText }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Vùng KV:</strong></td>
                                    <td>{{ $production->branch ?? 'Chưa xác định' }}</td>
                                </tr>
                                @if($production->status === 'processing')
                                    <tr>
                                        <td><strong>Người xử lý:</strong></td>
                                        <td>
                                            @php
                                                $assignedUser = $production->assignedUser;
                                                $processorName = 'Chưa được gán';
                                                $processorEmail = null;
                                                $processorId = null;
                                                
                                                if ($assignedUser) {
                                                    $processorName = $assignedUser->name ?? ($assignedUser->email ?? 'Không xác định');
                                                    $processorEmail = $assignedUser->email ?? null;
                                                    $processorId = $assignedUser->id;
                                                }
                                                
                                                $processingHours = $production->getProcessingDurationHours();
                                                $processingDuration = $processingHours !== null ? $processingHours . ' giờ' : 'N/A';
                                            @endphp
                                            <div class="processor-info">
                                                <span>{{ $processorName }}</span>
                                                @if($processorId)
                                                    <button type="button" 
                                                            class="btn btn-sm btn-primary ml-2" 
                                                            onclick="openChatWithProcessor({{ $processorId }}, '{{ $production->assigned_user_type }}', '{{ $production->order_id }}', '{{ $production->id }}')"
                                                            title="Chat trực tiếp với người xử lý">
                                                        <i class="fa fa-comments"></i> Chat
                                                    </button>
                                                @endif
                                            </div>
                                            @php
                                                $isOverdue = $production->isOverdue();
                                                $daysUntilDeadline = $production->getDaysUntilDeadline();
                                                $deadline = $production->getProcessingDeadline();
                                            @endphp
                                            @if($production->processing_started_at)
                                                <small class="text-muted d-block mt-1">
                                                    Đã xử lý: <strong>{{ $processingDuration }}</strong> 
                                                    (Bắt đầu: {{ $production->processing_started_at->format('d/m/Y H:i') }})
                                                </small>
                                            @endif
                                            @if($production->created_at)
                                                <small class="text-muted d-block mt-1">
                                                    Thêm vào Quản lý sản xuất: <strong>{{ $production->created_at->format('d/m/Y H:i') }}</strong>
                                                </small>
                                            @endif
                                            @if($isOverdue && $daysUntilDeadline !== null)
                                                <span class="badge badge-danger mt-1">
                                                    <i class="fa fa-exclamation-triangle"></i> Quá hạn {{ abs($daysUntilDeadline) }} ngày
                                                    @if($deadline)
                                                        (Deadline: {{ $deadline->format('d/m/Y') }})
                                                    @endif
                                                </span>
                                            @elseif($daysUntilDeadline !== null && $daysUntilDeadline <= 2 && $daysUntilDeadline > 0)
                                                <span class="badge badge-warning mt-1">
                                                    <i class="fa fa-clock-o"></i> Còn {{ $daysUntilDeadline }} ngày
                                                    @if($deadline)
                                                        (Deadline: {{ $deadline->format('d/m/Y') }})
                                                    @endif
                                                </span>
                                            @elseif($deadline)
                                                <small class="text-muted d-block mt-1">
                                                    Deadline: <strong>{{ $deadline->format('d/m/Y') }}</strong>
                                                </small>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mt20">
                        <div class="col-md-12">
                            <h6>Thông tin bổ sung</h6>
                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>Ngày tạo:</strong></td>
                                    <td>{{ $production->created_at ? $production->created_at->format('d/m/Y H:i') : 'Chưa có thông tin' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Ngày cập nhật:</strong></td>
                                    <td>{{ $production->updated_at ? $production->updated_at->format('d/m/Y H:i') : 'Chưa có thông tin' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning">
                        Không tìm thấy thông tin sản xuất.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
.status-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
}

.status-pending {
    background-color: #fef3c7;
    color: #92400e;
}

.status-processing {
    background-color: #dbeafe;
    color: #1e40af;
}

.status-completed {
    background-color: #d1fae5;
    color: #065f46;
}

.status-cancelled {
    background-color: #fee2e2;
    color: #991b1b;
}

.processor-info {
    display: flex;
    align-items: center;
}
</style>

<script>
function openChatWithProcessor(userId, userType, orderId, productionId) {
    // Hiển thị modal hoặc form để gửi tin nhắn
    const message = prompt('Nhập tin nhắn bạn muốn gửi đến người xử lý:', '');
    
    if (message && message.trim()) {
        // Gửi tin nhắn đến server
        fetch('{{ route("admin-chat.send-to-processor") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({
                production_id: productionId,
                message: message.trim()
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(@json(__('messages.chat.message_sent_success')));
                // Có thể mở admin chat để xem cuộc trò chuyện
                const sessionId = 'production_' + productionId + '_' + userId;
                window.open('{{ route("admin-chat.index") }}?session_id=' + sessionId, '_blank');
            } else {
                alert(data.message || @json(__('messages.chat.send_failed')));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert(@json(__('messages.chat.send_failed')));
        });
    }
}
</script>


