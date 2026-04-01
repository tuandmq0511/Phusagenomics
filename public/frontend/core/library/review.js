(function($) {
	"use strict";
	var HT = {}; // Khai báo là 1 đối tượng
	var timer;
    var _token = $('meta[name="csrf-token"]').attr('content');
    var locale = (($('html').attr('lang') || '').toLowerCase().indexOf('en') === 0) ? 'en' : 'vi';
    var i18n = {
        vi: {
            select_rating: 'Vui lòng chọn điểm đánh giá',
            min_review_length: 'Nội dung đánh giá phải có ít nhất 10 ký tự',
            select_gender: 'Vui lòng chọn giới tính',
            enter_fullname: 'Vui lòng nhập họ tên',
            enter_email_valid: 'Vui lòng nhập email hợp lệ',
            enter_phone_valid: 'Vui lòng nhập số điện thoại hợp lệ (bắt đầu bằng 0, có 10-11 số)',
            please_check_info: 'Vui lòng kiểm tra lại thông tin!',
            submitting: 'Đang gửi...',
            complete: 'Hoàn tất',
            system_notice: 'Thông báo từ hệ thống!',
            send_review_error: 'Có lỗi xảy ra khi gửi đánh giá!',
            send_reply_error: 'Có lỗi xảy ra khi gửi trả lời!',
            error_title: 'Lỗi!'
        },
        en: {
            select_rating: 'Please select a rating score',
            min_review_length: 'Review content must be at least 10 characters',
            select_gender: 'Please select gender',
            enter_fullname: 'Please enter your full name',
            enter_email_valid: 'Please enter a valid email',
            enter_phone_valid: 'Please enter a valid phone number (starting with 0, 10-11 digits)',
            please_check_info: 'Please check your information!',
            submitting: 'Submitting...',
            complete: 'Complete',
            system_notice: 'System notification!',
            send_review_error: 'An error occurred while submitting the review!',
            send_reply_error: 'An error occurred while submitting the reply!',
            error_title: 'Error!'
        }
    };
    var t = function(key) {
        return (i18n[locale] && i18n[locale][key]) ? i18n[locale][key] : (i18n.vi[key] || key);
    };

    HT.review = () => {
        
        // Kiểm tra xem đã khởi tạo chưa để tránh bind event nhiều lần
        if (HT.reviewInitialized) {
            return;
        }
        HT.reviewInitialized = true;
        
        // Flags để ngăn chặn double submit
        var isSubmitting = false;
        var isSubmittingReply = false;

        // Khởi tạo modal với bgclose = false để tránh đóng khi select text
        var modal = UIkit.modal("#review", {
            bgclose: false,  // Tắt đóng modal khi click vào backdrop
            keyboard: true  // Vẫn cho phép đóng bằng phím ESC
        });
        var modalReply = UIkit.modal("#review-reply", {
            bgclose: false,
            keyboard: true
        });
        
        // Override click handler của UIkit modal sau khi khởi tạo
        // Sử dụng setTimeout để đảm bảo UIkit đã bind event handlers xong
        setTimeout(function() {
            // Unbind click handler mặc định của UIkit và thay thế
            $('#review, #review-reply').off('click.modal.uikit').on('click', function(e) {
                var $this = $(this);
                var target = $(e.target);
                
                // Kiểm tra xem có đang select text không
                var hasSelection = window.getSelection().toString().length > 0;
                
                // Chỉ đóng modal nếu:
                // 1. Click vào chính modal element (backdrop)
                // 2. KHÔNG click vào dialog hoặc các element bên trong
                // 3. KHÔNG có text đang được select
                if (target[0] === $this[0] && 
                    !target.closest('.uk-modal-dialog').length &&
                    !hasSelection) {
                    // Không đóng modal (vì đã tắt bgclose)
                    // Nếu muốn cho phép đóng bằng click backdrop, uncomment dòng dưới:
                    // modal.hide();
                } else if (hasSelection) {
                    // Ngăn chặn đóng modal khi có text được select
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            });
        }, 100);

        // Validation helper
        HT.validateReview = (option, isReply = false) => {
            let errors = [];

            // Chỉ yêu cầu score khi không phải reply
            if(!isReply && (typeof option.score == 'undefined' || !option.score)){
                errors.push(t('select_rating'));
            }

            if(!option.description || option.description.trim().length < 10){
                errors.push(t('min_review_length'));
            }

            if(!option.gender){
                errors.push(t('select_gender'));
            }

            if(!option.fullname || option.fullname.trim().length === 0){
                errors.push(t('enter_fullname'));
            }

            if(!option.email || !HT.isValidEmail(option.email)){
                errors.push(t('enter_email_valid'));
            }

            if(!option.phone || !/^0[0-9]{9,10}$/.test(option.phone.replace(/\s/g, ''))){
                errors.push(t('enter_phone_valid'));
            }

            return errors;
        }

        HT.isValidEmail = (email) => {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(String(email).toLowerCase());
        }

        HT.clearForm = () => {
            $('.rate').prop('checked', false);
            $('.review-textarea').val('');
            $('.gender').prop('checked', false);
            $('.product-preview input[name=fullname]').val('');
            $('.product-preview input[name=email]').val('');
            $('.product-preview input[name=phone]').val('');
            $('.rate-text').addClass('uk-hidden');
            $('.review_parent_id').val('0');
        }

        HT.clearReplyForm = () => {
            $('.review-textarea-reply').val('');
            $('.gender-reply').prop('checked', false);
            $('.review-text-reply').val('');
            $('.review_parent_id_reply').val('0');
        }

        // Show rating text on change
        $(document).on('change', '.rate', function(){
            const rateText = $(this).attr('title');
            $('.rate-text').removeClass('uk-hidden').text(rateText);
        });

        // Handle reply button click
        $(document).on('click', '.review-reply', function(){
            const reviewId = $(this).data('review-id');
            if(reviewId){
                $('.review_parent_id_reply').val(reviewId);
            }
        });

        // Handle submit review
        // Sử dụng namespace để tránh duplicate handlers
        $(document).off('click.review', '.btn-send-review').on('click.review', '.btn-send-review', function(e){
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            // Kiểm tra flag để ngăn chặn double submit
            if (isSubmitting) {
                return false;
            }
            
            const $button = $(this);
            
            // Kiểm tra nếu button đã bị disable (đang xử lý)
            if ($button.prop('disabled')) {
                return false;
            }
            
            let option = {
                score: $('.rate:checked').val(),
                description : $('.review-textarea').val(),
                gender: $('.gender:checked').val(),
                fullname: $('.product-preview input[name=fullname]').val(),
                email: $('.product-preview input[name=email]').val(),
                phone: $('.product-preview input[name=phone]').val(),
                reviewable_type: $('.reviewable_type').val(),
                reviewable_id: $('.reviewable_id').val(),
                _token: _token,
                parent_id: $('.review_parent_id').val()
            }

            // Validate
            const errors = HT.validateReview(option, false);
            if(errors.length > 0){
                // Clear any existing toasts before showing error
                toastr.clear();
                toastr.error(errors.join('<br>'), t('please_check_info'));
                return false;
            }

            // Set flag và disable button to prevent double submit
            isSubmitting = true;
            $button.prop('disabled', true).text(t('submitting'));

             $.ajax({
				url: 'ajax/review/create', 
				type: 'POST', 
				data: option, 
				dataType: 'json', 
				beforeSend: function() {
					// Không hiển thị toast "Đang gửi..." để tránh hiển thị 2 thông báo
					// Chỉ disable button và đổi text là đủ
				},
				success: function(res) {
					// Reset flag
					isSubmitting = false;
					
					// Clear any existing toasts before showing result
					toastr.clear();
					
					if(res.code === 10){
                        toastr.success(res.message, t('system_notice'));
                        HT.clearForm();
                        modal.hide();
                        
                        // Reload page after 1.5 seconds
                        setTimeout(function(){
                            location.reload();
                        }, 1500);

                     }else{
                        toastr.error(res.message, t('system_notice'));
                        $button.prop('disabled', false).text(t('complete'));
                     }
				},
                error: function(xhr) {
					// Reset flag
					isSubmitting = false;
					
					// Clear loading toast before showing error
					toastr.clear();
					
                    let errorMessage = t('send_review_error');
                    
                    if(xhr.status === 422) {
                        // Validation errors
                        const errors = xhr.responseJSON.errors;
                        const errorMessages = [];
                        for(let field in errors) {
                            errorMessages.push(errors[field][0]);
                        }
                        errorMessage = errorMessages.join('<br>');
                    }
                    
                    toastr.error(errorMessage, t('error_title'));
                    $button.prop('disabled', false).text(t('complete'));
                }
			});
        })

        // Handle submit reply
        // Sử dụng namespace để tránh duplicate handlers
        $(document).off('click.review', '.btn-send-review-reply').on('click.review', '.btn-send-review-reply', function(e){
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            
            // Kiểm tra flag để ngăn chặn double submit
            if (isSubmittingReply) {
                return false;
            }
            
            const $button = $(this);
            
            // Kiểm tra nếu button đã bị disable (đang xử lý)
            if ($button.prop('disabled')) {
                return false;
            }
            
            let option = {
                description : $('.review-textarea-reply').val(),
                gender: $('.gender-reply:checked').val(),
                fullname: $('.review-text-reply[name=fullname]').val(),
                email: $('.review-text-reply[name=email]').val(),
                phone: $('.review-text-reply[name=phone]').val(),
                reviewable_type: $('.reviewable_type').val(),
                reviewable_id: $('.reviewable_id').val(),
                _token: _token,
                parent_id: $('.review_parent_id_reply').val()
            }

            // Validate reply (không yêu cầu score)
            const errors = HT.validateReview(option, true);
            if(errors.length > 0){
                // Clear any existing toasts before showing error
                toastr.clear();
                toastr.error(errors.join('<br>'), t('please_check_info'));
                return false;
            }

            // Set flag và disable button to prevent double submit
            isSubmittingReply = true;
            $button.prop('disabled', true).text(t('submitting'));

             $.ajax({
				url: 'ajax/review/create', 
				type: 'POST', 
				data: option, 
				dataType: 'json', 
				beforeSend: function() {
					// Không hiển thị toast "Đang gửi..." để tránh hiển thị 2 thông báo
					// Chỉ disable button và đổi text là đủ
				},
				success: function(res) {
					// Reset flag
					isSubmittingReply = false;
					
					// Clear any existing toasts before showing result
					toastr.clear();
					
					if(res.code === 10){
                        toastr.success(res.message, t('system_notice'));
                        HT.clearReplyForm();
                        modalReply.hide();
                        
                        // Reload page after 1.5 seconds
                        setTimeout(function(){
                            location.reload();
                        }, 1500);

                     }else{
                        toastr.error(res.message, t('system_notice'));
                        $button.prop('disabled', false).text(t('complete'));
                     }
				},
                error: function(xhr) {
					// Reset flag
					isSubmittingReply = false;
					
					// Clear loading toast before showing error
					toastr.clear();
					
                    let errorMessage = t('send_reply_error');
                    
                    if(xhr.status === 422) {
                        // Validation errors
                        const errors = xhr.responseJSON.errors;
                        const errorMessages = [];
                        for(let field in errors) {
                            errorMessages.push(errors[field][0]);
                        }
                        errorMessage = errorMessages.join('<br>');
                    }
                    
                    toastr.error(errorMessage, t('error_title'));
                    $button.prop('disabled', false).text(t('complete'));
                }
			});
        })
    }
	

	$(document).ready(function(){
		HT.review()
		
		// Biến để theo dõi khi đang select text
		var isSelectingText = false;
		var selectionStartTime = null;
		
		// Selectors cho form elements
		var formSelectors = '#review textarea, #review input, #review select, #review button:not(.uk-modal-close), ' +
		                    '#review-reply textarea, #review-reply input, #review-reply select, #review-reply button:not(.uk-modal-close)';
		
		// Theo dõi khi bắt đầu select text
		$(document).on('mousedown', formSelectors, function(e) {
			isSelectingText = false;
			selectionStartTime = Date.now();
			e.stopPropagation();
		});
		
		// Theo dõi khi đang select text (mousemove sau mousedown)
		$(document).on('mousemove', formSelectors, function(e) {
			if (selectionStartTime && (Date.now() - selectionStartTime) > 50) {
				// Nếu đã mousedown và đang di chuyển chuột, có thể đang select
				if (window.getSelection().toString().length > 0) {
					isSelectingText = true;
				}
			}
			e.stopPropagation();
		});
		
		// Theo dõi khi kết thúc select text
		$(document).on('mouseup', formSelectors, function(e) {
			// Kiểm tra xem có text được select không
			if (window.getSelection().toString().length > 0) {
				isSelectingText = true;
				// Reset sau 500ms để cho phép các hành động khác
				setTimeout(function() {
					isSelectingText = false;
					selectionStartTime = null;
				}, 500);
			} else {
				isSelectingText = false;
				selectionStartTime = null;
			}
			e.stopPropagation();
		});
		
		// Ngăn chặn tất cả mouse events từ form elements bubble lên modal
		$(document).on('click dblclick contextmenu', formSelectors, function(e) {
			e.stopPropagation();
		});
		
		// Ngăn chặn select events
		$(document).on('select selectstart', formSelectors, function(e) {
			isSelectingText = true;
			e.stopPropagation();
			return false;
		});
		
		// Ngăn chặn modal đóng khi click vào bên trong modal dialog
		$(document).on('click', '#review .uk-modal-dialog, #review-reply .uk-modal-dialog', function(e) {
			e.stopPropagation();
		});
		
		// Ngăn chặn modal đóng khi click vào bất kỳ element nào bên trong dialog
		$(document).on('click', '#review .uk-modal-dialog *, #review-reply .uk-modal-dialog *', function(e) {
			// Chỉ stopPropagation nếu không phải là nút đóng modal
			if (!$(e.target).hasClass('uk-modal-close') && !$(e.target).closest('.uk-modal-close').length) {
				e.stopPropagation();
			}
		});
		
		// Ngăn chặn modal đóng khi có text được select (backup check)
		$(document).on('click', '#review, #review-reply', function(e) {
			// Nếu click vào backdrop và có text đang được select hoặc đang trong quá trình select
			if (e.target === this && (isSelectingText || window.getSelection().toString().length > 0)) {
				e.preventDefault();
				e.stopPropagation();
				return false;
			}
		});
	});

})(jQuery);

