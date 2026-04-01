@extends('backend.dashboard.layout')

@section('title', 'Chi tiết giỏ hàng Oligo')

@section('content')
<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4">Chi tiết giỏ hàng Oligo</h2>
            <div id="oligo-cart-content">
                @if(isset($error))
                    <div class="alert alert-danger">
                        {{ $error }}
                    </div>
                @elseif(empty($oligoProducts))
                    <p>Không có sản phẩm oligo nào trong giỏ hàng.</p>
                @else
                    <div class="products-list">
                        @foreach($oligoProducts as $productIndex => $product)
                            <div class="product-item" style="border: 1px solid #ddd; margin: 10px 0; padding: 15px; border-radius: 5px;">
                                <div class="product-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                    <h3 style="margin: 0; color: #333;">{{ $product['name'] }} ({{ implode(', ', $product['oligo_forms']) }})</h3>
                                    <div class="product-actions">
                                        <button class="btn btn-sm btn-info toggle-sequences-btn" data-product-index="{{ $productIndex }}">
                                            <i class="fas fa-eye"></i> Xem chi tiết
                                        </button>
                                    </div>
                                </div>
                                <div class="product-summary" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <span class="badge badge-primary">Số lượng oligo: {{ $product['oligo_count'] }}</span>
                                    </div>
                                    <div class="product-price" style="font-weight: bold; color: #dc3545;">
                                        {{ number_format($product['total_price']) }}₫
                                    </div>
                                </div>
                                <div id="sequences_{{ $productIndex }}" class="sequences-detail" style="display: none; margin-top: 15px;">
                                    @include('frontend.oligo.partials.sequences-table', ['sequences' => $product['oligo_sequences'], 'productType' => $product['product_type']])
                                </div>
                            </div>
                        @endforeach
                    </div>
                    
                    <div class="cart-summary mt-4" style="border-top: 2px solid #ddd; padding-top: 15px;">
                        <div class="row">
                            <div class="col-md-6">
                                <h4>Tổng tiền: <span style="color: #dc3545; font-weight: bold;">{{ number_format($totalAmount) }}₫</span></h4>
                            </div>
                            <div class="col-md-6 text-right">
                                <a href="{{ route('cart.checkout') }}" class="btn btn-primary">
                                    <i class="fas fa-shopping-cart"></i> Xem giỏ hàng đầy đủ
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection


<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners to all toggle buttons
    document.querySelectorAll('.toggle-sequences-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            const productIndex = this.getAttribute('data-product-index');
            const sequencesDiv = document.getElementById('sequences_' + productIndex);
            if (sequencesDiv.style.display === 'none' || sequencesDiv.style.display === '') {
                sequencesDiv.style.display = 'block';
                this.innerHTML = '<i class="fas fa-eye-slash"></i> Ẩn chi tiết';
            } else {
                sequencesDiv.style.display = 'none';
                this.innerHTML = '<i class="fas fa-eye"></i> Xem chi tiết';
            }
        });
    });
});
</script>