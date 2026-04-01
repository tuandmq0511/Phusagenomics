<?php $__env->startSection('content'); ?>
   
    <div class="contact-page main-content">
        <div class="page-breadcrumb background">      
            <div class="uk-container uk-container-center">
                <ul class="uk-list uk-clearfix">
                    <li><a href="/"><i class="fi-rs-home mr5"></i><?php echo e(__('frontend.home')); ?></a></li>
                    <li><a href="<?php echo e(route('distribution.list.index')); ?>" title="<?php echo e(__('messages.contact.distribution_system')); ?>"><?php echo e(__('messages.contact.contact')); ?></a></li>
                    
                </ul>
            </div>
        </div>
        <div class="uk-container uk-container-center">
            <div class="contact-container-1">
                <div class="uk-grid uk-grid-medium uk-flex uk-flex-middle">
                    <div class="uk-width-large-1-2">
                        <div class="contact-infor">
                            <span class="image"><img src="<?php echo $system['homepage_logo'] ?>" alt=""></span>
                            <div class="brand mb10 mt10"><?php echo $system['homepage_brand']; ?></div>
                            <div class="footer-contact">
                                <p class="address"><?php echo e(__('messages.contact.office')); ?> : <?php echo $system['contact_address'] ?></p>
                                <p class="phone">Hotline: <?php echo $system['contact_hotline'] ?></p>
                                <p class="email">Email: <?php echo $system['contact_email'] ?></p>
                            </div>
                            <div class="short">
                                <?php echo $system['homepage_short_intro']; ?>

                            </div>
                        </div>
                        
                    </div>
                    <div class="uk-width-large-1-2">
                        <form id="contact-form" action="<?php echo e(route('fe.contact.store')); ?>" method="post" class="uk-form form contact-form">
                            <?php echo csrf_field(); ?>
                            <div class="heading-form"><?php echo e(__('messages.contact.contact_us_for_best_consultation')); ?></div>
                            <div id="contact-form-message" style="display: none; margin-bottom: 15px; padding: 15px; border-radius: 4px; font-size: 14px; font-weight: 500; position: relative; z-index: 9999; width: 100%; box-sizing: border-box;"></div>
                            <div class="uk-grid uk-grid-medium">
                                <div class="uk-width-large-1-2 mb20">
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            name="name" 
                                            id="contact-name"
                                            class="input-text" 
                                            placeholder="<?php echo e(__('messages.contact.your_name')); ?>"
                                            required
                                        >
                                    </div>
                                </div>
                                <div class="uk-width-large-1-2 mb20">
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            name="phone" 
                                            id="contact-phone"
                                            class="input-text" 
                                            placeholder="<?php echo e(__('messages.contact.your_phone')); ?>"
                                        >
                                    </div>
                                </div>
                                <div class="uk-width-large-1-2 ">
                                    <div class="form-row">
                                        <input 
                                            type="email" 
                                            name="email" 
                                            id="contact-email"
                                            class="input-text" 
                                            placeholder="<?php echo e(__('messages.contact.your_email')); ?>"
                                            required
                                        >
                                    </div>
                                </div>
                                <div class="uk-width-large-1-2 ">
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            name="subject" 
                                            id="contact-subject"
                                            class="input-text" 
                                            placeholder="<?php echo e(__('messages.contact.subject')); ?>"
                                        >
                                    </div>
                                </div>
                            </div>
                            <textarea 
                                style="padding:10px; width: 100%; min-height: 120px; margin-top: 10px;" 
                                name="message" 
                                id="contact-message" 
                                placeholder="<?php echo e(__('messages.contact.content')); ?>" 
                                class=""
                                required
                            ></textarea>
                            <button type="submit" name="send" value="create" id="contact-submit-btn" style="margin-top: 15px;">
                                <span class="btn-text"><?php echo e(__('messages.contact.contact_now')); ?></span>
                                <span class="btn-loading" style="display: none;">
                                    <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('messages.common.sending')); ?>

                                </span>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="mape mt20" style="width: 100%; overflow: hidden; position: relative; padding-bottom: 56.25%; height: 0;">
                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;">
                        <?php echo $system['contact_map']; ?>

                    </div>
                </div>
            </div>        
        </div>
    
    
    
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
<script>
// Test to ensure script is loaded
console.log('=== CONTACT FORM SCRIPT LOADED ===');

(function() {
    'use strict';
    
    console.log('Contact form script initializing...');
    
    // Wait for DOM to be ready
    let isInitialized = false;
    
    function initContactForm() {
        if (isInitialized) {
            console.log('Contact form already initialized, skipping...');
            return;
        }
        
        console.log('Initializing contact form...');
        
        const contactForm = document.getElementById('contact-form');
        const messageDiv = document.getElementById('contact-form-message');
        const submitBtn = document.getElementById('contact-submit-btn');
        
        console.log('Contact form element:', contactForm);
        console.log('Message div element:', messageDiv);
        console.log('Submit button element:', submitBtn);
        
        if (!contactForm) {
            console.error('Contact form not found');
            return;
        }
        
        if (!messageDiv) {
            console.error('Message div not found');
            return;
        }
        
        if (!submitBtn) {
            console.error('Submit button not found');
            return;
        }
        
        const btnText = submitBtn.querySelector('.btn-text');
        const btnLoading = submitBtn.querySelector('.btn-loading');
        
        if (!btnText || !btnLoading) {
            console.error('Button text or loading element not found');
        }
        
        console.log('All elements found, setting up event listeners...');
    
    function showMessage(message, type = 'success') {
        console.log('showMessage called:', message, type);
        
        // Try to find messageDiv again in case it wasn't found initially
        let msgDiv = messageDiv || document.getElementById('contact-form-message');
        
        if (!msgDiv) {
            console.error('Cannot show message: messageDiv not found, using alert fallback');
            alert(message); // Fallback to alert
            return;
        }
        
        console.log('Displaying message in div:', msgDiv);
        
        // Set message content
        msgDiv.textContent = message;
        msgDiv.innerHTML = message; // Use innerHTML in case message contains HTML
        
        // Force display with important styles - đảm bảo hiển thị rõ ràng
        msgDiv.style.cssText = `
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            background-color: ${type === 'success' ? '#d4edda' : '#f8d7da'} !important;
            color: ${type === 'success' ? '#155724' : '#721c24'} !important;
            border: 1px solid ${type === 'success' ? '#c3e6cb' : '#f5c6cb'} !important;
            padding: 15px !important;
            border-radius: 4px !important;
            margin-bottom: 15px !important;
            margin-top: 10px !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            z-index: 9999 !important;
            position: relative !important;
            width: 100% !important;
            box-sizing: border-box !important;
            line-height: 1.5 !important;
        `;
        
        // Đảm bảo message div nằm trong viewport
        msgDiv.scrollIntoView({ behavior: 'smooth', block: 'start' });
        
        // Auto hide after 8 seconds for success (tăng thời gian để user đọc được)
        if (type === 'success') {
            setTimeout(() => {
                if (msgDiv) {
                    msgDiv.style.display = 'none';
                }
            }, 8000);
        }
        
        console.log('Message displayed successfully');
    }
    
    function hideMessage() {
        messageDiv.style.display = 'none';
    }
    
    function setLoading(loading) {
        if (!submitBtn) return;
        
        if (loading) {
            submitBtn.disabled = true;
            if (btnText) btnText.style.display = 'none';
            if (btnLoading) btnLoading.style.display = 'inline-block';
        } else {
            submitBtn.disabled = false;
            if (btnText) btnText.style.display = 'inline-block';
            if (btnLoading) btnLoading.style.display = 'none';
        }
    }
    
    function resetForm() {
        if (contactForm) {
            contactForm.reset();
        }
        // Không hide message ngay, để user có thể đọc
        // hideMessage();
    }
    
    function showFieldErrors(errors) {
        // Remove previous error styles
        const inputs = contactForm.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.style.borderColor = '';
        });
        
        // Show errors
        if (errors) {
            Object.keys(errors).forEach(field => {
                const input = contactForm.querySelector(`[name="${field}"]`);
                if (input) {
                    input.style.borderColor = '#dc3545';
                    input.focus();
                }
            });
        }
    }
    
    // Add submit handler with better error handling
    contactForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('=== FORM SUBMIT EVENT TRIGGERED ===');
        console.log('Form submitted');
        
        try {
            hideMessage();
            showFieldErrors(null);
        } catch (err) {
            console.error('Error in initial setup:', err);
        }
        
        // Get form data
        const formData = new FormData(contactForm);
        const data = Object.fromEntries(formData);
        console.log('Form data:', data);
        console.log('Form action:', contactForm.action);
        
        // Basic client-side validation
        if (!data.name || data.name.trim().length < 2) {
            showMessage('Vui lòng nhập tên (ít nhất 2 ký tự)', 'error');
            document.getElementById('contact-name').focus();
            return;
        }
        
        if (!data.email || !data.email.includes('@')) {
            showMessage('Vui lòng nhập email hợp lệ', 'error');
            document.getElementById('contact-email').focus();
            return;
        }
        
        if (!data.message || data.message.trim().length < 10) {
            showMessage('Vui lòng nhập nội dung tin nhắn (ít nhất 10 ký tự)', 'error');
            document.getElementById('contact-message').focus();
            return;
        }
        
        setLoading(true);
        
        try {
            console.log('Sending request to:', contactForm.action);
            const response = await fetch(contactForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || 
                                    document.querySelector('input[name="_token"]')?.value
                },
                body: formData
            });
            
            console.log('Response status:', response.status);
            console.log('Response ok:', response.ok);
            
            // Handle rate limiting (429) first
            if (response.status === 429) {
                // Rate limit exceeded
                let errorMessage = 'Bạn đã gửi quá nhiều tin nhắn. Vui lòng thử lại sau.';
                try {
                    // Clone response to read it multiple times
                    const responseClone = response.clone();
                    const rateLimitResult = await responseClone.json();
                    if (rateLimitResult && rateLimitResult.message) {
                        errorMessage = rateLimitResult.message;
                    }
                } catch (e) {
                    // If not JSON, use default message
                    console.log('Could not parse 429 response as JSON:', e);
                }
                console.log('Rate limit exceeded:', errorMessage);
                showMessage(errorMessage, 'error');
                // Also show alert as backup
                alert(errorMessage);
                setLoading(false);
                return;
            }
            
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            console.log('Response content-type:', contentType);
            let result;
            
            if (contentType && contentType.includes('application/json')) {
                try {
                    result = await response.json();
                    console.log('Response data:', result);
                } catch (e) {
                    console.error('Failed to parse JSON:', e);
                    showMessage('Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại sau.', 'error');
                    setLoading(false);
                    return;
                }
            } else {
                // If not JSON, try to get text response
                const text = await response.text();
                console.error('Non-JSON response:', text);
                showMessage('Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại sau.', 'error');
                setLoading(false);
                return;
            }
            
            // Handle success response
            if (response.ok && result && result.success) {
                console.log('Success! Showing success message');
                const successMsg = result.message || 'Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm nhất có thể.';
                console.log('Success message:', successMsg);
                showMessage(successMsg, 'success');
                // Đảm bảo form được reset sau khi hiển thị message
                setTimeout(() => {
                    resetForm();
                }, 100);
            } else {
                // Handle error response
                console.log('Error response:', result);
                let errorMessage = 'Có lỗi xảy ra. Vui lòng thử lại sau.';
                
                // Handle validation errors
                if (result && result.errors) {
                    const firstError = Object.values(result.errors)[0][0];
                    errorMessage = firstError || result.message || errorMessage;
                    showFieldErrors(result.errors);
                } else if (result && result.message) {
                    errorMessage = result.message;
                }
                
                showMessage(errorMessage, 'error');
            }
        } catch (error) {
            console.error('Contact form error:', error);
            console.error('Error details:', error.message, error.stack);
            
            // Try to show message
            try {
                showMessage(<?php echo json_encode(__('messages.error.request_fail'), 15, 512) ?>, 'error');
            } catch (msgError) {
                console.error('Could not show message:', msgError);
                // Ultimate fallback
                alert(<?php echo json_encode(__('messages.error.request_fail'), 15, 512) ?>);
            }
        } finally {
            try {
                setLoading(false);
            } catch (err) {
                console.error('Error in finally block:', err);
            }
        }
    });
    
    // Also add a direct click handler as backup
    if (submitBtn) {
        submitBtn.addEventListener('click', function(e) {
            console.log('Submit button clicked');
        });
    }
    
        // Remove error style on input
        const inputs = contactForm.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                this.style.borderColor = '';
            });
        });
        
        console.log('Contact form initialized successfully!');
        isInitialized = true;
        contactForm.setAttribute('data-initialized', 'true');
    }
    
    // Run when DOM is ready - try multiple methods
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOMContentLoaded fired');
            initContactForm();
        });
    } else {
        // DOM is already ready
        console.log('DOM already ready, initializing immediately');
        // Use setTimeout to ensure all scripts are loaded
        setTimeout(function() {
            initContactForm();
        }, 100);
    }
    
    // Fallback: try again after a delay
    setTimeout(function() {
        const form = document.getElementById('contact-form');
        if (form && !form.hasAttribute('data-initialized')) {
            console.log('Fallback: Initializing contact form');
            form.setAttribute('data-initialized', 'true');
            initContactForm();
        }
    }, 1000);
})();
</script>
<?php $__env->stopSection(); ?>


<?php echo $__env->make('frontend.homepage.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/contact/index.blade.php ENDPATH**/ ?>