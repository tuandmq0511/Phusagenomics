@php
    $coreScript = [
        'backend/js/plugins/toastr/toastr.min.js',
        'frontend/resources/plugins/wow/dist/wow.min.js',
        'frontend/resources/uikit/js/uikit.min.js',
        'frontend/resources/uikit/js/components/sticky.min.js',
        'frontend/resources/uikit/js/components/lightbox.min.js',
        'frontend/core/plugins/jquery-nice-select-1.1.0/js/jquery.nice-select.min.js',
        'frontend/resources/function.js'
    ];
    if(isset($config['js'])){
        foreach($config['js'] as $key => $val){
            array_push($coreScript, $val);
        }
    }
@endphp
@if(isset($config['externalJs']))
    @foreach ($config['externalJs'] as $item)
        <script src="{{ $item }}"></script>
    @endforeach
@endif
@foreach ($coreScript as $item)
    <script src="{{ asset($item) }}"></script>
@endforeach


<!-- jQuery CDN -->
<script src="https://phusagenomics.com/fe/js/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lodash.js/4.17.4/lodash.min.js"></script>
<script src="https://ajax.aspnetcdn.com/ajax/jquery.validate/1.11.1/jquery.validate.min.js"></script>
<!-- Bootstrap js -->
<script src="https://phusagenomics.com/fe/js/bootstrap/bootstrap.bundle.min.js"></script>

<!-- Owl Carousel js -->
<link href="https://phusagenomics.com/fe/css/owl.carousel/owl.carousel.min.css" rel="stylesheet" />
<script src="https://phusagenomics.com/fe/js/owl.carousel/owl.carousel.min.js"></script>

<!-- Custom js -->
<script src="https://phusagenomics.com/fe/js/script.js?v=1.0"></script>


    {{-- <script type="application/json"
        data-drupal-selector="drupal-settings-json">{"path":{"baseUrl":"\/","pathPrefix":"vi\/","currentPath":"node\/7448","currentPathIsAdmin":false,"isFront":true,"currentLanguage":"vi"},"pluralDelimiter":"\u0003","suppressDeprecationErrors":true,"ajaxPageState":{"libraries":"eJxlkGtywyAMhC-Ew5EYGWRbDSAGibq5fZXaeUz6h5E-pGVZSEkZ6s3DWVyWzlXdjKrYA_40FkxhoWyt-BUrdsguXjGRcg8QI_dEXP2zOhSwJpe2NQylTEooHr7gJ0QuBWoStzKvGQNUyDelaNIfwBWsI1CBFcNomSH5xm00JxwJcijmAEKmehX_H110w4JOhIMu8Ni8iWLxMwi6b8Jd_N95KZxGPlGgulAlxSCxc87HyPSg00HdzrJ5qGZP7ctHOzOraIf20U51lBm7abShx91iCU2wo7CZfBI5yjXzDHmyqBpXfGJ7hyLXs-PdJqDzEDzdyDaWJZ9ykqm8W5UCXe-JHutBxvx4R_Rmka0v3izyaTNn9-KFTTJep0zzG9qp2ceM_QLw4-X_","theme":"wosh_sub","theme_token":null},"ajaxTrustedUrl":{"\/vi\/trang-chu":true},"google_analytics":{"account":"G-P5YRF037JY","trackOutbound":true,"trackMailto":true,"trackDownload":true,"trackDownloadExtensions":"7z|aac|arc|arj|asf|asx|avi|bin|csv|doc(x|m)?|dot(x|m)?|exe|flv|gif|gz|gzip|hqx|jar|jpe?g|js|mp(2|3|4|e?g)|mov(ie)?|msi|msp|pdf|phps|png|ppt(x|m)?|pot(x|m)?|pps(x|m)?|ppam|sld(x|m)?|thmx|qtm?|ra(m|r)?|sea|sit|tar|tgz|torrent|txt|wav|wma|wmv|wpd|xls(x|m|b)?|xlt(x|m)|xlam|xml|z|zip"},"ckeditorAccordion":{"accordionStyle":{"collapseAll":null,"keepRowsOpen":null,"animateAccordionOpenAndClose":1,"openTabsWithHash":1}},"user":{"role":[],"uid":0,"permissionsHash":"b4bcfb9cf80df7e81f93e9691945bbb0f01bd7821eeb476d2e1930bb90e79d2e"},"views":{"ajax_path":"\/vi\/views\/ajax","ajaxViews":{"views_dom_id:f8fc28bda10cd4fb0522cf06aaf128c30581d4a9a78257e0ff380eea8c08edd3":{"view_name":"search_api_result","view_display_id":"block_1","view_args":"","view_path":"\/node\/7448","view_base_path":"tim-kiem","view_dom_id":"f8fc28bda10cd4fb0522cf06aaf128c30581d4a9a78257e0ff380eea8c08edd3","pager_element":0}}}}</script> --}}
    {{-- <script
        src="https://dhgpharma.com.vn/sites/default/files/js/js_4y7wDBe-CRbYu-o0ziAtq1_23IY9R9G-xptVx5WNiyw.js?scope=footer&amp;delta=0&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8"></script> --}}
    {{-- <script src="https://static.addtoany.com/menu/page.js" async></script> --}}
    {{-- <script
        src="https://dhgpharma.com.vn/sites/default/files/js/js_w404tNc6ntWS8LHcF7akuHpvMFg5w8B1t8p0T0LcE38.js?scope=footer&amp;delta=2&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8"></script> --}}
    {{-- <script src="https://dhgpharma.com.vn//modules/contrib/ckeditor_accordion/js/accordion.frontend.min.js?spp7u0"></script> --}}
    {{-- <script
        src="https://dhgpharma.com.vn/sites/default/files/js/js_f9u9omRarFAzcXCIRdeFC5-29H42hRbD8hJBrFcpCFA.js?scope=footer&amp;delta=4&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8"></script> --}}

    <div class="menu-overlay"></div>