(function($) {
   "use strict";
   var HT = {}; // Khai báo là 1 đối tượng
   var timer = null
   var _token = $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val();
   var isAddingToCart = false; // Global flag để ngăn race condition khi thêm vào giỏ
   var isUpdatingCart = false; // Global flag để ngăn race condition khi cập nhật giỏ
   function t(key, fallback) {
      var i18n = (window.phusaCartI18n && typeof window.phusaCartI18n === 'object') ? window.phusaCartI18n : {};
      return (i18n[key] !== undefined && i18n[key] !== null && i18n[key] !== '') ? i18n[key] : fallback;
   }

   // Kiểm tra và đảm bảo chỉ có một jQuery instance được sử dụng
   if (typeof window.jQuery !== 'undefined' && window.jQuery !== $) {
      console.warn('Multiple jQuery instances detected. Using the first one.');
      $ = window.jQuery;
   }

   // Function để lấy CSRF token mới nhất từ meta tag
   function getCsrfToken() {
      return $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val() || _token;
   }

   // Function để refresh CSRF token
   function refreshCsrfToken() {
      return new Promise(function(resolve, reject) {
         $.ajax({
            url: '/api/csrf-token',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
               if (data.csrf_token) {
                  // Update meta tag
                  var metaTag = $('meta[name="csrf-token"]');
                  if (metaTag.length) {
                     metaTag.attr('content', data.csrf_token);
                  }
                  // Update global token
                  _token = data.csrf_token;
                  console.log('CSRF token refreshed');
                  resolve(data.csrf_token);
               } else {
                  reject('No token received');
               }
            },
            error: function() {
               console.error('Failed to refresh CSRF token');
               reject('Failed to refresh');
            }
         });
      });
   }

   // Function để xóa tất cả mã PO đã lưu (sử dụng hàm global nếu có, nếu không thì định nghĩa local)
   function clearAllPOCodes() {
      // Sử dụng hàm global nếu đã được định nghĩa (từ script.blade.php)
      if (typeof window.clearAllPOCodes === 'function') {
         window.clearAllPOCodes();
         return;
      }
      
      // Fallback: định nghĩa local nếu hàm global chưa có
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

/* MAIN VARIABLE */

   var   $window = $(window),
         $document = $(document);


   // FUNCTION DECLARGE
   $.fn.elExists = function() {
     return this.length > 0;
   };

   HT.addWishlish = () => {
      $(document).on('click', '.addToWishlist', function(e){
         e.preventDefault()

         let _this = $(this)
        
         $.ajax({
            url: 'ajax/product/wishlist', 
            type: 'POST', 
            data: {
               id: _this.attr('data-id'),
               _token: _token
            }, 
            dataType: 'json', 
            beforeSend: function() {
               
            },
            success: function(res) {
               toastr.success(res.message, t('systemTitle', 'System notification!'))
               if(res.code == 1){
                  _this.removeClass('active')
               }else if(res.code == 2){
                  _this.addClass('active')
               }
            },
         });

      })
   }


   HT.addCart = () => {
      console.log('Setting up addToCart event listeners');
      
      // Kiểm tra xem event listener đã được attach chưa để tránh duplicate
      if (window.addToCartListenerAttached) {
         console.log('addToCart event listener already attached, skipping');
         return;
      }
      
      $(document).on('click', '.addToCart:not([data-is-oligo="true"])', function(e){
         console.log('Regular product AddToCart clicked!');
         
         e.preventDefault()
         e.stopPropagation() // Ngăn event bubbling
         
         let _this = $(this)
         
         // Kiểm tra global flag để tránh race condition
         if (isAddingToCart) {
            console.log('Cart operation already in progress, ignoring click');
            return false;
         }
         
         // Kiểm tra xem button đã được disable chưa
         if (_this.hasClass('processing') || _this.prop('disabled')) {
            console.log('Button already processing, ignoring click');
            return false;
         }
         
         // Đánh dấu đang xử lý
         isAddingToCart = true;
         
         // Disable tất cả nút addToCart
         $('.addToCart').prop('disabled', true).addClass('processing');
         
         let id = _this.attr('data-id')
         
         // Lấy quantity - ưu tiên từ window.currentCartQuantity (đã được set trong detail.blade.php)
         let quantity = 1;
         
         if (window.currentCartQuantity && parseInt(window.currentCartQuantity) > 0) {
            quantity = parseInt(window.currentCartQuantity);
            console.log('Quantity from window.currentCartQuantity:', quantity);
         } else {
            // Tìm quantity input theo cấu trúc DOM thực tế
            let quantityInput = null;
            
            // Thử tìm trong product-info-actions-row (cấu trúc mới)
            const $row = _this.closest('.product-info-actions-row');
            if ($row.length > 0) {
               quantityInput = $row.find('.quantity-text').first();
            }
            
            // Nếu không tìm thấy, thử tìm trong product-left-section
            if (!quantityInput || quantityInput.length === 0) {
               const $leftSection = _this.closest('.product-left-section');
               if ($leftSection.length > 0) {
                  quantityInput = $leftSection.find('.quantity-text').first();
               }
            }
            
            // Nếu vẫn không tìm thấy, thử tìm trong product-wrapper hoặc product-detail
            if (!quantityInput || quantityInput.length === 0) {
               quantityInput = _this.closest('.product-wrapper').find('.quantity-text').first();
            }
            
            if (!quantityInput || quantityInput.length === 0) {
               quantityInput = _this.closest('.product-detail').find('.quantity-text').first();
            }
            
            // Fallback: tìm trong toàn bộ trang
            if (!quantityInput || quantityInput.length === 0) {
               quantityInput = $('.quantity-text').first();
            }
            
            // Lấy giá trị từ input
            if (quantityInput && quantityInput.length > 0) {
               quantity = parseInt(quantityInput.val()) || 1;
               console.log('Quantity from input element:', quantity);
               console.log('Quantity input element:', quantityInput);
            } else {
               console.warn('Quantity input not found, using default: 1');
               quantity = 1;
            }
         }
         
         // Đảm bảo quantity là số hợp lệ
         if (quantity < 1) quantity = 1;
         if (quantity > 999) quantity = 999; // Giới hạn tối đa
         
         console.log('Final quantity to add to cart:', quantity);
         
         // Lấy CSRF token động (luôn lấy mới nhất)
         let csrfToken = getCsrfToken();
         if (!csrfToken) {
            console.error('CSRF token not found');
            toastr.error(t('securityError', 'Security error. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
            isAddingToCart = false;
            $('.addToCart').prop('disabled', false).removeClass('processing');
            return;
         }
         
         let attribute_id = []
         $('.attribute-value .choose-attribute').each(function(){
            let _this = $(this)
            if(_this.hasClass('active')){
               attribute_id.push(_this.attr('data-attributeid'))
            }
         })

         let option = {
            id : id,
            quantity: quantity,
            attribute_id: attribute_id,
            _token: csrfToken
         }

         // Nếu sản phẩm có nhiều thuộc tính/biến thể (has_variants)
         const hasVariants = _this.data('has-variants') === 1 || _this.data('has-variants') === '1';
         
         // Kiểm tra nếu có nhiều variants được chọn (multi-select mode)
         let selectedVariants = [];
         if (hasVariants && window.selectedVariants && window.selectedVariants.length > 0) {
            // Sử dụng danh sách variants từ window.selectedVariants (multi-select mode)
            selectedVariants = window.selectedVariants;
            console.log('Multi-select mode: Found', selectedVariants.length, 'selected variants');
         } else if (hasVariants) {
            // Fallback: Tìm variant active (single-select mode - tương thích ngược)
            const $activeVariant = $('.variant-tab.variant-tab-active').first().length
                ? $('.variant-tab.variant-tab-active').first()
                : $('.variant-tab').first();
            
            // Hoặc tìm từ checkbox được chọn
            const $checkedCheckbox = $('.variant-checkbox:checked').first();
            
            if ($checkedCheckbox.length) {
               // Sử dụng checkbox được chọn
               selectedVariants = [{
                  uuid: $checkedCheckbox.data('uuid') || '',
                  code: $checkedCheckbox.data('code') || '',
                  spec: $checkedCheckbox.data('spec') || '',
                  delivery: $checkedCheckbox.data('delivery') || '',
                  price: parseFloat($checkedCheckbox.data('price') || 0),
                  vatRate: parseFloat($checkedCheckbox.data('vat-rate') || 10)
               }];
            } else if ($activeVariant.length) {
               // Sử dụng variant tab active (tương thích ngược)
               selectedVariants = [{
                  uuid: $activeVariant.data('uuid') || '',
                  code: $activeVariant.data('code') || '',
                  spec: $activeVariant.data('spec') || '',
                  delivery: $activeVariant.data('delivery') || '',
                  price: parseFloat($activeVariant.data('price') || 0),
                  vatRate: parseFloat($activeVariant.data('vat-rate') || 10)
               }];
            }
         }
         
         // ✅ VALIDATION: Kiểm tra nếu sản phẩm có variants nhưng chưa chọn
         if (hasVariants && selectedVariants.length === 0) {
            toastr.warning(t('selectAtLeastOneAttribute', 'Please select at least one product attribute!'), t('systemTitle', 'System notification!'));
            isAddingToCart = false;
            $('.addToCart').prop('disabled', false).removeClass('processing');
            return;
         }

         // ✅ VALIDATION: Kiểm tra tất cả variants phải có UUID và giá hợp lệ
         if (selectedVariants.length > 0) {
            let hasInvalidVariant = false;
            let invalidReason = '';
            
            for (let i = 0; i < selectedVariants.length; i++) {
               let variant = selectedVariants[i];
               
               // Kiểm tra UUID
               if (!variant.uuid || variant.uuid === '') {
                  hasInvalidVariant = true;
                  invalidReason = t('variantMissingIdentity', 'Attribute ":code" is missing identity information.')
                     .replace(':code', (variant.code || 'N/A'));
                  break;
               }
               
               // Kiểm tra giá (cho phép giá = 0 cho sản phẩm "Liên hệ")
               if (variant.price === undefined || variant.price === null) {
                  hasInvalidVariant = true;
                  invalidReason = t('variantMissingPrice', 'Attribute ":code" is missing price information.')
                     .replace(':code', (variant.code || 'N/A'));
                  break;
               }
               
               // Kiểm tra code
               if (!variant.code || variant.code === '') {
                  hasInvalidVariant = true;
                  invalidReason = t('variantMissingCode', 'One of the attributes is missing an identification code.');
                  break;
               }
            }
            
            if (hasInvalidVariant) {
               console.error('Invalid variant detected:', invalidReason);
               toastr.error(invalidReason, t('invalidProductDataTitle', 'Invalid product data!'));
               isAddingToCart = false;
               $('.addToCart').prop('disabled', false).removeClass('processing');
               return;
            }
         }

         console.log('Sending AJAX request with data:', {
            productId: id,
            quantity: quantity,
            variantCount: selectedVariants.length,
            variants: selectedVariants
         });

         // Chuẩn bị data để gửi - GỘP TẤT CẢ VARIANTS VÀO 1 REQUEST
         let cartOption = {
            id: id,
            quantity: quantity,
            attribute_id: attribute_id,
            _token: csrfToken
         };

         // Nếu có variants được chọn, gửi toàn bộ danh sách
         if (selectedVariants.length > 0) {
            cartOption.multiple_variants = true;
            cartOption.selected_variants = selectedVariants; // Gửi array tất cả variants
            
            // ✅ Tính tổng giá để hiển thị trong log
            let totalPrice = selectedVariants.reduce((sum, v) => sum + (parseFloat(v.price) || 0), 0);
            console.log('Total price for', selectedVariants.length, 'variants:', totalPrice);
         }

         // Thêm timestamp để tránh duplicate request
         let requestId = 'cart_request_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
         cartOption.requestId = requestId;

         // Function để thực hiện AJAX request
         function performAjaxRequest(retryCount = 0) {
            // Lấy token mới nhất
            csrfToken = getCsrfToken();
            cartOption._token = csrfToken;
            
            $.ajax({
               url: '/ajax/cart/create', 
               type: 'POST', 
               data: cartOption,
               headers: {
                  'X-CSRF-TOKEN': csrfToken,
                  'X-Requested-With': 'XMLHttpRequest'
               },
               dataType: 'json', 
               beforeSend: function(xhr) {
                  console.log('AJAX request starting...');
                  xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
               },
               success: function(res) {
                  console.log('AJAX response received:', res);
                  
                  toastr.clear();
                  if(res.code === 10){
                     let variantCount = selectedVariants.length;
                     let message = variantCount > 0 
                        ? t('addedWithVariants', 'Product added with :count attributes to cart!').replace(':count', variantCount)
                        : t('addedToCart', 'Product added to cart!');
                     
                     toastr.success(message, t('systemTitle', 'System notification!'));
                     
                     // Dispatch cart update event for header synchronization
                     const cartUpdateEvent = new CustomEvent('cartUpdated', {
                        detail: { count: res.response?.cartTotalItems || 1 }
                     });
                     window.dispatchEvent(cartUpdateEvent);
                     
                     // Đợi một chút để người dùng thấy thông báo
                     setTimeout(function() {
                        window.location.href = '/thanh-toan.html';
                     }, 500);
                  } else if(res.code === 12){
                     console.log('Duplicate request detected, ignoring');
                  } else {
                     console.log('Error in response:', res);
                     toastr.error(t('addToCartProblem', 'There was a problem adding to cart!'), t('systemTitle', 'System notification!'));
                  }
                  
                  // Reset global flag và enable lại buttons
                  isAddingToCart = false;
                  $('.addToCart').prop('disabled', false).removeClass('processing');
               },
               error: function(xhr, status, error) {
                  console.error('AJAX error:', xhr, status, error);
                  
                  // Xử lý lỗi 419 (CSRF token expired)
                  if (xhr.status === 419 && retryCount < 1) {
                     console.log('CSRF token expired, refreshing and retrying...');
                     refreshCsrfToken().then(function(newToken) {
                        // Retry với token mới
                        performAjaxRequest(retryCount + 1);
                     }).catch(function() {
                        toastr.error(t('sessionExpiredReload', 'Session expired. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
                        isAddingToCart = false;
                        $('.addToCart').prop('disabled', false).removeClass('processing');
                     });
                  } else {
                     // Các lỗi khác hoặc đã retry rồi
                     if (xhr.status === 419) {
                        toastr.error(t('sessionExpiredReload', 'Session expired. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
                     } else {
                        toastr.error(t('addToCartError', 'An error occurred while adding product to cart!'), t('systemTitle', 'System notification!'));
                     }
                     
                     isAddingToCart = false;
                     $('.addToCart').prop('disabled', false).removeClass('processing');
                  }
               }
            });
         }
         
         // Gửi 1 request duy nhất (không loop)
         performAjaxRequest();


      })
      
      // Đánh dấu event listener đã được attach
      window.addToCartListenerAttached = true;
   }


   HT.changeQuantity = () => {
      // Kiểm tra xem event listener đã được attach chưa để tránh duplicate
      if (window.cartQuantityListenerAttached) {
         console.log('Cart quantity event listener already attached, skipping');
         return;
      }
      
      $(document).on('click', '.btn-qty', function(e){
         e.preventDefault();
         e.stopPropagation();
         
         let _this = $(this)
         
         // Kiểm tra nếu button đã bị disable hoặc đang processing
         if (_this.hasClass('processing') || _this.prop('disabled')) {
            console.log('Button already processing or disabled, ignoring click');
            return false;
         }
         
         // Kiểm tra global flag để tránh race condition
         if (isUpdatingCart) {
            console.log('Cart update already in progress, ignoring click');
            return false;
         }
         
         // Đánh dấu đang xử lý
         isUpdatingCart = true;
         _this.addClass('processing').prop('disabled', true);
         
         let qtyElement = _this.siblings('.input-qty')
         let qty = qtyElement.val()
         let newQty = (_this.hasClass('minus')) ? parseInt(qty) - 1 : parseInt(qty) + 1
         newQty = (newQty < 1) ? 1 : newQty
         
         console.log('Quantity change:', { old: qty, new: newQty, type: _this.hasClass('minus') ? 'minus' : 'plus' });
         
         qtyElement.val(newQty)

         let option = {
            qty: newQty,
            rowId: _this.siblings('.rowId').val(),
            _token: getCsrfToken()
         }

         HT.handleUpdateCart(_this, option)
      })
      
      // Đánh dấu event listener đã được attach
      window.cartQuantityListenerAttached = true;
   }

   HT.changeQuantityInput = () => {
      $(document).on('change', '.input-qty', function(){
         let _this = $(this)
         
         // Kiểm tra global flag để tránh race condition
         if (isUpdatingCart) {
            console.log('Cart update already in progress, ignoring input change');
            return false;
         }
         
         let option = {
            qty: (parseInt(_this.val()) == 0) ? 1 : parseInt(_this.val()),
            rowId: _this.siblings('.rowId').val(),
            _token: getCsrfToken()
         }

         if(isNaN(option.qty)){
            toastr.error(t('invalidQuantity', 'Invalid quantity'), t('systemTitle', 'System notification!'))
            return false
         }

         isUpdatingCart = true;
         HT.handleUpdateCart(_this, option)
      })
   }

   HT.handleUpdateCart = (_this, option, retryCount = 0) => {
      // Lấy token mới nhất trước mỗi request
      option._token = getCsrfToken();
      var csrfToken = option._token;
      
      $.ajax({
         url: 'ajax/cart/update', 
         type: 'POST', 
         data: option,
         headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
         },
         dataType: 'json', 
         beforeSend: function(xhr) {
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
         },
         success: function(res) {
            toastr.clear()
            if(res.code === 10){
               HT.changeMinyCartQuantity(res)
               HT.changeMinyQuantityItem(_this, option)
               HT.changeCartItemSubTotal(_this, res)
               HT.changeCartTotal(res)
               toastr.success(res.messages, t('systemTitle', 'System notification!'))
            }else{
               toastr.error(t('addToCartProblem', 'There was a problem adding to cart!'), t('systemTitle', 'System notification!'))
            }
            // Reset global flag và xóa trạng thái processing
            isUpdatingCart = false;
            _this.removeClass('processing').prop('disabled', false);
         },
         error: function(xhr, status, error) {
            console.error('Update cart error:', xhr, status, error);
            
            // Xử lý lỗi 419 (CSRF token expired)
            if (xhr.status === 419 && retryCount < 1) {
               console.log('CSRF token expired, refreshing and retrying update...');
               refreshCsrfToken().then(function(newToken) {
                  // Retry với token mới
                  HT.handleUpdateCart(_this, option, retryCount + 1);
               }).catch(function() {
                  toastr.error(t('sessionExpiredReload', 'Session expired. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
                  isUpdatingCart = false;
                  _this.removeClass('processing').prop('disabled', false);
               });
            } else {
               if (xhr.status === 419) {
                  toastr.error(t('sessionExpiredReload', 'Session expired. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
               } else {
                  toastr.error(t('updateCartError', 'An error occurred while updating cart!'), t('systemTitle', 'System notification!'));
               }
               isUpdatingCart = false;
               _this.removeClass('processing').prop('disabled', false);
            }
         },
         complete: function() {
            // Chỉ reset nếu không phải đang retry
            if (retryCount === 0 && isUpdatingCart) {
               isUpdatingCart = false;
               _this.removeClass('processing').prop('disabled', false);
            }
         }
      });
   }

   HT.changeMinyQuantityItem = (item, option) => {
      item.parents('.cart-item').find('.cart-item-number').html(option.qty)
   }

   HT.changeCartItemSubTotal = (item, res) => {
      const priceElement = item.parents('.cart-item-info').find('.cart-price-sale');
      priceElement.html(addCommas(res.response.cartItemSubTotal)+'đ');
      
      // ✅ Cập nhật data attribute để tính tổng tiền chính xác
      const cartItem = item.closest('.cart-item');
      if (cartItem && cartItem.length) {
         cartItem.attr('data-item-total', res.response.cartItemSubTotal);
         
         // Cập nhật summary nếu có hàm updateSummaryForSelectedItems
         if (typeof updateSummaryForSelectedItems === 'function') {
            updateSummaryForSelectedItems();
         }
      }
   }

   HT.changeMinyCartQuantity = (res) => {
      $('#cartTotalItem').html(res.response.cartTotalItems)
      
      // Dispatch cart update event for header synchronization
      const cartUpdateEvent = new CustomEvent('cartUpdated', {
         detail: { count: res.response.cartTotalItems }
      });
      window.dispatchEvent(cartUpdateEvent);
   }

   HT.changeCartTotal = (res) => {
      // Cập nhật discount
      $('.discount-value').html('-' + addCommas(res.response.cartDiscount) + 'đ')
      
      // Cập nhật Thành tiền (subtotal) nếu có trong response
      if (res.response.cartSubtotal !== undefined) {
         const subtotalEl = document.getElementById('cart-subtotal');
         if (subtotalEl) {
            subtotalEl.textContent = addCommas(res.response.cartSubtotal) + 'đ';
         }
      }
      
      // Cập nhật VAT nếu có trong response
      if (res.response.vatAmount !== undefined) {
         const vatEl = document.getElementById('vat-amount');
         if (vatEl) {
            vatEl.textContent = addCommas(res.response.vatAmount) + 'đ';
         }
      }
      
      // ✅ Cập nhật tổng tiền: lấy giá trị từ backend (subtotal + VAT, chưa có phí ship)
      // Sau đó sẽ được cập nhật lại bởi updateTotalCost() để bao gồm phí ship
      $('.cart-total').html(addCommas(res.response.cartTotal)+'đ')
      
      // ✅ Cập nhật lại phí giao hàng và tổng tiền sau khi cập nhật cart total
      // updateShippingCost() sẽ tự động gọi updateTotalCost() ở cuối
      // Sử dụng setTimeout để đảm bảo DOM đã được cập nhật
      setTimeout(function() {
         // ✅ Cập nhật phí giao hàng dựa trên subtotal mới
         // Điều này đảm bảo phí giao hàng được tính lại đúng
         // (có thể thay đổi từ miễn phí sang có phí hoặc ngược lại)
         if (typeof window.updateShippingCost === 'function') {
            window.updateShippingCost();
         } else if (typeof updateShippingCost === 'function') {
            updateShippingCost();
         } else if (typeof window.updateTotalCost === 'function') {
            // Fallback: nếu không có updateShippingCost thì chỉ cập nhật total
            window.updateTotalCost();
         } else if (typeof updateTotalCost === 'function') {
            updateTotalCost();
         }
      }, 150);
      
      // cập nhật lại phí ship/tổng preview nếu có trên trang checkout
      try{
         const feeEl = document.getElementById('shipping-fee');
         const totalEl = document.getElementById('order-total');
         if(feeEl && totalEl){
            // Phí ship sẽ được tính theo tỉnh ở backend (Bắc: 50k/100k, Trung/Nam: 30k/50k)
            // Hiển thị ghi chú thay vì tính cứng phía client
            feeEl.textContent = t('calculateByShippingAddress', 'Calculated by shipping address');
            feeEl.style.color = '#555';
            feeEl.style.fontWeight = 'normal';

            const subtotal = Math.max(parseInt(res.response.cartTotal||0,10), 0);
            const vatAmount = res.response.vatAmount || 0;
            // Không cộng ship phía client để tránh sai lệch; ship sẽ cộng khi submit
            totalEl.textContent = addCommas(subtotal + vatAmount)+'đ';
         }
      }catch(err){}
   }

   HT.removeCartItem = () => {
      // Kiểm tra xem event listener đã được attach chưa để tránh duplicate
      if (window.removeCartItemListenerAttached) {
         console.log('removeCartItem event listener already attached, skipping');
         return;
      }
      
      $(document).on('click', '.cart-item-remove', function(e){
         e.preventDefault();
         e.stopPropagation();
         
         let _this = $(this)
         
         // Kiểm tra xem button đã được disable chưa để tránh double click
         if (_this.hasClass('processing') || _this.prop('disabled')) {
            console.log('Remove button already processing, ignoring click');
            return false;
         }
         
         // Đánh dấu đang xử lý
         _this.addClass('processing').prop('disabled', true);
         
         // Function để thực hiện delete request (có thể retry nếu cần)
         function performDeleteRequest(retryCount = 0) {
            let csrfToken = getCsrfToken();
            let option = {
               rowId: _this.attr('data-row-id'),
               _token: csrfToken
            }
            
            $.ajax({
               url: 'ajax/cart/delete', 
               type: 'POST', 
               data: option,
               headers: {
                  'X-CSRF-TOKEN': csrfToken,
                  'X-Requested-With': 'XMLHttpRequest'
               },
               dataType: 'json', 
               beforeSend: function(xhr) {
                  xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
               },
               success: function(res) {
                  toastr.clear()
                  if(res.code === 10){
                     // Clear PO code from localStorage before removing item
                     const rowId = _this.attr('data-row-id');
                     if (typeof clearPOCodeFromStorage === 'function') {
                        clearPOCodeFromStorage(rowId);
                     }
                     
                     HT.changeMinyCartQuantity(res)
                     HT.changeCartTotal(res)
                     HT.removeCartItemRow(_this)
                     
                     // ✅ Cập nhật hình thức giao hàng sau khi xóa sản phẩm
                     if (typeof updateDeliveryTypeBasedOnSelection === 'function') {
                        setTimeout(function() {
                           updateDeliveryTypeBasedOnSelection();
                        }, 100);
                     }
                     
                     // ✅ Cập nhật summary sau khi xóa sản phẩm
                     if (typeof updateSummaryForSelectedItems === 'function') {
                        setTimeout(function() {
                           updateSummaryForSelectedItems();
                        }, 100);
                     }
                     
                     // ✅ Cập nhật số lượng sản phẩm đã chọn
                     if (typeof updateSelectedItemsCount === 'function') {
                        setTimeout(function() {
                           updateSelectedItemsCount();
                        }, 100);
                     }
                     
                     // ✅ Cập nhật số lượng sản phẩm (selected/total) - nếu có hàm này
                     setTimeout(function() {
                        const allCheckboxes = document.querySelectorAll('.cart-item-checkbox');
                        const checkedCount = document.querySelectorAll('.cart-item-checkbox:checked').length;
                        const totalProductCountElement = document.getElementById('total-product-count');
                        const selectedProductCountElement = document.getElementById('selected-product-count');
                        
                        if (totalProductCountElement) {
                           totalProductCountElement.textContent = allCheckboxes.length;
                        }
                        if (selectedProductCountElement) {
                           selectedProductCountElement.textContent = checkedCount;
                        }
                     }, 100);
                     
                     // ✅ Cập nhật checkbox "Chọn tất cả" sau khi xóa
                     setTimeout(function() {
                        const allCheckboxes = document.querySelectorAll('.cart-item-checkbox');
                        const checkedCount = document.querySelectorAll('.cart-item-checkbox:checked').length;
                        const selectAll = document.getElementById('select-all-items');
                        if (selectAll && allCheckboxes.length > 0) {
                           selectAll.checked = (checkedCount === allCheckboxes.length);
                        }
                     }, 100);
                     
                     toastr.success(res.messages, t('systemTitle', 'System notification!'))
                  }else{
                     toastr.error(t('addToCartProblem', 'There was a problem adding to cart!'), t('systemTitle', 'System notification!'))
                  }
                  // Reset trạng thái button
                  _this.removeClass('processing').prop('disabled', false);
               },
               error: function(xhr, status, error) {
                  console.error('Remove cart item error:', xhr, status, error);
                  
                  // Xử lý lỗi 419 (CSRF token expired)
                  if (xhr.status === 419 && retryCount < 1) {
                     console.log('CSRF token expired, refreshing and retrying delete...');
                     refreshCsrfToken().then(function(newToken) {
                        // Retry với token mới
                        performDeleteRequest(retryCount + 1);
                     }).catch(function() {
                        toastr.error(t('sessionExpiredReload', 'Session expired. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
                        _this.removeClass('processing').prop('disabled', false);
                     });
                  } else {
                     if (xhr.status === 419) {
                        toastr.error(t('sessionExpiredReload', 'Session expired. Please refresh the page and try again.'), t('systemTitle', 'System notification!'));
                     } else {
                        toastr.error(t('deleteProductError', 'An error occurred while deleting product!'), t('systemTitle', 'System notification!'));
                     }
                     _this.removeClass('processing').prop('disabled', false);
                  }
               },
               complete: function() {
                  // Chỉ reset nếu không phải đang retry
                  if (retryCount === 0) {
                     _this.removeClass('processing').prop('disabled', false);
                  }
               }
            });
         }
         
         // Thực hiện request
         performDeleteRequest();
      })
      
      // Đánh dấu event listener đã được attach
      window.removeCartItemListenerAttached = true;
   }

   HT.removeCartItemRow = (_this) => {
      _this.parents('.cart-item').remove()
   }

   HT.setupSelect2 = () => {
      if($('.setupSelect2').length){
         $('.setupSelect2').select2();
     }
   }

   HT.setupCheckoutForm = () => {
      // Disable submit button khi form chưa hợp lệ
      const form = $('.form');
      const submitBtn = form.find('.cart-checkout');
      
      // Off event listener cũ để tránh đăng ký nhiều lần
      form.off('submit.checkout');
      
      form.on('submit.checkout', function(e) {
         // Copy thông tin từ payment sang shipping nếu không check "Giao hàng tới địa chỉ khác"
         const differentShippingCheckbox = document.getElementById('different_shipping_address');
         if (!differentShippingCheckbox || !differentShippingCheckbox.checked) {
            // Copy thông tin từ các field chính sang shipping fields nếu chúng tồn tại
            const mainFields = ['fullname', 'phone', 'email', 'address', 'company', 'province_id', 'district_id'];
            mainFields.forEach(field => {
               const mainField = form.find(`[name="${field}"]`);
               const shippingField = form.find(`[name="shipping_${field}"]`);
               if (mainField.length && shippingField.length) {
                  shippingField.val(mainField.val());
               }
            });
         }
         
         const requiredFields = form.find('input[required], select[required]');
         let isValid = true;
         
         requiredFields.each(function() {
            if (!$(this).val()) {
               isValid = false;
               $(this).addClass('error');
            } else {
               $(this).removeClass('error');
            }
         });
         
         if (!isValid) {
            e.preventDefault();
            toastr.error(t('requiredFields', 'Please fill in all required fields'), t('systemTitle', 'System notification!'));
            return false;
         }
         
         // Kiểm tra flag để tránh hiển thị confirm nhiều lần
         if (form.data('confirm-shown')) {
            return true; // Đã hiển thị confirm rồi, cho phép submit
         }
         
         // ✅ Đảm bảo selected_cart_items được set TRƯỚC khi hiển thị confirm
         const selectedCheckboxes = document.querySelectorAll('.cart-item-checkbox:checked');
         const selectedRowIds = [];
         selectedCheckboxes.forEach(function(checkbox) {
            const rowId = checkbox.getAttribute('data-row-id');
            if (rowId) {
               selectedRowIds.push(rowId);
            }
         });
         
         const selectedCartItemsInput = document.getElementById('selected-cart-items-input');
         if (selectedCartItemsInput) {
            selectedCartItemsInput.value = JSON.stringify(selectedRowIds);
            console.log('✅ Set selected_cart_items (from cart.js):', selectedRowIds);
         }
         
         // Hiển thị hộp thoại xác nhận trước khi submit
         const confirmMessage = t('confirmCheckoutOrder', 'Are you sure you want to proceed with this order payment?');
         if (!confirm(confirmMessage)) {
            e.preventDefault();
            return false;
         }
         
         // Đánh dấu đã hiển thị confirm
         form.data('confirm-shown', true);
         
         // Disable button để tránh submit nhiều lần
         submitBtn.prop('disabled', true).text(t('processing', 'Processing...'));
      });
      
      // Highlight payment method được chọn
      $('.method-item input[type="radio"]').on('change', function() {
         $('.method-item').removeClass('selected');
         $(this).closest('.method-item').addClass('selected');
      });
   }

   HT.setupOligoDetails = () => {
               // Xử lý nút "Xem chi tiết" cho sản phẩm oligo
      $(document).on('click', '.btn-view-details', function() {
         console.log('View details button clicked');
         
         // Lấy rowId của sản phẩm được chọn
         const rowId = $(this).data('row-id');
         console.log('Cart item rowId:', rowId);
         
         if (rowId) {
            // Mở trang chi tiết với rowId cụ thể (thêm .html suffix để khớp với route)
            window.open('/oligo/cart-details/' + rowId + '.html', '_blank');
         } else {
            // Fallback: mở trang danh sách tất cả oligo đã đặt
            window.open('/oligo/cart-details.html', '_blank');
         }
      });
   }

   // Function để xóa PO codes khi vào trang success/payment (sau khi đặt hàng thành công)
   HT.clearPOCodesOnOrderSuccess = () => {
      // Kiểm tra nếu đang ở trang success hoặc payment (KHÔNG phải checkout)
      const currentPath = window.location.pathname;
      // Success page: /cart/{code}/success.html hoặc chứa /cart/success
      const isSuccessPage = currentPath.includes('/cart/') && currentPath.includes('/success');
      // Payment page: /cart/payment.html (chỉ trang payment, KHÔNG phải /thanh-toan vì đó là checkout)
      const isPaymentPage = currentPath.includes('/cart/payment');
      
      if (isSuccessPage || isPaymentPage) {
         console.log('Detected order success/payment page, clearing PO codes...');
         
         // Xóa tất cả PO codes sau khi đặt hàng thành công
         if (typeof clearAllPOCodes === 'function') {
            clearAllPOCodes();
         } else if (typeof window.clearAllPOCodes === 'function') {
            window.clearAllPOCodes();
         } else {
            // Fallback: tự xóa PO codes
            try {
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
               
               // Xóa từ global object
               if (window.confirmedPOCodes) {
                  window.confirmedPOCodes = {};
                  console.log('Cleared all PO codes from window.confirmedPOCodes');
               }
               
               if (keysToRemove.length > 0) {
                  console.log('✅ Cleared ' + keysToRemove.length + ' PO codes after order success');
               } else {
                  console.log('No PO codes found to clear');
               }
            } catch (e) {
               console.error('Error clearing PO codes:', e);
            }
         }
      }
   }

   // Document ready functions
   $document.ready(function() {
      HT.addCart()
      HT.setupSelect2()
      HT.changeQuantity()
      HT.changeQuantityInput()
      HT.removeCartItem()
      HT.addWishlish()
      HT.setupCheckoutForm()
      HT.setupOligoDetails()
      HT.clearPOCodesOnOrderSuccess() // Xóa PO codes nếu đang ở trang success/payment
   });

})(jQuery);
