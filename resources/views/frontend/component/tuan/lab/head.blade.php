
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
        'frontend/css/font-override.css', // Font override styles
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

{{-- <link rel="stylesheet" media="all"
    href="https://dhgpharma.com.vn/sites/default/files/css/css_L6RkRNUm7lt1HX8FwKxgnDtlXzgFzPyih8jbldVHK1k.css?delta=0&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}
{{-- <link rel="stylesheet" media="all" href="https://fonts.googleapis.com/css?family=Poppins:400,100,300,700,900" /> --}}
{{-- <link rel="stylesheet" media="all"
    href="https://dhgpharma.com.vn/sites/default/files/css/css_wUJRlxl41xgY422P_wi5HtNhYEFy8InUIPClVK_e70I.css?delta=2&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}
{{-- <link rel="stylesheet" media="all"
    href="https://cdn-uicons.flaticon.com/uicons-regular-straight/css/uicons-regular-straight.css" /> --}}
{{-- <link rel="stylesheet" media="all"
    href="https://dhgpharma.com.vn/sites/default/files/css/css_8DwZh4mdJCPaywVIB__E-ROmiX_7lGoWOJbJg37B-yY.css?delta=4&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8" /> --}}
