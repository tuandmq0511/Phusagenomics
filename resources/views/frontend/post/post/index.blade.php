@extends('frontend.homepage.layout')
@section('content')

<div class="post-detail">
    @if(!empty($postCatalogue->image))
    <span class="image img-cover"><img src="{{ image($postCatalogue->image) }}" alt=""></span>
    @endif
    @include('frontend.component.breadcrumb', ['model' => $postCatalogue, 'breadcrumb' => $breadcrumb])
    <div class="uk-container uk-container-center">
        <div class="uk-grid uk-grid-medium">
            <div class="uk-width-large-3-4">
                <div class="detail-wrapper">
                    <h1 class="post-title">{{ $post->name }}</h1>
                    @php
                        // Nếu không có ảnh đại diện, dùng logo thay vì để trống
                        $postImage = !empty($post->image) ? image($post->image) : image('');
                    @endphp
                    @if($productUrl)
                    <a href="{{ $productUrl }}" class="post-image-link">
                        <img src="{{ $postImage }}" alt="{{ $post->name }}" class="post-main-image">
                    </a>
                    @else
                    <img src="{{ $postImage }}" alt="{{ $post->name }}" class="post-main-image">
                    @endif
                    <div class="description">
                        {!! $post->description !!}
                    </div>
                    @if($productUrl)
                    @php
                        // Đếm số chữ trong nội dung (loại bỏ HTML tags)
                        $contentText = strip_tags($post->content);
                        $contentLength = mb_strlen($contentText);
                        
                        // Xác định số nút cần hiển thị
                        $buttonCount = 0;
                        $buttonLevel = 1;
                        if($contentLength >= 500 && $contentLength < 1000) {
                            $buttonCount = 1;
                            $buttonLevel = 1;
                        } elseif($contentLength >= 1000 && $contentLength < 2000) {
                            $buttonCount = 2;
                            $buttonLevel = 2;
                        } elseif($contentLength >= 2000) {
                            $buttonCount = 3;
                            $buttonLevel = 3;
                        }
                    @endphp
                    <div class="content" main-content data-content-length="{{ $contentLength }}" data-button-count="{{ $buttonCount }}" data-button-level="{{ $buttonLevel }}">
                        {!! $post->content !!}
                    </div>
                    @else
                    <div class="content" main-content>
                        {!! $post->content !!}
                    </div>
                    @endif
                </div>
            </div>
            <div class="uk-width-large-1-4">
                @include('frontend.component.post-aside')
            </div>
        </div>
    </div>
</div>

@if($productUrl)
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Làm tất cả hình ảnh trong content clickable
    const contentImages = document.querySelectorAll('.detail-wrapper .content img');
    contentImages.forEach(function(img) {
        img.style.cursor = 'pointer';
        img.addEventListener('click', function() {
            window.location.href = '{{ $productUrl }}';
        });
    });
    
    // Chèn nút "Mua ngay" vào nội dung dựa trên độ dài
    const contentElement = document.querySelector('.detail-wrapper .content[main-content]');
    if(contentElement) {
        const buttonCount = parseInt(contentElement.getAttribute('data-button-count')) || 0;
        const buttonLevel = parseInt(contentElement.getAttribute('data-button-level')) || 1;
        
        if(buttonCount > 0) {
            // Lấy tất cả các phần tử con (p, div, h1-h6, etc.)
            const children = Array.from(contentElement.children);
            
            if(children.length > 0) {
                // Tính số phần tử giữa mỗi nút
                const totalParts = buttonCount + 1; // Số phần nội dung + số nút
                const elementsPerSection = Math.ceil(children.length / totalParts);
                
                // Tạo nút HTML
                const buyNowText = <?php echo json_encode(__('messages.product_detail.buy_now')); ?>;
                const createButton = function(level) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'post-buy-now-wrapper post-buy-now-level-' + level;
                    wrapper.innerHTML = '<a href="{{ $productUrl }}" class="btn-buy-now btn-buy-now-level-' + level + '"><i class="fi-rs-shopping-cart"></i> ' + buyNowText + '</a>';
                    return wrapper;
                };
                
                // Chèn nút sau mỗi N phần tử
                for(let i = 1; i <= buttonCount; i++) {
                    const insertIndex = i * elementsPerSection;
                    if(insertIndex < children.length) {
                        const button = createButton(buttonLevel);
                        children[insertIndex - 1].insertAdjacentElement('afterend', button);
                    }
                }
            }
        }
    }
});
</script>
@endif

@endsection

