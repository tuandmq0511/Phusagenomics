@php
    $slideKeyword = App\Enums\SlideEnum::MAIN;
    $slideKey = $slideKeyword->value;
    $slideBlock = $slides[$slideKey] ?? null;
@endphp
@if(!empty($slideBlock['item']) && is_array($slideBlock['item']))
@php
    $slideSettings = $slideBlock['setting'] ?? [];
    $slideWidth = isset($slideSettings['width']) ? $slideSettings['width'] . 'px' : '100%';
    $slideHeight = isset($slideSettings['height']) ? $slideSettings['height'] . 'px' : 'auto';
@endphp
<div class="panel-slide page-setup" data-setting="{{ json_encode($slideSettings) }}" style="width: {{ $slideWidth }}; height: {{ $slideHeight }}; max-width: 100%;">
    <div class="swiper-container" style="width: 100%; height: 100%;">
        @if(isset($slideBlock['setting']['arrow']) && $slideBlock['setting']['arrow'] === 'accept')
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        @endif
        <div class="swiper-wrapper">
            @foreach($slideBlock['item'] as $key => $val )
                <div class="swiper-slide">
                    @php
                        $itemType = $val['type'] ?? 'image';
                        $itemMediaRaw = $val['media'] ?? $val['image'] ?? '';
                        $itemMedia = !empty($itemMediaRaw) ? image($itemMediaRaw) : '';
                        $itemLink = $val['canonical'] ?? '#';
                        $itemTarget = isset($val['window']) && $val['window'] === '_blank' ? '_blank' : '_self';
                        $itemAlt = $val['alt'] ?? $val['name'] ?? '';
                        $itemPoster = !empty($val['poster']) ? image($val['poster']) : '';
                    @endphp
                    
                    @if($itemType === 'video')
                        <div class="slide-item video-slide">
                            <video class="video-player" controls poster="{{ $itemPoster }}">
                                <source src="{{ $itemMediaRaw }}" type="video/mp4">
                                <source src="{{ $itemMediaRaw }}" type="video/webm">
                                <source src="{{ $itemMediaRaw }}" type="video/ogg">
                                Trình duyệt của bạn không hỗ trợ video.
                            </video>
                            @if(!empty($itemLink) && $itemLink !== '#')
                                <a href="{{ $itemLink }}" target="{{ $itemTarget }}" class="video-link-overlay"></a>
                            @endif
                        </div>
                    @else
                        <a href="{{ $itemLink }}" target="{{ $itemTarget }}" class="slide-item">
                            <span class="image img-cover">
                                <img src="{{ $itemMedia }}" alt="{{ $itemAlt }}">
                            </span>
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
        
        @if(isset($slideBlock['setting']['navigate']) && $slideBlock['setting']['navigate'] === 'dots')
            <div class="swiper-pagination"></div>
        @endif
    </div>
</div>
@endif