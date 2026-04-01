
<style>
    * {
     margin: 0;
     padding: 0;
     box-sizing: border-box;
}

body {
     font-family: 'Montserrat', 'Arial', sans-serif;
}

.phusa-footer-wrapper {
     background: transparent;
     padding: 0;
     margin-top: 0;
}

.phusa-contact-section {
     position: relative;
     width: 100%;
     padding: 40px 0 25px 0;
     background-color: #cfdeff;
}

.phusa-contact-container {
     max-width: 1400px;
     margin: 0 auto;
     padding: 0 30px;
}

.phusa-contact-title {
     text-align: center;
     font-size: 32px;
     font-weight: 600;
     color: #0d0c55;
     margin-bottom: 30px;
     letter-spacing: 0;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
}

.phusa-contact-grid {
     display: grid;
     grid-template-columns: repeat(4, 1fr);
     gap: 25px;
     margin-bottom: 25px;
     max-width: 1400px;
     margin-left: auto;
     margin-right: auto;
}

.phusa-contact-item {
     text-align: center;
}

.phusa-contact-icon {
     width: 48px;
     height: 48px;
     background: transparent;
     border-radius: 0;
     display: flex;
     align-items: center;
     justify-content: center;
     margin: 0 auto 12px auto;
}

.phusa-contact-icon svg,
.phusa-contact-icon img {
     width: 48px;
     height: 48px;
     aspect-ratio: 1;
}

.phusa-contact-label {
     font-size: 18px;
     font-weight: 600;
     color: #020238;
     margin-bottom: 8px;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     letter-spacing: 0;
     white-space: nowrap;
}

.phusa-contact-text {
     font-size: 16px;
     color: #020238;
     line-height: 1.5;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     font-weight: 400;
}

.phusa-newsletter-section {
     position: relative;
     background: #0d0c55;
     padding: 25px;
     border-radius: 40px 40px 0px 0px;
     margin: 0;
     margin-top: -35px;
     z-index: 2;
}

.phusa-newsletter-container {
     max-width: 1400px;
     margin: 0 auto;
     display: flex;
     align-items: center;
     gap: 20px;
}

.phusa-newsletter-icon {
     width: 55px;
     height: 55px;
     background: #5b8fb9;
     border-radius: 8px;
     display: flex;
     align-items: center;
     justify-content: center;
     flex-shrink: 0;
}

.phusa-newsletter-icon svg {
     width: 32px;
     height: 32px;
     stroke: #1a1f4d;
     fill: #5b8fb9;
     stroke-width: 2;
}

.phusa-newsletter-content {
     flex: 1;
     display: flex;
     flex-direction: column;
     gap: 12px;
}

.phusa-newsletter-text {
     color: white;
     font-size: 16px;
     font-weight: 400;
     margin: 0;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     white-space: normal;
}

.phusa-newsletter-form {
     position: relative;
     display: flex;
     width: 100%;
     max-width: 420px;
}

.phusa-newsletter-input {
     width: 100%;
     padding: 10px 110px 10px 18px;
     border: none;
     border-radius: 8px;
     font-size: 16px;
     outline: none;
     background: white;
     color: #020238;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     box-sizing: border-box;
}

.phusa-newsletter-input::placeholder {
     color: rgba(2, 2, 56, 0.5);
}

.phusa-newsletter-button {
     position: absolute;
     right: 4px;
     top: 50%;
     transform: translateY(-50%);
     height: calc(100% - 8px);
     padding: 10px 30px;
     background: #1a1f4d;
     border: none;
     border-radius: 8px;
     color: white;
     font-size: 16px;
     font-weight: 600;
     cursor: pointer;
     transition: all 0.3s ease;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     white-space: nowrap;
     display: flex;
     align-items: center;
     justify-content: center;
     box-sizing: border-box;
}

.phusa-newsletter-button:hover {
     background: #2a2f5d;
}

.phusa-newsletter-button:disabled {
     opacity: 0.6;
     cursor: not-allowed;
}

#newsletterMessage {
     transition: all 0.3s ease;
     font-weight: 500;
     box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
     backdrop-filter: blur(10px);
}

@media (max-width: 768px) {
     #newsletterMessage {
          padding-left: 20px !important;
          padding-right: 20px !important;
     }
}

@media (max-width: 480px) {
     #newsletterMessage {
          padding-left: 15px !important;
          padding-right: 15px !important;
          font-size: 13px !important;
     }
}

.phusa-footer-main {
     position: relative;
     background: #0d0c55;
     padding: 35px 30px 25px 30px;
     border-radius: 0;
}

.phusa-footer-content {
     max-width: 1400px;
     margin: 0 auto;
     display: grid;
     grid-template-columns: repeat(5, 1fr);
     gap: 30px;
}

.phusa-footer-column {
     text-align: center;
}

.phusa-footer-column h3 {
     color: white;
     font-size: 20px;
     font-weight: 700;
     margin-bottom: 15px;
}

.phusa-footer-links {
    list-style: none;
    /* Chống lệch do padding/margin mặc định của ul */
    padding: 0 !important;
    margin: 0 !important;
    text-align: center;
}

.phusa-footer-links li {
     margin-bottom: 10px;
    text-align: center;
}

.phusa-footer-links a {
     color: #e8edf5;
     text-decoration: none;
     font-size: 15px;
     font-weight: 400;
     transition: color 0.3s ease;
}

/* Chỉ áp dụng hover cho các link có đường dẫn hợp lệ */
.phusa-footer-links a[href]:not([href="#"]):not([href=""]):not([href="javascript:void(0)"]):hover {
     color: #F4763E;
}

.phusa-footer-bottom {
     position: relative;
     background: #5c9ac1;
     padding: 12px 30px;
     text-align: center;
     border-radius: 40px 40px 0px 0px;
     margin-top: -35px;
     z-index: 4;
}

.phusa-copyright {
     color: #020238;
     font-size: 18px;
     font-weight: 400;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     letter-spacing: 0;
     white-space: normal;
     word-wrap: break-word;
     line-height: 1.6;
     margin: 0;
     padding: 0;
}


/* Laptop nhỏ (1025px - 1280px) */
@media (min-width: 1025px) and (max-width: 1280px) {
     .phusa-contact-container {
          max-width: 1150px;
          padding: 0 28px;
     }
     
     .phusa-contact-title {
          font-size: 30px;
          margin-bottom: 28px;
     }
     
     .phusa-contact-grid {
          gap: 22px;
     }
     
     .phusa-contact-label {
          font-size: 17px;
     }
     
     .phusa-contact-text {
          font-size: 15px;
     }
     
     .phusa-newsletter-container {
          max-width: 1150px;
     }
     
     .phusa-footer-content {
          max-width: 1150px;
     }
     
     .phusa-footer-column h3 {
          font-size: 19px;
     }
     
     .phusa-copyright {
          font-size: 17px;
     }
}

/* Laptop trung bình (1281px - 1400px) */
@media (min-width: 1281px) and (max-width: 1400px) {
     .phusa-contact-container {
          max-width: 1250px;
          padding: 0 30px;
     }
     
     .phusa-contact-title {
          font-size: 31px;
          margin-bottom: 29px;
     }
     
     .phusa-contact-grid {
          gap: 23px;
     }
     
     .phusa-contact-label {
          font-size: 17px;
     }
     
     .phusa-contact-text {
          font-size: 15px;
     }
     
     .phusa-newsletter-container {
          max-width: 1250px;
     }
     
     .phusa-footer-content {
          max-width: 1250px;
     }
     
     .phusa-footer-column h3 {
          font-size: 19px;
     }
     
     .phusa-copyright {
          font-size: 17px;
     }
}

@media (max-width: 1200px) {
     .phusa-contact-grid {
          grid-template-columns: repeat(2, 1fr);
          gap: 20px;
     }

     .phusa-footer-content {
          grid-template-columns: repeat(3, 1fr);
          gap: 25px;
     }
}

@media (max-width: 768px) {
     .phusa-contact-title {
          font-size: 24px;
     }

     .phusa-contact-grid {
          grid-template-columns: 1fr;
          gap: 30px;
     }

     .phusa-newsletter-section {
          padding: 30px 20px;
          margin-top: -40px;
     }

     .phusa-newsletter-container {
          flex-direction: column;
          gap: 20px;
     }

     .phusa-newsletter-icon {
          width: 60px;
          height: 60px;
     }

     .phusa-newsletter-icon svg {
          width: 35px;
          height: 35px;
     }

     .phusa-newsletter-content {
          flex-direction: column;
          gap: 15px;
          width: 100%;
          text-align: center;
     }

     .phusa-newsletter-text {
          font-size: 16px;
          white-space: normal;
     }

     .phusa-newsletter-form {
          max-width: 100%;
          margin-left: 0;
     }

     .phusa-newsletter-input {
          padding: 12px 110px 12px 18px;
     }

     .phusa-newsletter-button {
          right: 4px;
          top: 50%;
          transform: translateY(-50%);
          height: calc(100% - 8px);
          padding: 10px 24px;
          font-size: 15px;
          white-space: nowrap;
          box-sizing: border-box;
     }

     .phusa-footer-content {
          grid-template-columns: 1fr;
          gap: 30px;
     }
     
     /* Mobile footer spacing */
     .phusa-footer-wrapper {
          margin-top: 50px; /* Increased spacing for mobile */
     }
     
     .phusa-copyright {
          font-size: 16px;
          padding: 0 15px;
          white-space: normal;
          word-wrap: break-word;
     }
     
     .phusa-footer-bottom {
          padding: 18px 20px;
          margin-top: -40px;
     }
}

.input-container {
     background-color: transparent;
     padding: 0;
     display: flex;
     justify-content: flex-start;
     gap: 0;
     align-items: center;
}

.input-container input {
     width: 42.04%;
     max-width: 600px;
     padding: 10px 15px;
     border: none;
     border-radius: 10px 0 0 10px;
     outline: none;
     font-size: 16px;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     background-color: #ffffff;
}

.input-container button {
     background-color: #0d0c55;
     color: #fffefe;
     border: none;
     border-radius: 0 10px 10px 0;
     padding: 10px 20px;
     cursor: pointer;
     font-size: 20px;
     font-weight: 400;
     font-family: "Instrument Sans", Helvetica, Arial, sans-serif;
     white-space: nowrap;
     width: 8.66%;
     min-width: 120px;
}

.input-container button:hover {
     background-color: #1a1a6b;
}

.input-container button:disabled {
     opacity: 0.6;
     cursor: not-allowed;
     background-color: #666;
}

@media (max-width: 768px) {
     .input-container {
          padding: 15px 10px;
          flex-direction: column;
          gap: 10px;
     }

     .input-container input {
          width: 100%;
          border-radius: 6px;
     }

     .input-container button {
          width: 100%;
          border-radius: 6px;
          padding: 12px 20px;
     }
}

@media (max-width: 480px) {
     .phusa-contact-title {
          font-size: 22px;
     }

     .phusa-newsletter-section {
          padding: 25px 15px;
          margin-top: -35px;
     }

     .phusa-newsletter-container {
          gap: 15px;
     }

     .phusa-newsletter-icon {
          width: 55px;
          height: 55px;
     }

     .phusa-newsletter-icon svg {
          width: 30px;
          height: 30px;
     }

     .phusa-newsletter-text {
          font-size: 15px;
     }

     .phusa-newsletter-input {
          font-size: 15px;
          padding: 12px 100px 12px 15px;
     }

     .phusa-newsletter-button {
          right: 3px;
          top: 50%;
          transform: translateY(-50%);
          height: calc(100% - 6px);
          font-size: 14px;
          padding: 10px 18px;
          white-space: nowrap;
          box-sizing: border-box;
     }

     .input-container {
          padding: 12px 8px;
     }

     .input-container input,
     .input-container button {
          font-size: 14px;
     }
     
     /* Small mobile footer spacing */
     .phusa-footer-wrapper {
          margin-top: 60px; /* Maximum spacing for smallest screens */
     }
     
     .phusa-copyright {
          font-size: 14px;
          padding: 0 10px;
          white-space: normal;
          word-wrap: break-word;
          line-height: 1.6;
     }
     
     .phusa-footer-bottom {
          padding: 15px 15px;
          margin-top: -35px;
     }
}

@media (max-width: 360px) {
     .phusa-contact-title {
          font-size: 20px;
     }
}











/* Scroll Navigation Buttons */
.phusa-scroll-nav {
    position: fixed;
    right: 40px;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    flex-direction: column;
    gap: 15px;
    z-index: 999; /* Higher z-index to ensure it's above header */
}

.phusa-scroll-nav-btn {
    width: 50px;
    height: 50px;
    background: #1a1f4d;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    transition: all 0.3s ease;
    border: none;
    outline: none;
}

.phusa-scroll-nav-btn:hover {
    background: #2a2f5d;
    transform: scale(1.1);
}

.phusa-scroll-nav-btn:active {
    transform: scale(0.95);
}

.phusa-scroll-nav-btn.disabled,
.phusa-scroll-nav-btn:disabled {
    opacity: 0.3;
    cursor: not-allowed;
    pointer-events: none;
}

.phusa-scroll-nav-btn.disabled:hover,
.phusa-scroll-nav-btn:disabled:hover {
    background: #1a1f4d;
    transform: none;
}

.phusa-scroll-nav-btn svg {
    width: 24px;
    height: 24px;
    stroke: white;
    fill: none;
    stroke-width: 3;
}

/* Scroll to Top Button */
.phusa-scroll-top {
    position: fixed;
    bottom: 20px;
    right: 2rem; /* Đồng bộ với phusaSocialToggle */
    width: 40px;
    height: 40px;
    background: #1a1f4d;
    border-radius: 50%;
    display: flex !important;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    transition: all 0.3s ease;
    z-index: 10002 !important; /* Higher than banner (9998), header (1000), and progress bar (10001) */
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}

.phusa-scroll-top.show {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
}

.phusa-scroll-top:hover {
    background: #2a2f5d;
    transform: translateY(-3px);
}

.phusa-scroll-top svg {
    width: 18px;
    height: 18px;
    stroke: white;
    fill: none;
    stroke-width: 3;
}

/* Responsive */
@media (max-width: 768px) {
    .phusa-scroll-nav {
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
    }
    
    .phusa-scroll-nav-btn {
        width: 45px;
        height: 45px;
    }
    
    .phusa-scroll-top {
        right: 0.5rem; /* Đồng bộ với phusaSocialToggle trên mobile */
        bottom: 15px;
        width: 40px;
        height: 40px;
    }
    
    .phusa-scroll-top svg {
        width: 18px;
        height: 18px;
    }
}

@media (max-width: 480px) {
    .phusa-scroll-nav {
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
    }
    
    .phusa-scroll-nav-btn {
        width: 40px;
        height: 40px;
    }
    
    .phusa-scroll-top {
        right: 0.5rem; /* Đồng bộ với phusaSocialToggle trên mobile */
        bottom: 25px;
        width: 40px;
        height: 40px;
    }
    
    .phusa-scroll-top svg {
        width: 18px;
        height: 18px;
    }
}

/* Brand Carousel Styling */
.brand-section {
    padding: 40px 0;
    background-color: #f9f9f9;
}

.brand-container {
    max-width: 1200px;
    margin: 0 auto;
}

.brand-owl-carousel {
    position: relative;
    cursor: grab;
}

.brand-owl-carousel:active {
    cursor: grabbing;
}

.brand-item {
    padding: 10px;
    text-align: center;
    transition: transform 0.3s ease;
}


/* Brand image styling */
.brand-item img {
    max-width: 100%;
    height: auto;
    max-height: 80px;
    object-fit: contain;
    filter: grayscale(50%);
    opacity: 0.7;
    transition: all 0.3s ease;
    border-radius: 8px;
    padding: 10px;
    background: rgba(255, 255, 255, 0.1);
}

.brand-item:hover img {
    filter: grayscale(0%);
    opacity: 1;
    transform: scale(1.05);
    background: rgba(255, 255, 255, 0.2);
}

/* Fallback for missing images */
.brand-item img[style*="display: none"] + .brand-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 80px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 2px solid #dee2e6;
    border-radius: 8px;
    color: #495057;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
}

.brand-fallback {
    display: none;
}

.brand-owl-stage-outer {
    overflow: hidden;
}

.brand-owl-stage {
    display: flex;
    transition: all 0.25s ease;
    overflow-x: auto;
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
}

.brand-owl-item {
    min-width: 162px;
    transition: all 0.3s ease;
    flex-shrink: 0;
}

/* Fallback for when Owl Carousel is not loaded */
.brand-owl-carousel .brand-owl-stage {
    display: flex;
    gap: 15px;
    padding: 10px 0;
    overflow-x: auto;
    scroll-behavior: smooth;
    /* Hide scrollbar */
    -ms-overflow-style: none;  /* IE and Edge */
    scrollbar-width: none;  /* Firefox */
}

.brand-owl-carousel .brand-owl-stage::-webkit-scrollbar {
    display: none;  /* Chrome, Safari and Opera */
}

.brand-owl-carousel .brand-owl-item {
    flex: 0 0 auto;
    width: 162px;
    min-width: 162px;
}

/* When Owl Carousel is loaded, override the fallback styles */
.brand-owl-carousel.owl-loaded .brand-owl-stage {
    display: block;
    overflow: visible;
    padding: 0;
}

.brand-owl-carousel.owl-loaded .brand-owl-item {
    width: auto;
    min-width: auto;
}

.brand-owl-item.active.center .brand-item img {
    filter: grayscale(0%);
    opacity: 1;
    transform: scale(1.1);
}

.brand-owl-nav {
    position: absolute;
    top: 50%;
    width: 100%;
    transform: translateY(-50%);
    display: flex;
    justify-content: space-between;
    z-index: 1;
}

.brand-owl-prev, 
.brand-owl-next {
    background-color: rgba(255, 255, 255, 0.7);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: #333;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.brand-owl-prev:hover, 
.brand-owl-next:hover {
    background-color: rgba(255, 255, 255, 0.9);
}

.brand-owl-dots {
    text-align: center;
    margin-top: 15px;
}

.brand-owl-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    margin: 0 5px;
    border-radius: 50%;
    background-color: #ddd;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.brand-owl-dot.active {
    background-color: #888;
    transform: scale(1.2);
}

/* Responsive adjustments for carousel */
@media (max-width: 1200px) {
    .brand-container {
        max-width: 100%;
        padding: 0 20px;
    }
}

@media (max-width: 992px) {
    .brand-owl-nav {
        display: none;
    }
    
    .brand-section {
        padding: 30px 0;
    }
}

@media (max-width: 768px) {
    .brand-section {
        padding: 25px 0;
    }
    
    .brand-item {
        padding: 5px;
    }
    
    .brand-owl-item {
        min-width: 120px;
    }
}

@media (max-width: 480px) {
    .brand-section {
        padding: 20px 0;
    }
    
    .brand-item {
        padding: 3px;
    }
    
    .brand-owl-item {
        min-width: 100px;
    }
}

</style>


    <!-- Brand Carousel Section đã được tách ra thành component riêng: logo-doi-tac.blade.php -->

    <footer class="phusa-footer-wrapper">
        <!-- Contact Section -->
        <div class="phusa-contact-section">
            <div class="phusa-contact-container">
                <h2 class="phusa-contact-title"><?php echo e(__('messages.footer.contact_us')); ?></h2>

                <div class="phusa-contact-grid">
                <!-- Địa chỉ -->
                <div class="phusa-contact-item">
                    <div class="phusa-contact-icon">
                        <img src="https://c.animaapp.com/B1pFyg11/img/line-md-phone-1.svg" alt="<?php echo e(__('messages.footer.location_icon')); ?>">
                    </div>
                    <div class="phusa-contact-label"><?php echo e(__('messages.footer.address')); ?></div>
                    <div class="phusa-contact-text">
                        <?php echo e($system['contact_address'] ?? ''); ?>

                    </div>
                </div>

                <!-- Email -->
                <div class="phusa-contact-item">
                    <div class="phusa-contact-icon">
                        <img src="https://c.animaapp.com/B1pFyg11/img/material-symbols-mail-outline.svg" alt="<?php echo e(__('messages.footer.email_icon')); ?>">
                    </div>
                    <div class="phusa-contact-label"><?php echo e(__('messages.footer.email')); ?></div>
                    <div class="phusa-contact-text">
                        <?php echo e($system['contact_email'] ?? ''); ?>

                    </div>
                </div>

                <!-- Hotline -->
                <div class="phusa-contact-item">
                    <div class="phusa-contact-icon">
                        <img src="https://c.animaapp.com/B1pFyg11/img/line-md-phone.svg" alt="<?php echo e(__('messages.footer.phone_icon')); ?>">
                    </div>
                    <div class="phusa-contact-label"><?php echo e(__('messages.footer.hotline')); ?></div>
                    <div class="phusa-contact-text">
                        <?php echo e($system['contact_hotline'] ?? ''); ?>

                    </div>
                </div>

                <!-- Giờ làm việc -->
                <div class="phusa-contact-item">
                    <div class="phusa-contact-icon">
                        <img src="https://c.animaapp.com/B1pFyg11/img/mdi-clock-outline.svg" alt="<?php echo e(__('messages.footer.clock_icon')); ?>">
                    </div>
                    <div class="phusa-contact-label"><?php echo e(__('messages.footer.working_hours')); ?></div>
                    <div class="phusa-contact-text">
                        <?php echo $system['contact_working_hours'] ?? ''; ?>

                    </div>
                </div>
                </div>
            </div>
        </div>

        
        <!-- Newsletter Section -->
        <div class="phusa-newsletter-section">
            <div class="phusa-newsletter-container">
                <div class="phusa-newsletter-icon">
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" stroke="#1a1f4d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="#5b8fb9"/>
                        <polyline points="22,6 12,13 2,6" stroke="#1a1f4d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                    </svg>
                </div>
                <div class="phusa-newsletter-content">
                    <p class="phusa-newsletter-text"><?php echo e(__('messages.footer.subscribe_text')); ?></p>
                    <div class="phusa-newsletter-form">
                        <input type="email" id="newsletterEmail" class="phusa-newsletter-input" placeholder="<?php echo e(__('messages.footer.input_email_placeholder')); ?>" />
                        <button id="newsletterSubmitBtn" class="phusa-newsletter-button"><?php echo e(__('messages.footer.confirm_button')); ?></button>
                    </div>
                </div>
            </div>
            <div id="newsletterMessage" style="display: none; margin-top: 15px; padding: 12px 16px; border-radius: 8px; font-size: 14px; text-align: center; font-family: 'Instrument Sans', Helvetica, Arial, sans-serif; max-width: 1400px; margin-left: auto; margin-right: auto; padding-left: 30px; padding-right: 30px;"></div>
            </div>
        </div>


        <!-- Footer Main -->
        <div class="phusa-footer-main">
            <div class="phusa-footer-content">
                <?php
                    $footerMenu = isset($menu['footer-menu']) && is_array($menu['footer-menu']) ? $menu['footer-menu'] : [];
                    $currentLanguageId = getCurrentLanguageId();
                ?>

                <?php if(!empty($footerMenu)): ?>
                    
                    <?php $__currentLoopData = $footerMenu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $column): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $columnLanguage = $column['item']->languages->where('id', $currentLanguageId)->first() ?: $column['item']->languages->first();
                            $columnName = $columnLanguage->pivot->name ?? '';
                            $columnUrl = $columnLanguage->pivot->canonical ?? '';
                            $children = $column['children'] ?? [];
                        ?>
                        <div class="phusa-footer-column">
                            <h3><?php echo e($columnName); ?></h3>
                            <ul class="phusa-footer-links">
                                <?php if(!empty($children)): ?>
                                    <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $childLanguage = $child['item']->languages->where('id', $currentLanguageId)->first() ?: $child['item']->languages->first();
                                            $childName = $childLanguage->pivot->name ?? '';
                                            $childCanonical = $childLanguage->pivot->canonical ?? '';
                                            $childUrl = write_url($childCanonical, true, true);
                                        ?>
                                        <li><a href="<?php echo e($childUrl); ?>"><?php echo e($childName); ?></a></li>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="phusa-footer-bottom">
            <p class="phusa-copyright"><?php echo e($system['homepage_copyright'] ?? ''); ?></p>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <div class="phusa-scroll-top" id="phusaScrollTop">
        <svg viewBox="0 0 24 24">
            <path d="M18 15l-6-6-6 6" />
        </svg>
    </div>

    <script>
        // Scroll to Top Button Functionality
        function initScrollTopButton() {
            const scrollTopBtn = document.getElementById('phusaScrollTop');
            if (!scrollTopBtn) {
                console.warn('Scroll to top button not found');
                return;
            }
            
            // Force initial styles to ensure button exists in DOM properly
            scrollTopBtn.style.position = 'fixed';
            scrollTopBtn.style.zIndex = '10002';
            scrollTopBtn.style.display = 'flex';
            
            function getScrollY() {
                return window.scrollY || 
                       window.pageYOffset || 
                       document.documentElement.scrollTop || 
                       document.body.scrollTop || 
                       0;
            }
            
            function updateScrollButton() {
                const scrollY = getScrollY();
                const docHeight = Math.max(
                    document.body.scrollHeight,
                    document.body.offsetHeight,
                    document.documentElement.clientHeight,
                    document.documentElement.scrollHeight,
                    document.documentElement.offsetHeight
                );
                const windowHeight = window.innerHeight || document.documentElement.clientHeight;
                
                const isAtTop = scrollY <= 50;
                const isAtBottom = (scrollY + windowHeight) >= (docHeight - 200);
                const shouldShow = !isAtTop && (scrollY > 300 || isAtBottom);
                
                if (shouldShow) {
                    scrollTopBtn.classList.add('show');
                    scrollTopBtn.style.opacity = '1';
                    scrollTopBtn.style.visibility = 'visible';
                    scrollTopBtn.style.pointerEvents = 'auto';
                } else {
                    scrollTopBtn.classList.remove('show');
                    scrollTopBtn.style.opacity = '0';
                    scrollTopBtn.style.visibility = 'hidden';
                    scrollTopBtn.style.pointerEvents = 'none';
                }
            }
            
            // Cập nhật trạng thái ban đầu
            updateScrollButton();
            
            // Show/hide button based on scroll position with multiple event listeners
            let ticking = false;
            function handleScroll() {
                if (!ticking) {
                    requestAnimationFrame(() => {
                        updateScrollButton();
                        ticking = false;
                    });
                    ticking = true;
                }
            }
            
            window.addEventListener('scroll', handleScroll, { passive: true });
            document.addEventListener('scroll', handleScroll, { passive: true });
            
            // Also check on wheel event
            window.addEventListener('wheel', function() {
                setTimeout(updateScrollButton, 50);
            }, { passive: true });
            
            // Check on touch events for mobile
            window.addEventListener('touchmove', function() {
                setTimeout(updateScrollButton, 50);
            }, { passive: true });
            
            // Check on resize
            window.addEventListener('resize', updateScrollButton, { passive: true });
            
            // Smooth scroll to top
            scrollTopBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Force scroll to top immediately as backup
                setTimeout(function() {
                    document.documentElement.scrollTop = 0;
                    document.body.scrollTop = 0;
                    // Trigger scroll event để updateCurrentSection() được gọi
                    window.dispatchEvent(new Event('scroll'));
                }, 100);
                // Đảm bảo cập nhật sau khi scroll hoàn tất
                setTimeout(function() {
                    window.dispatchEvent(new Event('scroll'));
                    updateScrollButton();
                }, 600);
            });
            
            // Continuous check using RAF to ensure button shows when at bottom
            function continuousCheck() {
                updateScrollButton();
                requestAnimationFrame(continuousCheck);
            }
            continuousCheck();
            
            console.log('Scroll to top button initialized successfully');
        }
        
        // Khởi tạo
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initScrollTopButton);
        } else {
            initScrollTopButton();
        }
        
        // Also init after a delay to ensure all CSS is loaded
        setTimeout(initScrollTopButton, 500);
        
        // Brand Carousel Script
        const brandCarousel = document.querySelector('.brand-owl-carousel');
        
        // Check if images are loading
        const brandImages = document.querySelectorAll('.brand-item img');
        brandImages.forEach((img, index) => {
            img.addEventListener('load', function() {
                // Image loaded successfully
            });
            img.addEventListener('error', function() {
                this.style.display = 'none';
                const fallback = this.nextElementSibling;
                if (fallback) {
                    fallback.style.display = 'flex';
                }
            });
        });
        
        // Initialize carousel
        if (typeof $ !== 'undefined' && $.fn.owlCarousel) {
            // Initialize Owl Carousel
            $('.brand-owl-carousel').owlCarousel({
                loop: true,
                margin: 15,
                nav: false,
                dots: false,
                autoplay: true,
                autoplayTimeout: 3000,
                autoplayHoverPause: true,
                rtl: false, // Ensure left-to-right movement
                responsive: {
                    0: {
                        items: 2
                    },
                    576: {
                        items: 3
                    },
                    768: {
                        items: 5
                    },
                    992: {
                        items: 7
                    },
                    1200: {
                        items: 8
                    }
                }
            });
        } else {
            // Fallback: Smooth infinite scroll from right to left
            if (brandCarousel) {
                const stage = brandCarousel.querySelector('.brand-owl-stage');
                if (stage) {
                    let isPaused = false;
                    let scrollSpeed = 1; // Pixels per frame
                    
                    // Smooth auto scroll function - always moving right to left
                    function smoothScroll() {
                        if (!isPaused) {
                            stage.scrollLeft += scrollSpeed;
                            
                            // Reset to beginning when reaching the end
                            if (stage.scrollLeft >= stage.scrollWidth - stage.clientWidth) {
                                stage.scrollLeft = 0;
                            }
                        }
                        requestAnimationFrame(smoothScroll);
                    }
                    
                    // Start smooth scrolling
                    smoothScroll();
                    
                    // Pause on hover
                    brandCarousel.addEventListener('mouseenter', () => isPaused = true);
                    brandCarousel.addEventListener('mouseleave', () => isPaused = false);
                }
            }
        }
        
        // Newsletter Subscription Form Handler (giữ thiết kế input-container)
        document.addEventListener('DOMContentLoaded', function() {
            const newsletterEmail = document.getElementById('newsletterEmail');
            const newsletterSubmitBtn = document.getElementById('newsletterSubmitBtn');
            const newsletterMessage = document.getElementById('newsletterMessage');
            
            if (newsletterSubmitBtn && newsletterEmail) {
                // Xử lý click button
                newsletterSubmitBtn.addEventListener('click', async function(e) {
                    e.preventDefault();
                    await handleNewsletterSubmit();
                });
                
                // Xử lý Enter key trong input
                newsletterEmail.addEventListener('keypress', async function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        await handleNewsletterSubmit();
                    }
                });
            }
            
            async function handleNewsletterSubmit() {
                const email = newsletterEmail.value.trim();
                
                // Basic validation
                if (!email) {
                    showMessage('<?php echo e(__('messages.footer.email_required')); ?>', 'error');
                    newsletterEmail.focus();
                    return;
                }
                
                // Email format validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    showMessage('<?php echo e(__('messages.footer.invalid_email')); ?>', 'error');
                    newsletterEmail.focus();
                    return;
                }
                
                // Disable button and show loading
                newsletterSubmitBtn.disabled = true;
                const originalText = newsletterSubmitBtn.textContent;
                newsletterSubmitBtn.textContent = '<?php echo e(__('messages.footer.processing')); ?>';
                
                try {
                    const response = await fetch('<?php echo e(route("fe.newsletter.subscribe")); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({ email: email })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage(data.message || '<?php echo e(__('messages.footer.subscribe_success')); ?>', 'success');
                        newsletterEmail.value = '';
                    } else {
                        showMessage(data.message || '<?php echo e(__('messages.error.occurred')); ?>', 'error');
                    }
                } catch (error) {
                    console.error('Newsletter subscription error:', error);
                    showMessage('<?php echo e(__('messages.error.network_error')); ?>', 'error');
                } finally {
                    // Re-enable button
                    newsletterSubmitBtn.disabled = false;
                    newsletterSubmitBtn.textContent = originalText;
                }
            }
            
            function showMessage(message, type) {
                if (!newsletterMessage) return;
                
                newsletterMessage.textContent = message;
                newsletterMessage.style.display = 'block';
                newsletterMessage.style.opacity = '0';
                newsletterMessage.style.transform = 'translateY(-10px)';
                
                // Set color based on type
                if (type === 'success') {
                    newsletterMessage.style.backgroundColor = 'rgba(212, 237, 218, 0.95)';
                    newsletterMessage.style.color = '#155724';
                    newsletterMessage.style.border = '2px solid #c3e6cb';
                } else {
                    newsletterMessage.style.backgroundColor = 'rgba(248, 215, 218, 0.95)';
                    newsletterMessage.style.color = '#721c24';
                    newsletterMessage.style.border = '2px solid #f5c6cb';
                }
                
                // Animate in
                setTimeout(function() {
                    newsletterMessage.style.transition = 'all 0.3s ease';
                    newsletterMessage.style.opacity = '1';
                    newsletterMessage.style.transform = 'translateY(0)';
                }, 10);
                
                // Auto hide after 5 seconds with fade out
                setTimeout(function() {
                    newsletterMessage.style.transition = 'all 0.3s ease';
                    newsletterMessage.style.opacity = '0';
                    newsletterMessage.style.transform = 'translateY(-10px)';
                    setTimeout(function() {
                        newsletterMessage.style.display = 'none';
                    }, 300);
                }, 5000);
            }
        });
    </script><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/component/phusa/footer.blade.php ENDPATH**/ ?>