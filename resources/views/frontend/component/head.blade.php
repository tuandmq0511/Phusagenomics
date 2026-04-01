@php
    $seo = $seo ?? [];
    $seo['meta_title'] = $seo['meta_title'] ?? '';
    $seo['meta_description'] = $seo['meta_description'] ?? '';
    $seo['meta_keyword'] = $seo['meta_keyword'] ?? '';
    $seo['meta_image'] = $seo['meta_image'] ?? '';
    $seo['canonical'] = $seo['canonical'] ?? '';
@endphp
<base href="{{ config('app.url') }}" />
<meta http-equiv="content-type" content="text/html; charset=utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0,maximum-scale=1,user-scalable=0">
<!-- <meta name="viewport" content="width=device-width, initial-scale=1.0"> -->
<meta name="robots" content="index,follow"/>
<meta name="author" content="{{ $system['homepage_company'] ?? '' }}"/>
<meta name="copyright" content="{{ $system['homepage_company'] ?? '' }}" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="customer-authenticated" content="{{ auth()->guard('customer')->check() ? 'true' : 'false' }}">
<meta http-equiv="refresh" content="1800" />
<link rel="icon" href="{{ $system['homepage_favicon'] ?? '' }}" type="image/png" sizes="30x30">
<!-- GOOGLE -->
<title>@yield('title', $seo['meta_title'] ?? ($system['homepage_company'] ?? 'Phusa Genomics'))</title>
<meta name="description"  content="{{ $seo['meta_description'] ?? '' }}" />
<meta name="keyword"  content="{{ $seo['meta_keyword'] ?? '' }}" />
<link rel="canonical" href="{{ $seo['canonical'] ?? '' }}" />		
<meta property="og:locale" content="vi_VN" />
<!-- for Facebook -->
<meta property="og:title" content="{{ $seo['meta_title'] }}" />
<meta property="og:type" content="website" />
<meta property="og:image" content="{{ $seo['meta_image'] }}" />
<meta property="og:url" content="{{ $seo['canonical'] }}" />		
<meta property="og:description" content="{{ $seo['meta_description'] }}" />
<meta property="og:site_name" content="" />
<meta property="fb:admins" content=""/>
<meta property="fb:app_id" content="" />
<meta name="twitter:card" content="summary" />
<meta name="twitter:title" content="{{ $seo['meta_title'] }}" />
<meta name="twitter:description" content="{{ $seo['meta_description'] }}" />
<meta name="twitter:image" content="{{ $seo['meta_image'] }}" />

 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
 <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Instrument+Sans:700,600,400">
 <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,300;8..144,400;8..144,500;8..144,600;8..144,700&display=swap">

<link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
<!-- <link href="backend/css/bootstrap.min.css" rel="stylesheet"> -->
@php
    $coreCss = [
        'backend/css/plugins/toastr/toastr.min.css',
        'frontend/resources/fonts/font-awesome-4.7.0/css/font-awesome.min.css',
        'frontend/resources/uikit/css/uikit.modify.css',
        'frontend/resources/library/css/library.css',
        'frontend/resources/plugins/wow/css/libs/animate.css',
        'frontend/core/plugins/jquery-nice-select-1.1.0/css/nice-select.css',
        'frontend/resources/style.css?v=' . config('app.version'),
        'frontend/css/slide-dimensions.css',
        'frontend/css/slide-video.css',
        'frontend/css/phusa-header.css?v=' . config('app.version'), // Phusa header styles
        'frontend/css/phusa-hero.css?v=' . config('app.version'), // Phusa hero section styles
        'frontend/css/phusa-common.css?v=' . config('app.version'), // Phusa common styles (shared background, etc.)
        'frontend/css/font-override.css?v=' . config('app.version'), // Font override styles
        'frontend/css/responsive.css?v=' . config('app.version'), // Responsive styles
    ];
    if(isset($config['css'])){
        foreach($config['css'] as $key => $val){
            array_push($coreCss, $val);
        }
    }
@endphp
@foreach ($coreCss as $item)
    <link rel="stylesheet" href="{{ asset($item) }}">
@endforeach
<script src="{{ asset('frontend/resources/library/js/jquery.js') }}"></script>

@yield('css')


{{-- Tuan --}}
{{-- <link rel="stylesheet" media="all" href="https://fonts.googleapis.com/css?family=Poppins:400,100,300,700,900" />
{{-- <link rel="stylesheet" media="all" href="https://dhgpharma.com.vn/sites/default/files/css/css_wUJRlxl41xgY422P_wi5HtNhYEFy8InUIPClVK_e70I.css?delta=2&language=vi&theme=wosh_sub&include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}
{{-- <link rel="stylesheet" media="all" href="https://cdn-uicons.flaticon.com/uicons-regular-straight/css/uicons-regular-straight.css" /> --}}
{{-- <link rel="stylesheet" media="all" href="https://dhgpharma.com.vn/sites/default/files/css/css_8DwZh4mdJCPaywVIB__E-ROmiX_7lGoWOJbJg37B-yY.css?delta=4&language=vi&theme=wosh_sub&include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}


{{-- <link rel="stylesheet" media="all"
        href="https://dhgpharma.com.vn/sites/default/files/css/css_L6RkRNUm7lt1HX8FwKxgnDtlXzgFzPyih8jbldVHK1k.css?delta=0&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}
    {{-- <link rel="stylesheet" media="all" href="https://fonts.googleapis.com/css?family=Poppins:400,100,300,700,900" /> --}}
    {{-- <link rel="stylesheet" media="all"
        href="https://dhgpharma.com.vn/sites/default/files/css/css_wUJRlxl41xgY422P_wi5HtNhYEFy8InUIPClVK_e70I.css?delta=2&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}
    {{-- <link rel="stylesheet" media="all"
        href="https://cdn-uicons.flaticon.com/uicons-regular-straight/css/uicons-regular-straight.css" /> --}}
    {{-- <link rel="stylesheet" media="all" href="https://dhgpharma.com.vn/sites/default/files/css/css_8DwZh4mdJCPaywVIB__E-ROmiX_7lGoWOJbJg37B-yY.css?delta=4&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}


     <style>
        .owl-dots {
            /* ẩn ....    @include('frontend.homepage.carousel')*/
            display: none;
        }

        .layout-wrap {
            overflow: visible !important;
        }

        .sub-arrow {
            display: none !important;
        }

        .footer-contact p {
            color: #111111;
        }

        /* Sticky Footer Layout */
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
        }
        
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .main-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .footer-wrapper {
            margin-top: auto;
        }
        
        /* Ensure content takes full height when needed */
        .main-content {
            min-height: 60vh;
        }
    </style>