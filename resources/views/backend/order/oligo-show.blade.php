<div class="modal-content" style="padding:20px;">
            <h5 style="color: #34495e; margin-bottom: 10px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">
        <i class="fas fa-dna"></i> Chi tiết Oligo #{{ $sequence->id }}iv style="margin-bottom: 8px;"><strong>Loại:</strong> <span class="badge badge-primary">{{ \App\Helpers\OligoDisplayHelper::formatOligoType($sequence->oligo_type) }}</span></div>
            <div style="margin-bottom: 8px;"><strong>Dạng:</strong> <span class="badge badge-secondary">{{ \App\Helpers\OligoDisplayHelper::formatOligoForm($sequence->oligo_form) }}</span></div>
        </div>
    <div class="detail-section" style="background: #fff3cd; padding: 15px; border-radius: 5px; margin-top: 15px; border-left: 4px solid #ffc107;">
        <h5 style="color: #856404; margin-bottom: 10px;">
            <i class="fas fa-wrench"></i> Modifications
        </h5>
        @if(!empty($sequence->five_prime_mod))
        <div style="margin-bottom: 8px;"><strong>5' Modification:</strong> <span class="text-warning">{{ $sequence->five_prime_mod }}</span></div>
        @endif
        @if(!empty($sequence->three_prime_mod))
        <div style="margin-bottom: 8px;"><strong>3' Modification:</strong> <span class="text-warning">{{ $sequence->three_prime_mod }}</span></div>
        @endif
    </div>
    @endif
    
    <!-- Giá cả -->
    <div class="detail-section" style="background: #d4edda; padding: 15px; border-radius: 5px; margin-top: 15px; border-left: 4px solid #28a745;">
        <h5 style="color: #155724; margin-bottom: 10px;">
            <i class="fas fa-dollar-sign"></i> Thông tin giá
        </h5>
        <div class="pricing-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div><strong>Đơn giá:</strong> <span class="text-success">{{ \App\Helpers\OligoDisplayHelper::formatPrice($sequence->unit_price) }}₫</span></div>
            <div><strong>Phụ phí:</strong> <span class="text-warning">{{ \App\Helpers\OligoDisplayHelper::formatPrice($sequence->surcharge) }}₫</span></div>
            @if(!empty($sequence->dry_form_surcharge) && $sequence->dry_form_surcharge > 0)
            <div><strong>Phụ phí dạng khô:</strong> <span class="text-warning">{{ \App\Helpers\OligoDisplayHelper::formatPrice($sequence->dry_form_surcharge) }}₫</span></div>
            @endif
            @if(!empty($sequence->item_surcharge) && $sequence->item_surcharge > 0)
            <div><strong>Phụ phí mục:</strong> <span class="text-warning">{{ \App\Helpers\OligoDisplayHelper::formatPrice($sequence->item_surcharge) }}₫</span></div>
            @endif
        </div>
        <div style="margin-top: 15px; padding-top: 15px; border-top: 2px solid #28a745;">
            <strong style="font-size: 16px;">Thành tiền:</strong> 
            <span style="font-size: 18px; color: #28a745; font-weight: bold;">{{ \App\Helpers\OligoDisplayHelper::formatPrice($sequence->total_price) }}₫</span>
        </div>
    </div>
    
    <!-- Trạng thái và metadata -->
    <div class="detail-section" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 15px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <strong>Trạng thái:</strong> 
                @php
                    $statusColors = [
                        'pending' => 'warning',
                        'processing' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger'
                    ];
                    $statusLabels = [
                        'pending' => 'Chờ xử lý',
                        'processing' => 'Đang xử lý',
                        'completed' => 'Hoàn thành',
                        'cancelled' => 'Đã hủy'
                    ];
                    $statusColor = $statusColors[$sequence->status] ?? 'secondary';
                    $statusLabel = $statusLabels[$sequence->status] ?? ucfirst($sequence->status);
                @endphp
                <span class="badge badge-{{ $statusColor }}">{{ $statusLabel }}</span>
            </div>
            <div class="text-muted" style="font-size: 12px;">
                <i class="far fa-clock"></i> {{ $sequence->created_at ? $sequence->created_at->format('d/m/Y H:i') : 'N/A' }}
            </div>
        </div>
    </div>
</div>

<style>
.badge {
    display: inline-block;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 500;
    border-radius: 4px;
    line-height: 1.5;
}
.badge-info { background-color: #17a2b8; color: white; }
.badge-primary { background-color: #007bff; color: white; }
.badge-secondary { background-color: #6c757d; color: white; }
.badge-success { background-color: #28a745; color: white; }
.badge-warning { background-color: #ffc107; color: #212529; }
.badge-danger { background-color: #dc3545; color: white; }
.text-info { color: #17a2b8 !important; }
.text-success { color: #28a745 !important; }
.text-warning { color: #ffc107 !important; }
.text-danger { color: #dc3545 !important; }
.text-muted { color: #6c757d !important; }
</style>



