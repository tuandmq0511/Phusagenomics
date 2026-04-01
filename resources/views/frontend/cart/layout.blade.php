<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-PHWVB3KB');</script>
<!-- End Google Tag Manager -->
        @include('frontend.component.head')

        
    </head>
    <body>

       

    <!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PHWVB3KB"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
        @include('frontend.component.phusa.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general')])

        {{-- OLD HEADERS - REMOVED FOR CONSISTENCY --}}
        {{-- @include('frontend.component.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general')]) --}}
        {{-- @include('frontend.component.tuan.header', ['system' => $system ?? config('apps.general')]) --}}

        <main class="main-wrapper">
            @yield('content')
        </main>

        <footer class="footer-wrapper">
            @include('frontend.component.phusa.footer', [
                'system' => $system ?? config('apps.general'),
                'menu' => $menu ?? []
            ])
        </footer>
        @include('frontend.component.script')
        <script src="{{ asset('backend/library/location.js') }}"></script>
        
        <!-- Select2 CSS and JS -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        
        {{-- @include('frontend.component.popup') --}}
    </body>
</html> 