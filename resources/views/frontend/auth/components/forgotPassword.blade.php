@extends('frontend.homepage.layout')

@section('content')
<style>
    /* Modern Forgot Password Styles - Based on Login Template */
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

    .forgot-password-container {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 0;
    }

    .forgot-password-background {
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

    .forgot-password-card {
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

    .forgot-password-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #0D0C55, #72ACD6, #F4763E);
    }

    .forgot-password-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .forgot-password-icon {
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

    .forgot-password-icon i {
        font-size: 32px;
        color: white;
    }

    .forgot-password-title {
        font-size: 28px;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 8px;
    }

    .forgot-password-subtitle {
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

    .error-message {
        display: flex;
        align-items: center;
        gap: 6px;
        color: #e53e3e;
        font-size: 14px;
        margin-top: 6px;
        font-weight: 500;
    }

    .forgot-password-btn {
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
        margin-bottom: 20px;
    }

    .forgot-password-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(13, 12, 85, 0.3);
    }

    .forgot-password-btn:active {
        transform: translateY(0);
    }

    .forgot-password-footer {
        margin-top: 30px;
    }

    .back-to-login {
        text-align: center;
        color: #4a5568;
        font-size: 14px;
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

    .brand-text {
        text-align: center;
        color: #6c757d;
        font-size: 14px;
        margin-top: 20px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .forgot-password-card {
            margin: 20px;
            padding: 30px 20px;
        }

        .forgot-password-title {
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
        .forgot-password-container {
            padding: 10px 0;
        }

        .forgot-password-card {
            margin: 10px;
            padding: 24px 16px;
        }

        .forgot-password-icon {
            width: 60px;
            height: 60px;
        }

        .forgot-password-icon i {
            font-size: 30px;
        }

        .forgot-password-title {
            font-size: 22px;
        }
    }

    /* Input focus animations */
    .input-wrapper.focused .form-label {
        color: #0D0C55;
    }
    
    .input-wrapper:hover .modern-input {
        border-color: #72ACD6;
    }
    
    .input-wrapper:hover .form-label {
        color: #0D0C55;
    }

    .form-label.active {
        color: #0D0C55;
        transform: translateY(-2px);
        transition: all 0.3s ease;
    }
</style>

<div class="forgot-password-container">
    <div class="forgot-password-background">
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
                @if(session('error'))
                    <div class="alert alert-danger modern-alert">
                        <i class="fas fa-exclamation-circle"></i>
                        {{ session('error') }}
                    </div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success modern-alert">
                        <i class="fas fa-check-circle"></i>
                        {{ session('success') }}
                    </div>
                @endif
                
                <div class="forgot-password-card">
                    <div class="forgot-password-header">
                        <div class="forgot-password-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <h2 class="forgot-password-title">{{ __('messages.auth.forgot_password_title') }}</h2>
                        <p class="forgot-password-subtitle">{{ __('messages.auth.forgot_password_subtitle') }}</p>
                    </div>
                    
                    <form action="{{ route($route) }}" method="get" class="forgot-password-form" id="forgotPasswordForm">
                        @csrf
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-envelope"></i>
                                {{ __('messages.auth.email_or_phone_label') }}
                            </label>
                            <div class="input-wrapper">
                                <input
                                    type="text"
                                    name="email_or_phone"
                                    id="emailOrPhone"
                                    value="{{ old('email_or_phone') }}"
                                    placeholder="{{ __('messages.auth.email_or_phone_placeholder') }}"
                                    class="modern-input"
                                    required>
                            </div>
                            @if($errors->has('email_or_phone'))
                                <span class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    {{ $errors->first('email_or_phone') }}
                                </span>
                            @endif
                            <small style="color: #718096; font-size: 13px; margin-top: 8px; display: block;">
                                <i class="fas fa-info-circle"></i> {{ __('messages.auth.email_or_phone_hint') }}
                            </small>
                        </div>

                        <button type="submit" class="forgot-password-btn" id="forgotPasswordBtn">
                            <span class="btn-text">
                                <i class="fas fa-paper-plane"></i>
                                {{ __('messages.auth.send_new_password') }}
                            </span>
                        </button>
                    </form>
                    
                    <div class="forgot-password-footer">
                        <p class="back-to-login">
                            <a href="{{ route('fe.auth.login') }}">
                                <i class="fas fa-arrow-left"></i>
                                {{ __('messages.auth.back_to_login') }}
                            </a>
                        </p>
                        <div class="brand-text">
                            {{ $system['homepage_brand'] ?? 'PhusaGenomics' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const forgotPasswordValidationMessages = {
        invalidEmailOrPhone: @json(__('messages.auth.validation_email_or_phone_invalid')),
    };
    document.addEventListener('DOMContentLoaded', function() {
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
        const emailOrPhoneInput = document.querySelector('input[name="email_or_phone"]');
        
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function validatePhone(phone) {
            // Vietnamese phone number: 10-11 digits, start with 0, only numbers
            const re = /^0[0-9]{9,10}$/;
            return re.test(phone.replace(/\s/g, ''));
        }
        
        function validateEmailOrPhone(value) {
            return validateEmail(value) || validatePhone(value);
        }
        
        if (emailOrPhoneInput) {
            emailOrPhoneInput.addEventListener('blur', function() {
                const wrapper = this.parentElement;
                const value = this.value.trim();
                
                if (value && !validateEmailOrPhone(value)) {
                    wrapper.classList.add('error');
                    if (!wrapper.querySelector('.validation-error')) {
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'validation-error';
                        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + forgotPasswordValidationMessages.invalidEmailOrPhone;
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
            const forgotPasswordCard = document.querySelector('.forgot-password-card');
            if (forgotPasswordCard) {
                forgotPasswordCard.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            }
        }, 500);
    });
</script>
@endsection