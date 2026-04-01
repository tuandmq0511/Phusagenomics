@php
    $coreScript = [
        'backend/js/plugins/toastr/toastr.min.js',
        'frontend/resources/plugins/wow/dist/wow.min.js',
        'frontend/resources/uikit/js/uikit.min.js',
        'frontend/resources/uikit/js/components/sticky.min.js',
        'frontend/resources/uikit/js/components/lightbox.min.js',
        'frontend/core/plugins/jquery-nice-select-1.1.0/js/jquery.nice-select.min.js',
        'frontend/resources/function.js',
        'frontend/core/library/cart.js',
        'frontend/js/phusa-header.js?v=' . config('app.version'), // Phusa header scripts
        'frontend/js/phusa-hero.js?v=' . config('app.version') // Phusa hero section scripts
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

<script>
window.phusaCartI18n = {
    systemTitle: @json(__('messages.cart.system_title')),
    securityError: @json(__('messages.cart.security_error')),
    selectAtLeastOneAttribute: @json(__('messages.cart.select_at_least_one_attribute')),
    invalidProductDataTitle: @json(__('messages.cart.invalid_product_data_title')),
    addedWithVariants: @json(__('messages.cart.added_with_variants')),
    addedToCart: @json(__('messages.cart.added_to_cart')),
    addToCartProblem: @json(__('messages.cart.add_to_cart_problem')),
    sessionExpiredReload: @json(__('messages.cart.session_expired_reload')),
    addToCartError: @json(__('messages.cart.add_to_cart_error')),
    invalidQuantity: @json(__('messages.cart.invalid_quantity')),
    updateCartError: @json(__('messages.cart.update_cart_error')),
    deleteProductError: @json(__('messages.cart.delete_product_error')),
    requiredFields: @json(__('messages.cart.required_fields')),
    confirmCheckoutOrder: @json(__('messages.cart.confirm_checkout_order')),
    processing: @json(__('messages.cart.processing')),
    variantMissingIdentity: @json(__('messages.cart.variant_missing_identity')),
    variantMissingPrice: @json(__('messages.cart.variant_missing_price')),
    variantMissingCode: @json(__('messages.cart.variant_missing_code')),
    calculateByShippingAddress: @json(__('messages.cart.calculate_by_shipping_address')),
};
</script>



<script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>

<div id="fb-root"></div>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/vi_VN/sdk.js#xfbml=1&version=v17.0&appId=103609027035330&autoLogAppEvents=1" nonce="E1aWx0Pa"></script>




    <!-- Additional Libraries (jQuery already loaded in head) -->
    {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script> --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lodash.js/4.17.21/lodash.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
    <!-- Bootstrap js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Owl Carousel -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

    <!-- Custom js -->
    {{-- <script src="https://phusagenomics.com/fe/js/script.js?v=1.0"></script> --}}


    {{-- Tuan 13/4 --}}
    {{-- <script src="https://dhgpharma.com.vn/sites/default/files/js/js_4y7wDBe-CRbYu-o0ziAtq1_23IY9R9G-xptVx5WNiyw.js?scope=footer&delta=0&language=vi&theme=wosh_sub&include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8"></script> --}}
{{-- <script src="https://static.addtoany.com/menu/page.js" async></script> --}}
{{-- <script src="https://dhgpharma.com.vn/sites/default/files/js/js_w404tNc6ntWS8LHcF7akuHpvMFg5w8B1t8p0T0LcE38.js?scope=footer&amp;delta=2&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8"></script> --}}
{{-- <script src="https://dhgpharma.com.vn/modules/contrib/ckeditor_accordion/js/accordion.frontend.min.js?spp7u0"></script> --}}
{{-- <script src="https://dhgpharma.com.vn/sites/default/files/js/js_f9u9omRarFAzcXCIRdeFC5-29H42hRbD8hJBrFcpCFA.js?scope=footer&amp;delta=4&amp;language=vi&amp;theme=wosh_sub&amp;include=eJxlUu2SwyAIfCFTH8khShKuKo7gpX37s9XeR--PAwssy44QgjLku4UZXLbKWc3OvEd0kCHelbzYd8AIe4LoEgYCFylfxf6HLnpgQiN3UUx2BUFzshx2ZVbRCuUtXXJLK9aFcmk6aluXs8CJwmkOE2fynGVkfMbFQ-UmGAciR9u2OJshUwLtI7MWKYmvHOMP-ySSBFUT5jbzPfIKnZtT4YyvNidtfbD46xJp_QWdVLrwP9hkEL13M3bjr90Y5erAe66ha7Lf0bAdczCfhKfY53tJHNo85ElYYMfl6EY8AvPQ6vp1O7pWIkOwhUsrJhy7a0qRlFAsfMDN9SMS5CCD3VHeKJOiG1aMbcsLXaZBK6pidXgrLBjcRrGn_SdgxgrRiLDTDcbSL3U05f8"></script> --}}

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
    
    <!-- PHUSA Admin Chat Widget -->
    @include('frontend.component.admin-chat-widget')

    <!-- PO Code Edit Functionality -->
    <script>
        // Simple PO Code validation - Allow any input
        function validatePOCode(input) {
            // Any input is valid - no validation needed
            return true;
        }
        
        function confirmPOCode(button) {
            const input = button.closest('.po-code-input-group').querySelector('.po-code-input');
            const poCode = input.value.trim();
            
            // Get rowId for unique storage (this is the cart item identifier)
            const cartItem = input.closest('.cart-item');
            const rowId = cartItem.querySelector('.rowId') ? cartItem.querySelector('.rowId').value : 'default';
            const sessionKey = `po_code_${rowId}`;
            
            // Save PO code to input field (for form submission)
            input.value = poCode;
            
            // Save to localStorage for persistence
            localStorage.setItem(sessionKey, poCode);
            
            // Save to global object for form submission
            if (!window.confirmedPOCodes) {
                window.confirmedPOCodes = {};
            }
            window.confirmedPOCodes[rowId] = poCode;
            
            // Apply confirmed styling
            input.style.borderColor = '#28a745';
            input.style.backgroundColor = '#f0fff4';
            input.style.padding = '8px 30px 8px 12px'; // Add space for checkmark
            // Completely disable input after confirmation
            input.readOnly = true;
            input.disabled = true;
            input.style.cursor = 'not-allowed';
            input.style.pointerEvents = 'none';
            
            // Add checkmark icon inside input field
            const inputContainer = input.closest('.po-code-input-group');
            inputContainer.style.position = 'relative';
            
            // Remove existing checkmark
            const existingCheckmark = inputContainer.querySelector('.fa-check');
            if (existingCheckmark) {
                existingCheckmark.remove();
            }
            
            // Create wrapper div for input with checkmark
            const inputWrapper = document.createElement('div');
            inputWrapper.style.cssText = 'position: relative; display: inline-block;';
            
            // Move input into wrapper
            input.parentNode.insertBefore(inputWrapper, input);
            inputWrapper.appendChild(input);
            
            // Add checkmark inside wrapper (appears inside input visually)
            const checkmarkIcon = document.createElement('i');
            checkmarkIcon.className = 'fa fa-check';
            checkmarkIcon.style.cssText = 'color: #28a745; position: absolute; right: 8px; top: 50%; transform: translateY(-50%); pointer-events: none; z-index: 10;';
            inputWrapper.appendChild(checkmarkIcon);
            
            // Disable confirm button and add edit button
            button.innerHTML = '<i class="fa fa-check"></i>';
            button.classList.remove('btn-success');
            button.classList.add('btn-secondary');
            button.style.setProperty('background-color', '#6c757d', 'important');
            button.style.setProperty('color', '#fff', 'important');
            button.style.opacity = '1';
            button.disabled = true;
            button.style.cursor = 'not-allowed';
            
            // Remove any existing edit button
            const existingEditBtn = inputContainer.querySelector('.po-code-edit');
            if (existingEditBtn) {
                existingEditBtn.remove();
            }
            
            console.log('PO Code confirmed:', poCode);
        }
        
        
        
        // Function to clear PO code from localStorage when cart item is removed
        function clearPOCodeFromStorage(rowId) {
            const productKey = `po_code_${rowId}`;
            localStorage.removeItem(productKey);
            
            // Also clear from global object
            if (window.confirmedPOCodes && window.confirmedPOCodes[rowId]) {
                delete window.confirmedPOCodes[rowId];
            }
            
            console.log('Cleared PO code from localStorage and global object for rowId:', rowId);
        }
        
        // Function to clear all PO codes (used when adding product to cart)
        function clearAllPOCodes() {
            try {
                // Xóa tất cả PO codes từ localStorage
                var keysToRemove = [];
                for (var i = 0; i < localStorage.length; i++) {
                    var key = localStorage.key(i);
                    if (key && key.startsWith('po_code_')) {
                        keysToRemove.push(key);
                    }
                }
                keysToRemove.forEach(function(key) {
                    localStorage.removeItem(key);
                    console.log('Removed PO code from localStorage:', key);
                });
                
                // Xóa tất cả PO codes từ global object
                if (window.confirmedPOCodes) {
                    window.confirmedPOCodes = {};
                    console.log('Cleared all PO codes from window.confirmedPOCodes');
                }
                
                console.log('All PO codes cleared successfully');
            } catch (e) {
                console.error('Error clearing PO codes:', e);
            }
        }
        
        // Gán hàm vào window để có thể truy cập từ mọi nơi
        window.clearAllPOCodes = clearAllPOCodes;
        
        // Initialize PO code inputs on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Clear all localStorage entries that contain XXX (preview codes)
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (key && key.startsWith('po_code_')) {
                    const value = localStorage.getItem(key);
                    if (value && value.includes('XXX')) {
                        localStorage.removeItem(key);
                        console.log('Cleared localStorage for XXX preview code:', key);
                    }
                }
            }
            
            const poInputs = document.querySelectorAll('.po-code-input');
            poInputs.forEach(function(input) {
                // Set default styling
                input.readOnly = false;
                input.disabled = false;
                input.style.backgroundColor = 'white';
                input.style.borderColor = '#007bff';
                input.style.cursor = 'text';
                input.style.pointerEvents = 'auto';
                
                // Set confirm button to enabled state by default
                const confirmBtn = input.nextElementSibling;
                if (confirmBtn && confirmBtn.classList.contains('po-code-confirm')) {
                    confirmBtn.classList.remove('btn-secondary');
                    confirmBtn.classList.add('btn-success');
                    confirmBtn.style.setProperty('background-color', '#28a745', 'important');
                    confirmBtn.style.setProperty('color', '#fff', 'important');
                    confirmBtn.style.opacity = '1';
                    confirmBtn.style.cursor = 'pointer';
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fa fa-check"></i>';
                }
                
                // Force clear input value if it contains XXX
                if (input.value && input.value.includes('XXX')) {
                    input.value = '';
                    console.log('Force cleared input value containing XXX');
                }
                
                // Get rowId and check for saved PO code
                const cartItem = input.closest('.cart-item');
                const rowId = cartItem.querySelector('.rowId') ? cartItem.querySelector('.rowId').value : 'default';
                const sessionKey = `po_code_${rowId}`;
                const savedPOCode = localStorage.getItem(sessionKey);
                
                if (savedPOCode && savedPOCode.trim() !== '') {
                    if (savedPOCode.includes('XXX')) {
                        // Clear localStorage if it contains XXX (preview code)
                        localStorage.removeItem(sessionKey);
                        console.log('Cleared localStorage for XXX preview code:', sessionKey);
                    } else {
                        // Restore saved PO code (only if it doesn't contain XXX)
                        input.value = savedPOCode;
                        input.placeholder = savedPOCode;
                        
                        // Apply confirmed styling
                        input.style.borderColor = '#28a745';
                        input.style.backgroundColor = '#f0fff4';
                        input.style.padding = '8px 30px 8px 12px'; // Add space for checkmark
                        input.readOnly = true;
                        input.disabled = true;
                        input.style.cursor = 'not-allowed';
                        input.style.pointerEvents = 'none';
                        
                        // Add checkmark
                        const inputContainer = input.closest('.po-code-input-group');
                        inputContainer.style.position = 'relative';
                        
                        // Create wrapper div for input with checkmark
                        const inputWrapper = document.createElement('div');
                        inputWrapper.style.cssText = 'position: relative; display: inline-block;';
                        
                        // Move input into wrapper
                        input.parentNode.insertBefore(inputWrapper, input);
                        inputWrapper.appendChild(input);
                        
                        // Add checkmark inside wrapper (appears inside input visually)
                        const checkmarkIcon = document.createElement('i');
                        checkmarkIcon.className = 'fa fa-check';
                        checkmarkIcon.style.cssText = 'color: #28a745; position: absolute; right: 8px; top: 50%; transform: translateY(-50%); pointer-events: none; z-index: 10;';
                        inputWrapper.appendChild(checkmarkIcon);
                        
                        // Disable confirm button
                        const confirmBtn = inputContainer.querySelector('.po-code-confirm');
                        if (confirmBtn) {
                            confirmBtn.innerHTML = '<i class="fa fa-check"></i>';
                            confirmBtn.classList.remove('btn-success');
                            confirmBtn.classList.add('btn-secondary');
                            confirmBtn.style.setProperty('background-color', '#6c757d', 'important');
                            confirmBtn.style.setProperty('color', '#fff', 'important');
                            confirmBtn.style.opacity = '1';
                            confirmBtn.disabled = true;
                            confirmBtn.style.cursor = 'not-allowed';
                        }
                    }
                } else {
                    // No saved PO code, use generated code as placeholder
                    const generatedCode = input.getAttribute('data-generated-code');
                    if (generatedCode) {
                        input.placeholder = generatedCode;
                    }
                }
                
                // Add Enter key listener for quick confirm
                input.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const confirmBtn = this.closest('.po-code-input-group').querySelector('.po-code-confirm');
                        if (confirmBtn && !confirmBtn.disabled) {
                            confirmPOCode(confirmBtn);
                        }
                    }
                });
                
            });
        });

        // Fix: Dọn sạch modal/backdrop/body khi trang bị khóa không thao tác được (search, sequence error, sau đăng nhập...)
        window.forceModalCleanup = function() {
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.querySelectorAll('.modal-backdrop').forEach(function(el) { el.remove(); });
            document.querySelectorAll('.modal.show').forEach(function(m) {
                m.classList.remove('show');
                m.style.display = 'none';
            });
            var searchModal = document.getElementById('searchModal');
            if (searchModal && searchModal.classList.contains('active')) {
                searchModal.classList.remove('active');
                searchModal.style.display = 'none';
            }
            var errModal = document.getElementById('sequence-error-modal');
            if (errModal && errModal.style.display === 'flex') {
                errModal.style.display = 'none';
            }
            ['lab-banner-overlay', 'banner-login-opce-overlay', 'banner-login-overlay'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el && el.style) el.style.display = 'none';
            });
        };
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (document.querySelector('.modal-backdrop') || document.body.classList.contains('modal-open') ||
                    (document.getElementById('searchModal') && document.getElementById('searchModal').classList.contains('active')) ||
                    (document.getElementById('sequence-error-modal') && document.getElementById('sequence-error-modal').style.display === 'flex') ||
                    document.getElementById('lab-banner-overlay') || document.getElementById('banner-login-opce-overlay') || document.getElementById('banner-login-overlay')) {
                    window.forceModalCleanup && window.forceModalCleanup();
                }
            }
        });
        // Sau khi đăng nhập redirect sang trang mới: chạy cleanup ngay khi load để tránh trang bị ẩn
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                if (window.forceModalCleanup && (document.body.classList.contains('modal-open') || document.body.style.overflow === 'hidden' || document.querySelector('.modal-backdrop') || document.getElementById('lab-banner-overlay') || document.getElementById('banner-login-opce-overlay'))) {
                    window.forceModalCleanup();
                }
            }, 50);
        });
    </script>