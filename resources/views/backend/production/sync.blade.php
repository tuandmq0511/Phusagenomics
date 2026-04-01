@extends('backend.layouts.app')

@section('title', 'Đồng bộ Đơn hàng - Sản xuất')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-sync-alt"></i> Đồng bộ Đơn hàng - Sản xuất
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary btn-sm" onclick="refreshStats()">
                            <i class="fas fa-refresh"></i> Làm mới
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Thống kê tổng quan -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-info">
                                    <i class="fas fa-shopping-cart"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Tổng đơn hàng</span>
                                    <span class="info-box-number" id="total-orders">{{ $syncStats['total_orders'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-success">
                                    <i class="fas fa-industry"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Production Records</span>
                                    <span class="info-box-number" id="total-productions">{{ $syncStats['total_productions'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Đơn hàng thiếu</span>
                                    <span class="info-box-number" id="missing-orders">{{ $syncStats['orders_without_productions'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon {{ $syncStats['is_synced'] ? 'bg-success' : 'bg-danger' }}">
                                    <i class="fas fa-percentage"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Tỷ lệ đồng bộ</span>
                                    <span class="info-box-number" id="sync-percentage">{{ $syncStats['sync_percentage'] }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Trạng thái đồng bộ -->
                    <div class="alert {{ $syncStats['is_synced'] ? 'alert-success' : 'alert-warning' }}" role="alert">
                        <h4 class="alert-heading">
                            <i class="fas {{ $syncStats['is_synced'] ? 'fa-check-circle' : 'fa-exclamation-triangle' }}"></i>
                            {{ $syncStats['is_synced'] ? 'Hệ thống đã đồng bộ hoàn toàn!' : 'Có đơn hàng chưa được đồng bộ' }}
                        </h4>
                        @if(!$syncStats['is_synced'])
                            <p>Có <strong>{{ $syncStats['orders_without_productions'] }}</strong> đơn hàng chưa có production records.</p>
                            <hr>
                            <div class="mb-0">
                                <button type="button" class="btn btn-warning" onclick="syncAllOrders()">
                                    <i class="fas fa-sync"></i> Đồng bộ tất cả
                                </button>
                            </div>
                        @else
                            <p class="mb-0">Tất cả đơn hàng đã được đồng bộ với quản lý sản xuất.</p>
                        @endif
                    </div>

                    <!-- Danh sách đơn hàng thiếu -->
                    @if(!empty($missingOrders))
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list"></i> Đơn hàng thiếu Production Records
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Mã đơn hàng</th>
                                            <th>Ngày tạo</th>
                                            <th>Phương thức</th>
                                            <th>Số sản phẩm</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($missingOrders as $order)
                                        <tr>
                                            <td>{{ $order['id'] }}</td>
                                            <td>{{ $order['code'] }}</td>
                                            <td>{{ $order['created_at'] }}</td>
                                            <td>
                                                <span class="badge badge-info">{{ $order['method'] }}</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $order['products_count'] }}</span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary" 
                                                        onclick="syncOrder({{ $order['id'] }})">
                                                    <i class="fas fa-sync"></i> Đồng bộ
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Thông tin cập nhật cuối -->
                    <div class="text-muted">
                        <small>
                            <i class="fas fa-clock"></i> 
                            Cập nhật lần cuối: {{ $syncStats['last_checked'] }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Làm mới thống kê
function refreshStats() {
    showLoading();
    
    fetch('{{ route("admin.production.sync.refresh") }}', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            updateStats(data.data);
            showAlert('success', 'Đã cập nhật thống kê thành công!');
        } else {
            showAlert('error', @json(__('messages.error.request_fail')));
        }
    })
    .catch(error => {
        hideLoading();
        showAlert('error', @json(__('messages.error.occurred')) + ': ' + error.message);
    });
}

// Đồng bộ một đơn hàng
function syncOrder(orderId) {
    if (!confirm(@json(__('messages.production_sync.confirm_sync_one')))) {
        return;
    }
    
    showLoading();
    
    fetch('{{ route("admin.production.sync.order") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            order_id: orderId
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showAlert('success', data.message);
            refreshStats();
            location.reload(); // Reload để cập nhật danh sách
        } else {
            showAlert('error', data.message);
        }
    })
    .catch(error => {
        hideLoading();
        showAlert('error', @json(__('messages.error.occurred')) + ': ' + error.message);
    });
}

// Đồng bộ tất cả đơn hàng
function syncAllOrders() {
    if (!confirm(@json(__('messages.production_sync.confirm_sync_all')))) {
        return;
    }
    
    showLoading();
    
    fetch('{{ route("admin.production.sync.all") }}', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showAlert('success', data.message);
            refreshStats();
            location.reload(); // Reload để cập nhật toàn bộ trang
        } else {
            showAlert('error', data.message);
        }
    })
    .catch(error => {
        hideLoading();
        showAlert('error', 'Có lỗi xảy ra: ' + error.message);
    });
}

// Cập nhật thống kê trên giao diện
function updateStats(stats) {
    document.getElementById('total-orders').textContent = stats.total_orders;
    document.getElementById('total-productions').textContent = stats.total_productions;
    document.getElementById('missing-orders').textContent = stats.orders_without_productions;
    document.getElementById('sync-percentage').textContent = stats.sync_percentage + '%';
}

// Hiển thị loading
function showLoading() {
    // Có thể thêm spinner hoặc overlay loading
    document.body.style.cursor = 'wait';
}

// Ẩn loading
function hideLoading() {
    document.body.style.cursor = 'default';
}

// Hiển thị thông báo
function showAlert(type, message) {
    // Sử dụng toastr hoặc alert tùy theo hệ thống
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        alert(message);
    }
}
</script>
@endsection