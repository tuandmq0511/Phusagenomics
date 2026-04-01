@extends('frontend.homepage.layout')
@section('content')
    {{-- <div class="profile-container pt20 pb20">
        <div class="uk-container uk-container-center main-content">
            <div class="uk-grid uk-grid-medium">
                <div class="uk-width-large-1-4">
                    @include('frontend.auth.customer.components.sidebar')
                </div>
                <div class="uk-width-large-2-4">
                    <div class="panel-profile">
                        <div class="panel-head">
                            <h2 class="heading-2"><span>Thay đổi mật khẩu</span></h2>
                            <div class="description">
                                Quản lý thông tin hồ sơ để bảo mật tài khoản, nhập đầy đủ thông tin dể tiến hành thay đổi mật khẩu
                            </div>
                        </div>
                        <div class="panel-body">
                            @include('backend/dashboard/component/formError')
                            <form action="{{ route('customer.password.recovery') }}" method="post" class="uk-form uk-form-horizontal login-form profile-form">
                                @csrf
                                
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Mật khẩu cũ</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="password" 
                                            class="form-control"
                                            placeholder="Nhập vào mật khẩu cũ"
                                            name="password"
                                            value=""
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Mật khẩu mới</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="password" 
                                            class="form-control"
                                            placeholder="Nhập vào mật khẩu mới"
                                            name="new_password"
                                            value=""
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Nhập lại mật khẩu mới</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="password" 
                                            class="form-control"
                                            placeholder="Nhập lại mật khẩu mới"
                                            name="re_new_password"
                                            value=""
                                        >
                                    </div>
                                </div>
                               
                                <button type="submit" name="send" value="create">Đổi mật khẩu</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> --}}


    <div class="container my-order-container">
        <div class="row">
            <div class="col-12 col-md-4 col-lg-3">
                @include('frontend.auth.customer.components.sidebar')
            </div>
            <div class="col-12 col-md-8 col-lg-9">
                <h2 class="text-center mb-4 page-title">
                    <i class="fas fa-key"></i>
                    {{ __('messages.auth_customer.change_password_title') }}
                </h2>
                
                @include('backend/dashboard/component/formError')
                
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                
                <div class="password-change-card">
                    <form action="{{ route('customer.password.recovery') }}" method="post" class="password-form">
                        @csrf
                        
                        <p class="form-description">
                            <i class="fas fa-info-circle"></i>
                            {{ __('messages.auth_customer.change_password_description') }}
                        </p>

                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i>
                                {{ __('messages.auth_customer.old_password') }} <span class="required">*</span>
                            </label>
                            <input 
                                type="password" 
                                class="form-control form-input"
                                placeholder="{{ __('messages.auth_customer.old_password_placeholder') }}"
                                name="password"
                                id="password"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="new_password" class="form-label">
                                <i class="fas fa-key"></i>
                                {{ __('messages.auth_customer.new_password') }} <span class="required">*</span>
                            </label>
                            <input 
                                type="password" 
                                class="form-control form-input"
                                placeholder="{{ __('messages.auth_customer.new_password_placeholder') }}"
                                name="new_password"
                                id="new_password"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="re_new_password" class="form-label">
                                <i class="fas fa-check-circle"></i>
                                {{ __('messages.auth_customer.confirm_new_password') }} <span class="required">*</span>
                            </label>
                            <input 
                                type="password" 
                                class="form-control form-input"
                                placeholder="{{ __('messages.auth_customer.confirm_new_password_placeholder') }}"
                                name="re_new_password"
                                id="re_new_password"
                                required
                            >
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i>
                                {{ __('messages.auth_customer.change_password_button') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection


@section('css')
    <style>
        /* Container animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .container {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* Prevent overlap with footer */
        .my-order-container {
            padding-bottom: 80px !important;
            margin-bottom: 50px;
        }
        
        
        /* Fonts */
        * {
            font-family: 'SVN-Shape', sans-serif;
        }
        
        /* Page title styling */
        .page-title {
            font-family: 'Montserrat', sans-serif;
            color: #0D0C55;
            font-weight: 700;
            font-size: 32px;
            margin-bottom: 30px !important;
            letter-spacing: 0.5px;
        }
        
        .page-title i {
            color: #72ACD6;
            margin-right: 10px;
        }
        
        .alert-success {
            min-height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(16,185,129,0.10) 0%, rgba(59,130,246,0.06) 100%);
            border: 2px dashed #10b981;
            color: #065f46;
            font-weight: 600;
            margin-bottom: 24px;
        }
        .alert-danger {
            min-height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(239,68,68,0.08) 0%, rgba(249,115,22,0.06) 100%);
            border: 2px dashed #ef4444;
            color: #991b1b;
            font-weight: 600;
            margin-bottom: 24px;
        }
        
        /* Password Change Card */
        .password-change-card {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 24px #e0e7ef;
        }
        
        .form-description {
            background: linear-gradient(135deg, rgba(13, 12, 85, 0.1) 0%, rgba(114, 172, 214, 0.1) 100%);
            border-left: 4px solid #72ACD6;
            padding: 16px 20px;
            border-radius: 8px;
            color: #4b5563;
            font-size: 14px;
            margin-bottom: 32px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .form-description i {
            color: #0D0C55;
            margin-top: 2px;
            font-size: 16px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 10px;
            font-size: 15px;
        }
        
        .form-label i {
            color: #72ACD6;
            width: 18px;
        }
        
        .required {
            color: #ef4444;
        }
        
        .form-input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #fff;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #72ACD6;
            box-shadow: 0 0 0 3px rgba(114, 172, 214, 0.1);
        }
        
        .form-input::placeholder {
            color: #9ca3af;
        }
        
        .form-actions {
            margin-top: 32px;
            text-align: center;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            color: white;
            border: none;
            padding: 14px 48px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(13, 12, 85, 0.3);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 12, 85, 0.4);
        }
        
        .btn-submit:active {
            transform: translateY(0);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .my-order-container {
                padding-bottom: 100px !important;
                margin-bottom: 70px;
            }
            
            .col-12.col-md-4.col-lg-3 {
                margin-bottom: 20px;
            }
            
            .col-12.col-md-8.col-lg-9 {
                padding: 20px 15px;
            }
            
            .password-change-card {
                padding: 24px;
            }
            
            .btn-submit {
                width: 100%;
            }
        }
        
        /* Smooth scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #72ACD6 0%, #0D0C55 100%);
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
@endsection



