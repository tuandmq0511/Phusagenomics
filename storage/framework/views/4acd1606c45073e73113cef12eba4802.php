<!DOCTYPE html>
<html lang="vi">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Phù Sa Genomics</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo e(asset('backend/css/bootstrap.min.css')); ?>" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 50%, #F4763E 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-main-wrapper {
            display: flex;
            flex-direction: row;
            align-items: stretch;
            justify-content: center;
            background: rgba(255,255,255,0.97);
            border-radius: 32px;
            box-shadow: 0 16px 48px rgba(102,126,234,0.15);
            padding: 0;
            max-width: 900px;
            width: 100%;
            min-height: 520px;
            overflow: hidden;
        }

        .login-illustration {
            flex: 1 1 0;
            min-width: 320px;
            max-width: 540px;
            background: linear-gradient(135deg, #e0e7ff 0%, #fff 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 64px 32px;
            border-right: 1.5px solid #f0f0f0;
        }

        .illustration-caption h2 {
            color: #0D0C55;
            font-size: 2.8rem;
            font-weight: 700;
            margin-bottom: 25px;
            text-align: center;
        }

        .illustration-caption p {
            color: #555;
            font-size: 1.3rem;
            line-height: 1.7;
            margin-bottom: 18px;
            text-align: left;
        }

        .login-form-modern {
            flex: 1 1 0;
            min-width: 320px;
            max-width: 420px;
            padding: 64px 48px;
            background: transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .login-logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 20px rgba(13, 12, 85, 0.3);
        }

        .login-logo i {
            font-size: 2.5rem;
            color: white;
        }

        .modern-login-title {
            font-size: 2.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
            letter-spacing: 0.5px;
        }

        .login-subtitle {
            color: #666;
            font-size: 1.3rem;
            margin: 0;
        }

        .modern-form-group {
            margin-bottom: 24px;
            width: 100%;
            position: relative;
        }

        .modern-form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            display: block;
            font-size: 1.2rem;
        }

        .modern-form-label i {
            margin-right: 10px;
            color: #0D0C55;
            font-size: 1.1rem;
        }

        .input-wrapper {
            position: relative;
            width: 100%;
        }

        .modern-form-control {
            width: 100%;
            padding: 18px 22px;
            border-radius: 12px;
            border: 2px solid #e1e5e9;
            font-size: 1.3rem;
            background: rgba(255,255,255,0.8);
            margin-bottom: 4px;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .input-wrapper .modern-form-control {
            padding-right: 55px;
        }

        .modern-form-control:focus {
            border: 2px solid #0D0C55;
            outline: none;
            background: white;
            box-shadow: 0 0 0 4px rgba(13, 12, 85, 0.1);
            transform: translateY(-2px);
        }

        .password-toggle {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #718096;
            cursor: pointer;
            padding: 10px;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #0D0C55;
        }

        .password-toggle i {
            font-size: 1.3rem;
        }

        .remember-me-group {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .remember-me-checkbox {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            position: relative;
            padding-left: 40px;
            font-size: 1.2rem;
            color: #4a5568;
        }

        .remember-me-checkbox input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }

        .checkmark {
            position: absolute;
            left: 0;
            height: 26px;
            width: 26px;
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

        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
            left: 8px;
            top: 3px;
            width: 7px;
            height: 13px;
            border: solid white;
            border-width: 0 3px 3px 0;
            transform: rotate(45deg);
        }

        .remember-me-checkbox input:checked ~ .checkmark:after {
            display: block;
        }

        .remember-text {
            font-weight: 500;
            color: #4a5568;
            transition: color 0.3s ease;
        }

        .remember-me-checkbox:hover .remember-text {
            color: #0D0C55;
        }

        .modern-btn {
            width: 100%;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            color: #fff;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            padding: 18px 0;
            font-size: 1.4rem;
            margin-top: 20px;
            margin-bottom: 25px;
            box-shadow: 0 8px 20px rgba(13, 12, 85, 0.3);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .modern-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .modern-btn:hover::before {
            left: 100%;
        }

        .modern-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(13, 12, 85, 0.4);
        }

        .modern-btn i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .modern-text-danger {
            color: #F4763E;
            font-size: 1.1rem;
            margin-top: 6px;
            display: block;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 1.1rem;
            width: 100%;
        }

        .alert-danger {
            background-color: #fed7d7;
            color: #c53030;
            border: 1px solid #feb2b2;
        }

        .alert-success {
            background-color: #c6f6d5;
            color: #2f855a;
            border: 1px solid #9ae6b4;
        }

        .alert i {
            margin-right: 10px;
            font-size: 1.1rem;
        }

        .footer-text {
            text-align: center;
            color: #666;
            font-size: 1.1rem;
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .login-main-wrapper {
                flex-direction: column;
                max-width: 100%;
                margin: 20px;
            }
            
            .login-illustration {
                border-right: none;
                border-bottom: 1.5px solid #f0f0f0;
                padding: 40px 20px;
            }
            
            .login-form-modern {
                padding: 40px 20px;
            }
            
            .modern-login-title {
                font-size: 2.4rem;
            }
            
            .illustration-caption h2 {
                font-size: 2.4rem;
            }
            
            .illustration-caption p {
                font-size: 1.2rem;
            }
        }
    </style>
    </head>

<body>
    <div class="login-main-wrapper">
        <div class="login-illustration">
            <div class="illustration-caption">
                <h2>Admin Dashboard</h2>
                <p>Chào mừng bạn đến với Bảng điều khiển Quản trị!</p>
                <p>Vui lòng đăng nhập để truy cập và quản lý các chức năng cốt lõi của trang web.</p>
                <p>Tại đây, bạn có thể theo dõi hiệu suất, cập nhật nội dung, quản lý người dùng và nhiều hơn nữa.</p>
                <p>Hãy đảm bảo rằng thông tin đăng nhập của bạn được bảo mật và chỉ những người có thẩm quyền mới được truy cập.</p>
                <p>Hãy bắt đầu và giữ cho hoạt động của bạn luôn suôn sẻ!</p>
            </div>
        </div>
        
        <div class="login-form-modern">
            <?php if(session('error')): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo e(session('error')); ?>

                </div>
            <?php endif; ?>
            
            <?php if(session('success')): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>
            
            <form method="post" class="modern-form" action="<?php echo e(route('auth.login')); ?>" id="adminLoginForm">
                <?php echo csrf_field(); ?>
                
                <div class="login-header">
                    <div class="login-logo">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h2 class="modern-login-title">Đăng nhập Admin</h2>
                    <p class="login-subtitle">Đăng nhập để vào trang quản trị</p>
                </div>
                
                <div class="modern-form-group">
                    <label class="modern-form-label">
                        <i class="fas fa-envelope"></i>
                        Email
                    </label>
                                <input 
                                    type="text" 
                                    name="email"
                        class="modern-form-control" 
                        placeholder="Nhập email của bạn" 
                        autofocus
                                    value="<?php echo e(old('email')); ?>"
                                >
                                <?php if($errors->has('email')): ?>
                        <span class="modern-text-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo e($errors->first('email')); ?>

                        </span>
                                <?php endif; ?>
                            </div>
                
                <div class="modern-form-group">
                    <label class="modern-form-label">
                        <i class="fas fa-lock"></i>
                        Mật khẩu
                    </label>
                    <div class="input-wrapper">
                                <input 
                                    type="password" 
                                    name="password"
                            id="password"
                            class="modern-form-control" 
                            placeholder="Nhập mật khẩu của bạn" 
                        >
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                    <?php if($errors->has('password')): ?>
                        <span class="modern-text-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo e($errors->first('password')); ?>

                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="remember-me-group">
                    <label class="remember-me-checkbox">
                        <input type="checkbox" name="remember" value="1" <?php echo e(old('remember') ? 'checked' : ''); ?>>
                        <span class="checkmark"></span>
                        <span class="remember-text">Ghi nhớ đăng nhập</span>
                    </label>
                </div>
                
                <button type="submit" class="modern-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    Đăng nhập
                </button>
            </form>
            
            <div class="footer-text">
                <small>&copy; 2024 Phù Sa Genomics. Tất cả quyền được bảo lưu.</small>
            </div>
        </div>
    </div>

    <script src="<?php echo e(asset('backend/js/jquery-2.1.1.js')); ?>"></script>
    <script src="<?php echo e(asset('backend/js/bootstrap.min.js')); ?>"></script>
    
    <script>
        $(document).ready(function() {
            const STORAGE_KEY = 'phusa_admin_login';
            const loginForm = document.getElementById('adminLoginForm');
            const emailInput = loginForm ? loginForm.querySelector('input[name="email"]') : null;
            const passwordInput = loginForm ? loginForm.querySelector('input[name="password"]') : null;
            const rememberCheckbox = loginForm ? loginForm.querySelector('input[name="remember"]') : null;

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

            if (loginForm && emailInput && passwordInput && rememberCheckbox) {
                try {
                    const savedData = JSON.parse(localStorage.getItem(STORAGE_KEY));
                    if (savedData && savedData.remember) {
                        emailInput.value = savedData.email || '';
                        passwordInput.value = savedData.password ? decodeValue(savedData.password) : '';
                        rememberCheckbox.checked = true;
                    }
                } catch (error) {
                    localStorage.removeItem(STORAGE_KEY);
                }

                loginForm.addEventListener('submit', function() {
                    if (!rememberCheckbox.checked) {
                        localStorage.removeItem(STORAGE_KEY);
                        return;
                    }

                    const payload = {
                        email: emailInput.value || '',
                        password: encodeValue(passwordInput.value || ''),
                        remember: true,
                    };

                    localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
                });
            }

            // Toggle password visibility
            $('#togglePassword').click(function() {
                const passwordField = $('#password');
                const toggleIcon = $('#toggleIcon');
                
                if (passwordField.attr('type') === 'password') {
                    passwordField.attr('type', 'text');
                    toggleIcon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    passwordField.attr('type', 'password');
                    toggleIcon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
        });
    </script>
    </body>

</html>
<?php /**PATH C:\xampp\htdocs\phusa\resources\views/backend/auth/login.blade.php ENDPATH**/ ?>