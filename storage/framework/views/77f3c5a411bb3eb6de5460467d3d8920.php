<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">

<head>
    <base href="<?php echo e(config('app.url')); ?>" />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?php echo e($system['homepage_favicon']); ?>" type="image/png" sizes="30x30">
    <title><?php echo e(__('messages.auth.login_title')); ?></title>
    <?php echo $__env->make('frontend.component.tuan.lab.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('custom/lab.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('frontend/css/phusa-header.css')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        /* Override để đảm bảo header hiển thị đúng */
        .phusa-search-box input {
            background: #72ACD6 !important;
            color: white !important;
        }
        
        .phusa-search-box input::placeholder {
            color: rgba(255, 255, 255, 0.85) !important;
        }
        
        .phusa-search-box i {
            color: #fff !important;
        }
        
        .phusa-language-toggle {
            background: #72ACD6 !important;
        }
        
        .phusa-btn-login,
        .phusa-btn-cart {
            background: #72ACD6 !important;
            color: white !important;
        }
        
        .phusa-btn-login:hover,
        .phusa-btn-cart:hover {
            background: #5a8bb8 !important;
            color: white !important;
        }
        .nip-header__nav .region-primary-menu .nav .menu-item .sub-arrow:after {
            font-family: "FontAwesome";
            font-style: normal;
            font-variant: normal;
            text-transform: none;
            line-height: 1;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            content: "" !important;
            font-size: 12px;
            font-weight: 300;
            display: none;
        }

        .layout-wrap {
            overflow: visible !important;
        }

        .footer-contact p {
            color: #111111 !important;
            font-size: 16px !important;
            margin-bottom: 0rem !important;
        }

        /* Modern Login Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 50%, #F4763E 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .login-container {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }

        .login-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 50%, #F4763E 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .shape-1 {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 120px;
            height: 120px;
            top: 60%;
            right: 10%;
            animation-delay: 2s;
        }

        .shape-3 {
            width: 60px;
            height: 60px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }

        .shape-4 {
            width: 100px;
            height: 100px;
            top: 30%;
            right: 30%;
            animation-delay: 1s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0D0C55, #72ACD6, #F4763E);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #0D0C55, #72ACD6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 20px rgba(13, 12, 85, 0.3);
        }

        .login-icon i {
            font-size: 32px;
            color: white;
        }

        .login-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 8px;
        }

        .login-subtitle {
            color: #718096;
            font-size: 16px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-label i {
            color: #0D0C55;
            width: 16px;
        }

        .input-wrapper {
            position: relative;
        }

        .modern-input {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
        }

        .modern-input:focus {
            outline: none;
            border-color: #0D0C55;
            box-shadow: 0 0 0 4px rgba(13, 12, 85, 0.1);
            background: rgba(255, 255, 255, 0.95);
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #718096;
            cursor: pointer;
            padding: 4px;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: #0D0C55;
        }

        .error-message {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #e53e3e;
            font-size: 14px;
            margin-top: 6px;
            font-weight: 500;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            gap: 12px;
            flex-wrap: wrap;
        }

        .remember-me-group {
            display: flex;
            align-items: center;
        }

        .remember-me-checkbox {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            position: relative;
            padding-left: 32px;
            font-size: 0.95rem;
            color: #4a5568;
        }

        .remember-me-checkbox input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }

        .remember-me-checkbox .checkmark {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            height: 20px;
            width: 20px;
            background-color: rgba(255,255,255,0.8);
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .remember-me-checkbox:hover .checkmark {
            background-color: rgba(255,255,255,0.95);
            border-color: #0D0C55;
        }

        .remember-me-checkbox input:checked ~ .checkmark {
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            border-color: #0D0C55;
        }

        .remember-me-checkbox .checkmark:after {
            content: "";
            position: absolute;
            display: none;
            left: 6px;
            top: 2px;
            width: 5px;
            height: 10px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        .remember-me-checkbox input:checked ~ .checkmark:after {
            display: block;
        }

        .remember-text {
            font-weight: 500;
            color: #4a5568;
            transition: color 0.3s ease;
            margin-left: 6px;
        }

        .remember-me-checkbox:hover .remember-text {
            color: #0D0C55;
        }

        .forgot-password {
            color: #0D0C55;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .forgot-password:hover {
            color: #F4763E;
            text-decoration: underline;
        }

        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #0D0C55, #72ACD6);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 12, 85, 0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .btn-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .login-footer {
            margin-top: 30px;
        }

        .divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e2e8f0;
        }

        .divider span {
            background: rgba(255, 255, 255, 0.95);
            padding: 0 16px;
            color: #718096;
            font-size: 14px;
            position: relative;
        }

        .register-link {
            text-align: center;
            color: #4a5568;
            font-size: 14px;
        }

        .register-link a {
            color: #0D0C55;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .register-link a:hover {
            color: #F4763E;
            text-decoration: underline;
        }

        .modern-alert {
            border-radius: 12px;
            border: none;
            padding: 16px 20px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-danger {
            background: linear-gradient(135deg, #F4763E, #ff9a7a);
            color: #ffffff;
        }

        .alert-success {
            background: linear-gradient(135deg, #EEFFFF, #72ACD6);
            color: #0D0C55;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-card {
                margin: 20px;
                padding: 30px 20px;
            }

            .login-title {
                font-size: 24px;
            }

            .modern-input {
                padding: 14px 16px;
                font-size: 16px;
            }

            .form-options {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }

            .shape {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 10px 0;
            }

            .login-card {
                margin: 10px;
                padding: 24px 16px;
            }

            .login-icon {
                width: 60px;
                height: 60px;
            }

            .login-icon i {
                font-size: 30px;
            }

            .login-title {
                font-size: 22px;
            }
        }

        /* Loading Animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .fa-spin {
            animation: spin 1s linear infinite;
        }

        /* Additional styles for JavaScript interactions */
        .input-wrapper.focused .form-label {
            color: #0D0C55;
        }
        
        .input-wrapper.error .modern-input {
            border-color: #F4763E;
            box-shadow: 0 0 0 4px rgba(244, 118, 62, 0.1);
        }
        
        .validation-error {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #F4763E;
            font-size: 12px;
            margin-top: 4px;
            font-weight: 500;
        }
        
        .form-label.active {
            color: #0D0C55;
            transform: translateY(-2px);
            transition: all 0.3s ease;
        }
        
        .login-btn.loading {
            background: linear-gradient(135deg, #72ACD6, #0D0C55);
        }
        
        /* Enhanced focus states */
        .modern-input:focus + .password-toggle {
            color: #0D0C55;
        }
        
        /* Smooth transitions for all interactive elements */
        .form-label,
        .modern-input,
        .password-toggle,
        .login-btn {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Hover effects for better UX */
        .input-wrapper:hover .modern-input {
            border-color: #72ACD6;
        }
        
        .input-wrapper:hover .form-label {
            color: #0D0C55;
        }
    </style>

    <?php echo $__env->make('frontend.component.tuan.lab.head', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

</head>

<body>
<?php
        $displayBanner = filter_var(config('apps.general.display_lab_booking_banner'), FILTER_VALIDATE_BOOLEAN);
        $banner = config('apps.general.lab_booking_banner');
        $banner_link = config('apps.general.lab_booking_banner_link');
        $banner_width = config('apps.general.width_lab_booking_banner', '100%');
        $banner_height = config('apps.general.height_lab_booking_banner', 'auto');
    ?>
    <?php if($displayBanner && $banner): ?>
        <div id="lab-banner-overlay" style="position:fixed;z-index:9998;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;">
            <div id="lab-banner-popup" style="position:relative;background:#fff;padding:0;border-radius:18px;box-shadow:0 8px 32px rgba(0,0,0,0.25);max-width:96vw;max-height:96vh;overflow:auto;">
                <button id="lab-banner-close" style="position:absolute;top:12px;right:16px;background:#e53935;color:#fff;border:none;border-radius:50%;width:36px;height:36px;font-size:1.6rem;cursor:pointer;z-index:2;display:flex;align-items:center;justify-content:center;">&times;</button>
                <img src="<?php echo e($banner); ?>" alt="<?php echo e(__('messages.auth.banner_ad_alt')); ?>" style="display:block;width:<?php echo e($banner_width); ?>;height:<?php echo e($banner_height); ?>;max-width:90vw;max-height:90vh;object-fit:contain;border-radius:12px;">
            </div>
        </div>
    <?php endif; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var closeBtn = document.getElementById('lab-banner-close');
            var overlay = document.getElementById('lab-banner-overlay');
            if(closeBtn && overlay) {
                closeBtn.addEventListener('click', function() {
                    overlay.style.display = 'none';
                });
            }
        });
    </script>
    <?php echo $__env->make('frontend.component.phusa.header', ['menu' => $menu ?? [], 'system' => $system ?? config('apps.general')], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    
    <!-- Modern Login Section -->
    <div class="login-container">
        <div class="login-background">
            <div class="floating-shapes">
                <div class="shape shape-1"></div>
                <div class="shape shape-2"></div>
                <div class="shape shape-3"></div>
                <div class="shape shape-4"></div>
            </div>
        </div>
        
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                    <?php if(session('error')): ?>
                        <div class="alert alert-danger modern-alert"><?php echo e(session('error')); ?></div>
                    <?php endif; ?>
                    <?php if(session('success')): ?>
                        <div class="alert alert-success modern-alert"><?php echo e(session('success')); ?></div>
                    <?php endif; ?>
                    
                    <div class="login-card">
                        <div class="login-header">
                            <div class="login-icon">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <h2 class="login-title"><?php echo e(__('messages.auth.login')); ?></h2>
                            <p class="login-subtitle"><?php echo e(__('messages.auth.login_subtitle_home')); ?></p>
                        </div>
                        
                        <form method="POST" action="<?php echo e(route('fe.auth.dologin.template')); ?>" class="login-form" id="loginForm">
                            <?php echo csrf_field(); ?>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i>
                                    <?php echo e(__('messages.auth.email')); ?>

                                </label>
                                <div class="input-wrapper">
                                    <input
                                        type="text"
                                        name="email"
                                        value=""
                                        placeholder="<?php echo e(__('messages.auth.email_placeholder')); ?>"
                                        class="form-control modern-input"
                                        required>
                                </div>
                                <?php if($errors->has('email')): ?>
                                    <span class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo e($errors->first('email')); ?>

                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i>
                                    <?php echo e(__('messages.auth.password')); ?>

                                </label>
                                <div class="input-wrapper">
                                    <input
                                        type="password"
                                        name="password"
                                        value=""
                                        placeholder="<?php echo e(__('messages.auth.password_placeholder')); ?>"
                                        class="form-control modern-input"
                                        id="passwordInput"
                                        required>
                                    <button type="button" class="password-toggle" id="passwordToggle">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <?php if($errors->has('password')): ?>
                                    <span class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?php echo e($errors->first('password')); ?>

                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="form-options">
                                <div class="remember-me-group">
                                    <label class="remember-me-checkbox">
                                        <input type="checkbox" id="remember" name="remember">
                                        <span class="checkmark"></span>
                                        <span class="remember-text"><?php echo e(__('messages.auth.remember_me')); ?></span>
                                    </label>
                                </div>
                                <a href="<?php echo e(route('forgot.customer.password')); ?>" class="forgot-password">
                                    <?php echo e(__('messages.auth.forgot_password')); ?>

                                </a>
                            </div>

                            <button type="submit" class="login-btn" id="loginBtn">
                                <span class="btn-text"><?php echo e(__('messages.auth.login')); ?></span>
                                <span class="btn-loading" style="display: none;">
                                    <i class="fas fa-spinner fa-spin"></i>
                                    <?php echo e(__('messages.auth.logging_in')); ?>

                                </span>
                            </button>
                        </form>
                        
                        <div class="login-footer">
                            <div class="divider">
                                <span><?php echo e(__('messages.auth.divider_or')); ?></span>
                            </div>
                            <p class="register-link">
                                <?php echo e(__('messages.auth.no_account')); ?>

                                <a href="<?php echo e(route('customer.register')); ?>"><?php echo e(__('messages.auth.register_now')); ?></a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php echo $__env->make('frontend.component.phusa.footer', [
        'system' => $system ?? config('apps.general'),
        'menu' => $menu ?? []
    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php echo $__env->make('frontend.component.tuan.lab.script', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <script src="<?php echo e(asset('frontend/js/phusa-header.js')); ?>"></script>
    
    <script>
        const authValidationMessages = {
            invalidEmail: <?php echo json_encode(__('messages.auth.validation_email_invalid'), 15, 512) ?>,
            passwordMin: <?php echo json_encode(__('messages.auth.validation_password_min'), 15, 512) ?>,
        };
        document.addEventListener('DOMContentLoaded', function() {
            const STORAGE_KEY = 'phusa_customer_login';
            const loginForm = document.getElementById('loginForm');
            const loginEmailInput = loginForm ? loginForm.querySelector('input[name="email"]') : null;
            const loginPasswordInput = loginForm ? loginForm.querySelector('input[name="password"]') : null;
            const loginRememberCheckbox = loginForm ? loginForm.querySelector('input[name="remember"]') : null;

            const encodeValue = (value) => {
                try {
                    return window.btoa(unescape(encodeURIComponent(value || '')));
                } catch (error) {
                    return '';
                }
            };

            const decodeValue = (value) => {
                try {
                    return decodeURIComponent(escape(window.atob(value)));
                } catch (error) {
                    return '';
                }
            };

            if (loginForm && loginEmailInput && loginPasswordInput && loginRememberCheckbox) {
                try {
                    const savedData = JSON.parse(localStorage.getItem(STORAGE_KEY));
                    if (savedData && savedData.remember) {
                        loginEmailInput.value = savedData.email || '';
                        loginPasswordInput.value = savedData.password ? decodeValue(savedData.password) : '';
                        loginRememberCheckbox.checked = true;
                    }
                } catch (error) {
                    localStorage.removeItem(STORAGE_KEY);
                }

                loginForm.addEventListener('submit', function() {
                    if (!loginRememberCheckbox.checked) {
                        localStorage.removeItem(STORAGE_KEY);
                        return;
                    }

                    const payload = {
                        email: loginEmailInput.value || '',
                        password: encodeValue(loginPasswordInput.value || ''),
                        remember: true,
                    };

                    localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
                });
            }

            // Password toggle functionality
            const passwordInput = document.getElementById('passwordInput');
            const passwordToggle = document.getElementById('passwordToggle');
            const passwordIcon = passwordToggle.querySelector('i');
            
            if (passwordToggle && passwordInput) {
                passwordToggle.addEventListener('click', function() {
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        passwordIcon.classList.remove('fa-eye');
                        passwordIcon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        passwordIcon.classList.remove('fa-eye-slash');
                        passwordIcon.classList.add('fa-eye');
                    }
                });
            }
            
            // Form submission with loading state
            const loginBtn = document.getElementById('loginBtn');
            const btnText = loginBtn.querySelector('.btn-text');
            const btnLoading = loginBtn.querySelector('.btn-loading');
            
            if (loginForm && loginBtn) {
                loginForm.addEventListener('submit', function(e) {
                    // Tránh trang đích bị ẩn: dọn overlay và overflow trước khi redirect
                    document.body.style.overflow = '';
                    document.body.classList.remove('modal-open');
                    var ob = document.getElementById('lab-banner-overlay');
                    if (ob) ob.style.display = 'none';
                    // Show loading state
                    loginBtn.disabled = true;
                    btnText.style.display = 'none';
                    btnLoading.style.display = 'flex';
                    loginBtn.classList.add('loading');
                });
            }
            
            // Input focus animations
            const inputs = document.querySelectorAll('.modern-input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.parentElement.classList.remove('focused');
                    }
                });
                
                // Check if input has value on load
                if (input.value) {
                    input.parentElement.classList.add('focused');
                }
            });
            
            // Form validation with real-time feedback
            const emailInput = document.querySelector('input[name="email"]');
            const passwordInputField = document.querySelector('input[name="password"]');
            
            function validateEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
            
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const wrapper = this.parentElement;
                    if (this.value && !validateEmail(this.value)) {
                        wrapper.classList.add('error');
                        if (!wrapper.querySelector('.validation-error')) {
                            const errorDiv = document.createElement('div');
                            errorDiv.className = 'validation-error';
                            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + authValidationMessages.invalidEmail;
                            wrapper.appendChild(errorDiv);
                        }
                    } else {
                        wrapper.classList.remove('error');
                        const errorDiv = wrapper.querySelector('.validation-error');
                        if (errorDiv) {
                            errorDiv.remove();
                        }
                    }
                });
            }
            
            if (passwordInputField) {
                passwordInputField.addEventListener('blur', function() {
                    const wrapper = this.parentElement;
                    if (this.value && this.value.length < 6) {
                        wrapper.classList.add('error');
                        if (!wrapper.querySelector('.validation-error')) {
                            const errorDiv = document.createElement('div');
                            errorDiv.className = 'validation-error';
                            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + authValidationMessages.passwordMin;
                            wrapper.appendChild(errorDiv);
                        }
                    } else {
                        wrapper.classList.remove('error');
                        const errorDiv = wrapper.querySelector('.validation-error');
                        if (errorDiv) {
                            errorDiv.remove();
                        }
                    }
                });
            }
            
            // Add floating label effect
            const labels = document.querySelectorAll('.form-label');
            labels.forEach(label => {
                const input = label.parentElement.querySelector('.modern-input');
                if (input) {
                    input.addEventListener('focus', function() {
                        label.classList.add('active');
                    });
                    
                    input.addEventListener('blur', function() {
                        if (!this.value) {
                            label.classList.remove('active');
                        }
                    });
                    
                    if (input.value) {
                        label.classList.add('active');
                    }
                }
            });
            
            // Smooth scroll to form on page load
            setTimeout(() => {
                const loginCard = document.querySelector('.login-card');
                if (loginCard) {
                    loginCard.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center' 
                    });
                }
            }, 500);
        });
    </script>
    

</body>

</html><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/auth/logintemplate.blade.php ENDPATH**/ ?>