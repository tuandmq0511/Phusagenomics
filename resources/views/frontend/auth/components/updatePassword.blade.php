<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <base href="{{ config('app.url') }}" />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ $system['homepage_favicon'] }}" type="image/png" sizes="30x30">
    <title>{{ $seo['meta_title'] ?? __('messages.auth.update_password') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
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

        .update-password-container {
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }

        .update-password-background {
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

        .update-password-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            animation: slideUp 0.8s ease-out;
            max-width: 500px;
            width: 100%;
            margin: 0 20px;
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

        .update-password-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0D0C55, #72ACD6, #F4763E);
        }

        .update-password-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .update-password-icon {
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

        .update-password-icon i {
            font-size: 32px;
            color: white;
        }

        .update-password-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 8px;
        }

        .update-password-subtitle {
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

        .password-strength {
            margin-top: 8px;
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
            display: none;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .password-strength.weak .password-strength-bar {
            width: 33%;
            background: #e53e3e;
        }

        .password-strength.medium .password-strength-bar {
            width: 66%;
            background: #f6ad55;
        }

        .password-strength.strong .password-strength-bar {
            width: 100%;
            background: #48bb78;
        }

        .password-strength-text {
            font-size: 12px;
            margin-top: 4px;
            font-weight: 500;
        }

        .password-strength.weak .password-strength-text {
            color: #e53e3e;
        }

        .password-strength.medium .password-strength-text {
            color: #f6ad55;
        }

        .password-strength.strong .password-strength-text {
            color: #48bb78;
        }

        .update-password-btn {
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
            margin-top: 8px;
        }

        .update-password-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 12, 85, 0.3);
        }

        .update-password-btn:active {
            transform: translateY(0);
        }

        .update-password-btn:disabled {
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

        .update-password-footer {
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

        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }

        .back-to-login a {
            color: #0D0C55;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-to-login a:hover {
            color: #F4763E;
        }

        .modern-alert {
            border-radius: 12px;
            border: none;
            padding: 16px 20px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideDown 0.3s ease-out;
            display: flex;
            align-items: center;
            gap: 12px;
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
            background: linear-gradient(135deg, #48bb78, #68d391);
            color: #ffffff;
        }

        /* Password requirements */
        .password-requirements {
            background: rgba(13, 12, 85, 0.05);
            border-left: 3px solid #0D0C55;
            padding: 12px 16px;
            border-radius: 8px;
            margin-top: 12px;
            font-size: 14px;
        }

        .password-requirements h5 {
            font-size: 14px;
            font-weight: 600;
            color: #0D0C55;
            margin-bottom: 8px;
        }

        .password-requirements ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .password-requirements li {
            padding: 4px 0;
            color: #4a5568;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .password-requirements li i {
            font-size: 12px;
            color: #cbd5e0;
            transition: color 0.3s ease;
        }

        .password-requirements li.valid i {
            color: #48bb78;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .update-password-card {
                margin: 20px;
                padding: 30px 20px;
            }

            .update-password-title {
                font-size: 24px;
            }

            .modern-input {
                padding: 14px 16px;
                font-size: 16px;
            }

            .shape {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .update-password-container {
                padding: 10px 0;
            }

            .update-password-card {
                margin: 10px;
                padding: 24px 16px;
            }

            .update-password-icon {
                width: 60px;
                height: 60px;
            }

            .update-password-icon i {
                font-size: 30px;
            }

            .update-password-title {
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
        
        .update-password-btn.loading {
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
        .update-password-btn {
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
</head>

<body>
    <div class="update-password-container">
        <div class="update-password-background">
            <div class="floating-shapes">
                <div class="shape shape-1"></div>
                <div class="shape shape-2"></div>
                <div class="shape shape-3"></div>
                <div class="shape shape-4"></div>
            </div>
        </div>
        
        <div class="update-password-card">
            @if(session('error'))
                <div class="alert-danger modern-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    {{ session('error') }}
                </div>
            @endif
            @if(session('success'))
                <div class="alert-success modern-alert">
                    <i class="fas fa-check-circle"></i>
                    {{ session('success') }}
                </div>
            @endif
            
            <div class="update-password-header">
                <div class="update-password-icon">
                    <i class="fas fa-key"></i>
                </div>
                <h2 class="update-password-title">{{ __('messages.auth.update_password') }}</h2>
                <p class="update-password-subtitle">{{ __('messages.auth.update_password_subtitle') }}</p>
            </div>
            
            <form method="POST" action="{{ route('customer.password.update') }}" id="updatePasswordForm">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="token" value="{{ $token }}">
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i>
                        {{ __('messages.auth_customer_edit.new_password') }}
                    </label>
                    <div class="input-wrapper">
                    <input 
                        type="password" 
                        name="password"
                            placeholder="{{ __('messages.auth.update_password_new_placeholder') }}"
                            class="modern-input"
                            id="passwordInput"
                        required
                            minlength="8">
                        <button type="button" class="password-toggle" id="passwordToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="password-strength-bar"></div>
                    </div>
                    <div class="password-strength-text" id="passwordStrengthText"></div>
                    @if($errors->has('password'))
                        <span class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            {{ $errors->first('password') }}
                        </span>
                    @endif
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-lock"></i>
                        {{ __('messages.auth_customer_edit.confirm_new_password') }}
                    </label>
                    <div class="input-wrapper">
                    <input 
                        type="password" 
                        name="password_confirmation"
                        placeholder="{{ __('messages.auth.update_password_confirm_placeholder') }}"
                            class="modern-input"
                            id="passwordConfirmInput"
                        required
                            minlength="8">
                        <button type="button" class="password-toggle" id="passwordConfirmToggle">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    @if($errors->has('password_confirmation'))
                        <span class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            {{ $errors->first('password_confirmation') }}
                        </span>
                    @endif
                </div>

                <div class="password-requirements">
                    <h5>{{ __('messages.auth.password_requirements_title') }}</h5>
                    <ul id="passwordRequirements">
                        <li id="req-length"><i class="fas fa-circle"></i> {{ __('messages.auth.password_req_length') }}</li>
                        <li id="req-lowercase"><i class="fas fa-circle"></i> {{ __('messages.auth.password_req_lowercase') }}</li>
                        <li id="req-uppercase"><i class="fas fa-circle"></i> {{ __('messages.auth.password_req_uppercase') }}</li>
                        <li id="req-number"><i class="fas fa-circle"></i> {{ __('messages.auth.password_req_number') }}</li>
                    </ul>
                </div>

                <button type="submit" class="update-password-btn" id="updatePasswordBtn">
                    <span class="btn-text">
                        <i class="fas fa-check"></i>
                        {{ __('messages.auth.update_password') }}
                    </span>
                    <span class="btn-loading" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i>
                        {{ __('messages.auth.update_password_processing') }}
                    </span>
                </button>
            </form>
            
            <div class="update-password-footer">
                <div class="divider">
                    <span>{{ __('messages.auth.divider_or') }}</span>
                </div>
                <div class="back-to-login">
                    <a href="{{ route('fe.auth.login') }}">
                        <i class="fas fa-arrow-left"></i>
                        {{ __('messages.auth.back_to_login') }}
                    </a>
                </div>
                </div>
        </div>
    </div>

    <script>
        const updatePasswordI18n = {
            strengthWeak: @json(__('messages.auth.password_strength_weak')),
            strengthMedium: @json(__('messages.auth.password_strength_medium')),
            strengthStrong: @json(__('messages.auth.password_strength_strong')),
            alertMismatch: @json(__('messages.auth.alert_password_confirm_mismatch')),
            mismatchInline: @json(__('messages.auth.validation_password_mismatch_inline')),
        };
        document.addEventListener('DOMContentLoaded', function() {
            // Password toggle functionality
            const passwordInput = document.getElementById('passwordInput');
            const passwordToggle = document.getElementById('passwordToggle');
            const passwordConfirmInput = document.getElementById('passwordConfirmInput');
            const passwordConfirmToggle = document.getElementById('passwordConfirmToggle');
            const passwordStrength = document.getElementById('passwordStrength');
            const passwordStrengthText = document.getElementById('passwordStrengthText');
            
            // Toggle password visibility
            if (passwordToggle && passwordInput) {
                passwordToggle.addEventListener('click', function() {
                    const icon = this.querySelector('i');
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            }
            
            if (passwordConfirmToggle && passwordConfirmInput) {
                passwordConfirmToggle.addEventListener('click', function() {
                    const icon = this.querySelector('i');
                    if (passwordConfirmInput.type === 'password') {
                        passwordConfirmInput.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        passwordConfirmInput.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            }
            
            // Password strength checker
            function checkPasswordStrength(password) {
                let strength = 0;
                const requirements = {
                    length: password.length >= 8,
                    lowercase: /[a-z]/.test(password),
                    uppercase: /[A-Z]/.test(password),
                    number: /[0-9]/.test(password)
                };
                
                // Update requirements UI
                document.getElementById('req-length').classList.toggle('valid', requirements.length);
                document.getElementById('req-lowercase').classList.toggle('valid', requirements.lowercase);
                document.getElementById('req-uppercase').classList.toggle('valid', requirements.uppercase);
                document.getElementById('req-number').classList.toggle('valid', requirements.number);
                
                // Calculate strength
                if (requirements.length) strength++;
                if (requirements.lowercase) strength++;
                if (requirements.uppercase) strength++;
                if (requirements.number) strength++;
                
                // Update strength meter
                passwordStrength.style.display = password.length > 0 ? 'block' : 'none';
                passwordStrength.className = 'password-strength';
                
                if (strength <= 2) {
                    passwordStrength.classList.add('weak');
                    passwordStrengthText.textContent = updatePasswordI18n.strengthWeak;
                    passwordStrengthText.style.display = password.length > 0 ? 'block' : 'none';
                } else if (strength === 3) {
                    passwordStrength.classList.add('medium');
                    passwordStrengthText.textContent = updatePasswordI18n.strengthMedium;
                    passwordStrengthText.style.display = 'block';
                } else if (strength === 4) {
                    passwordStrength.classList.add('strong');
                    passwordStrengthText.textContent = updatePasswordI18n.strengthStrong;
                    passwordStrengthText.style.display = 'block';
                } else {
                    passwordStrengthText.style.display = 'none';
                }
                
                return strength;
            }
            
            if (passwordInput) {
                passwordInput.addEventListener('input', function() {
                    checkPasswordStrength(this.value);
                });
            }
            
            // Form submission with loading state
            const updatePasswordForm = document.getElementById('updatePasswordForm');
            const updatePasswordBtn = document.getElementById('updatePasswordBtn');
            const btnText = updatePasswordBtn.querySelector('.btn-text');
            const btnLoading = updatePasswordBtn.querySelector('.btn-loading');
            
            if (updatePasswordForm && updatePasswordBtn) {
                updatePasswordForm.addEventListener('submit', function(e) {
                    // Validate passwords match
                    if (passwordInput.value !== passwordConfirmInput.value) {
                        e.preventDefault();
                        alert(updatePasswordI18n.alertMismatch);
                        return false;
                    }
                    
                    // Show loading state
                    updatePasswordBtn.disabled = true;
                    btnText.style.display = 'none';
                    btnLoading.style.display = 'flex';
                    updatePasswordBtn.classList.add('loading');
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
            
            // Real-time password confirmation validation
            if (passwordConfirmInput) {
                passwordConfirmInput.addEventListener('input', function() {
                    const wrapper = this.parentElement;
                    if (this.value && this.value !== passwordInput.value) {
                        wrapper.classList.add('error');
                        if (!wrapper.querySelector('.validation-error')) {
                            const errorDiv = document.createElement('div');
                            errorDiv.className = 'validation-error';
                            errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + updatePasswordI18n.mismatchInline;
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
        });
    </script>
</body>

</html>
