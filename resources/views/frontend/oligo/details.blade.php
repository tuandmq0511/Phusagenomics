@extends('frontend.homepage.layout')
@section('content')
<div class="oligo-details-page" main-content>
    <div class="page-breadcrumb background">      
        <div class="uk-container uk-container-center">
            <ul class="uk-list uk-clearfix">
                <li><a href="/"><i class="fi-rs-home mr5"></i>{{ __('messages.cart.homepage') }}</a></li>
                <li><a href="{{ route('cart.checkout') }}">{{ __('messages.meta.cart_page') }}</a></li>
                <li>{{ __('messages.order_detail.oligo_detail_short') }}</li>
            </ul>
        </div>
    </div>
    
    <div class="uk-container uk-container-center">
        <div class="oligo-details-container">
            <div class="panel-head">
                <h2 class="cart-heading"><span>Chi tiết sản phẩm Premium Oligo</span></h2>
            </div>
            
            <div class="panel-body">
                @if(isset($oligoSequence))
                    <div class="oligo-info">
                        <div class="uk-grid uk-grid-medium">
                            <div class="uk-width-large-1-3">
                                <div class="oligo-image">
                                    <img src="/frontend/resources/img/placeholder.jpg" alt="Premium Oligo" class="img-responsive">
                                </div>
                            </div>
                            <div class="uk-width-large-2-3">
                                <div class="oligo-details-info">
                                    <h3 class="product-title">Premium Oligo</h3>
                                    <div class="oligo-specs">
                                        <table class="specs-table">
                                            <tr>
                                                <td><strong>Mã trình tự:</strong></td>
                                                <td>{{ $oligoSequence->name }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Chuỗi trình tự:</strong></td>
                                                <td><code>{{ $oligoSequence->sequence }}</code></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Độ dài:</strong></td>
                                                <td>{{ $oligoSequence->length }} base</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Loại Oligo:</strong></td>
                                                <td>{{ $oligoSequence->oligo_type }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Dạng Oligo:</strong></td>
                                                <td>{{ ucfirst($oligoSequence->oligo_form) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="alert alert-danger">
                        Không tìm thấy thông tin oligo
                    </div>
                @endif
            </div>
            
            <div class="panel-foot">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <a href="{{ route('cart.checkout') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Quay lại giỏ hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.oligo-details-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 100vh;
}

.oligo-details-container {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
}

.panel-head {
    background: #007bff;
    color: white;
    padding: 20px;
}

.cart-heading {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
}

.panel-body {
    padding: 30px;
}

.oligo-info {
    margin-bottom: 30px;
}

.product-title {
    font-size: 28px;
    color: #333;
    margin-bottom: 20px;
    font-weight: 600;
}

.oligo-image {
    text-align: center;
    padding: 20px;
}

.oligo-image img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}

.oligo-details-info {
    padding: 0 20px;
}

.specs-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.specs-table td {
    padding: 8px 0;
    border-bottom: 1px solid #eee;
}

.specs-table td:first-child {
    width: 150px;
    font-weight: 500;
}

.specs-table code {
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-family: 'Courier New', monospace;
    font-size: 14px;
    color: #e83e8c;
}

.btn {
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    color: white;
}
</style>
@endsection 
@section('content')
<div class="oligo-details-page" main-content>
    <div class="page-breadcrumb background">      
        <div class="uk-container uk-container-center">
            <ul class="uk-list uk-clearfix">
                <li><a href="/"><i class="fi-rs-home mr5"></i>{{ __('messages.cart.homepage') }}</a></li>
                <li><a href="{{ route('cart.checkout') }}">{{ __('messages.meta.cart_page') }}</a></li>
                <li>{{ __('messages.order_detail.oligo_detail_short') }}</li>
            </ul>
        </div>
    </div>
    
    <div class="uk-container uk-container-center">
        <div class="oligo-details-container">
            <div class="panel-head">
                <h2 class="cart-heading"><span>Chi tiết sản phẩm Premium Oligo</span></h2>
            </div>
            
            <div class="panel-body">
                @if(isset($oligoSequence))
                    <div class="oligo-info">
                        <div class="uk-grid uk-grid-medium">
                            <div class="uk-width-large-1-3">
                                <div class="oligo-image">
                                    <img src="/frontend/resources/img/placeholder.jpg" alt="Premium Oligo" class="img-responsive">
                                </div>
                            </div>
                            <div class="uk-width-large-2-3">
                                <div class="oligo-details-info">
                                    <h3 class="product-title">Premium Oligo</h3>
                                    <div class="oligo-specs">
                                        <table class="specs-table">
                                            <tr>
                                                <td><strong>Mã trình tự:</strong></td>
                                                <td>{{ $oligoSequence->name }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Chuỗi trình tự:</strong></td>
                                                <td><code>{{ $oligoSequence->sequence }}</code></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Độ dài:</strong></td>
                                                <td>{{ $oligoSequence->length }} base</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Loại Oligo:</strong></td>
                                                <td>{{ $oligoSequence->oligo_type }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Dạng Oligo:</strong></td>
                                                <td>{{ ucfirst($oligoSequence->oligo_form) }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="alert alert-danger">
                        Không tìm thấy thông tin oligo
                    </div>
                @endif
            </div>
            
            <div class="panel-foot">
                <div class="uk-flex uk-flex-middle uk-flex-space-between">
                    <a href="{{ route('cart.checkout') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Quay lại giỏ hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.oligo-details-page {
    padding: 40px 0;
    background: #f8f9fa;
    min-height: 100vh;
}

.oligo-details-container {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
}

.panel-head {
    background: #007bff;
    color: white;
    padding: 20px;
}

.cart-heading {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
}

.panel-body {
    padding: 30px;
}

.oligo-info {
    margin-bottom: 30px;
}

.product-title {
    font-size: 28px;
    color: #333;
    margin-bottom: 20px;
    font-weight: 600;
}

.oligo-image {
    text-align: center;
    padding: 20px;
}

.oligo-image img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}

.oligo-details-info {
    padding: 0 20px;
}

.specs-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.specs-table td {
    padding: 8px 0;
    border-bottom: 1px solid #eee;
}

.specs-table td:first-child {
    width: 150px;
    font-weight: 500;
}

.specs-table code {
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-family: 'Courier New', monospace;
    font-size: 14px;
    color: #e83e8c;
}

.btn {
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    color: white;
}
</style>
@endsection 
 