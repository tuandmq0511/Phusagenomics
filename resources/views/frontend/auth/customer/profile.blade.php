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
                        <h2 class="text-center mb-4" style="color:#007bff;font-weight:600;">Hồ sơ của tôi</h2>
                        <div class="description">
                                Quản lý thông tin hồ sơ để bảo mật tài khoản
                            </div>
                        </div>
                        <div class="panel-body">
                            @include('backend/dashboard/component/formError')
                            <form action="{{ route('customer.profile.update') }}" method="post" class="uk-form uk-form-horizontal login-form profile-form">
                                @csrf
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Tài khoản đăng nhập</label>
                                    <div class="uk-form-controls">
                                        {{ $customer->email }}
                                    </div>
                                </div>
                                
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Họ Tên</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="form-control"
                                            placeholder="{{ __('messages.auth.full_name_placeholder_short') }}"
                                            name="name"
                                            value="{{ old('name', $customer->name) }}"
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Email</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="form-control"
                                            placeholder="Email"
                                            name="email"
                                            value="{{ old('email', $customer->email) }}"
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Số điện thoại</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="form-control"
                                            placeholder="{{ __('messages.auth.phone_placeholder_short') }}"
                                            name="phone"
                                            value="{{ old('phone', $customer->phone) }}"
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Địa chỉ</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="form-control"
                                            placeholder="{{ __('messages.auth.address_placeholder_short') }}"
                                            name="address"
                                            value="{{ old('address', $customer->address) }}"
                                        >
                                    </div>
                                </div>
                                <button type="submit" name="send" value="create">Lưu thông tin</button>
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
                    <i class="fas fa-user"></i>
                    {{ __('messages.my_order.my_account') }}
                </h2>
                
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                
                <style>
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
                </style>
                
                <!-- Profile Header Card -->
                <div class="profile-header-card">
                    <div class="profile-avatar">
                        @if($customer->image)
                            <div class="avatar-circle">
                                <img src="{{ asset('storage/' . $customer->image) }}" alt="{{ __('messages.customer_profile.avatar_alt') }}" class="avatar-image">
                            </div>
                        @else
                            <div class="avatar-circle">
                                <i class="fa fa-user"></i>
                            </div>
                        @endif
                    </div>
                    <div class="profile-info">
                        <div class="membership-badge">
                            <i class="fa fa-gem"></i>
                            @php
                                $catalogue = $customer->customer_catalogues;
                                $membershipLabel = __('messages.common.member');

                                if ($catalogue) {
                                    $membershipLabel = trim((string) ($catalogue->name ?? '')) ?: $membershipLabel;

                                    // Prefer translated name configured in admin language module.
                                    $currentLanguageId = function_exists('getCurrentLanguageId') ? getCurrentLanguageId() : null;
                                    if ($currentLanguageId) {
                                        $catalogueLanguage = $catalogue->languages()
                                            ->where('language_id', $currentLanguageId)
                                            ->first();
                                        $translatedName = trim((string) ($catalogueLanguage?->pivot?->name ?? ''));
                                        if ($translatedName !== '') {
                                            $membershipLabel = $translatedName;
                                        }
                                    }
                                }
                            @endphp
                            <span>{{ $membershipLabel }}</span>
                        </div>
                        <h2 class="profile-name">{{ $customer->name }}</h2>
                        <a href="{{ route('customer.edit-profile') }}" class="edit-profile-btn">
                            <i class="fa fa-edit"></i>
                        </a>
                    </div>
                </div>

                <!-- Information Cards -->
                <div class="info-cards-container">
                    <!-- Address Card -->
                    <div class="info-card">
                        <div class="card-icon address-icon">
                            <i class="fa fa-paper-plane"></i>
                        </div>
                        <div class="card-content">
                            <div class="card-label">{{ __('messages.customer_profile.card_address') }}</div>
                            <div class="card-value">
                                <div class="address-line">{{ $customer->address }}</div>
                                @php
                                    $ward = null;
                                    $province = null;
                                    
                                    // Lấy thông tin phường/xã
                                    if($customer->ward_id) {
                                        $ward = \App\Models\Ward::where('code', $customer->ward_id)->first();
                                    }
                                    
                                    // Lấy thông tin tỉnh/thành phố
                                    if($customer->province_id) {
                                        $province = \App\Models\Province::where('code', $customer->province_id)->first();
                                    }
                                @endphp
                                @if($ward || $province)
                                    <div class="location-details">
                                        @if($ward)
                                            <span class="ward-badge">{{ __('messages.customer_profile.ward_prefix') }} {{ $ward->name }}</span>
                                        @endif
                                        @if($province)
                                            <span class="province-badge">{{ __('messages.customer_profile.province_prefix') }} {{ $province->name }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Phone Card -->
                    <div class="info-card">
                        <div class="card-icon phone-icon">
                            <i class="fa fa-phone"></i>
                        </div>
                        <div class="card-content">
                            <div class="card-label">{{ __('messages.customer_profile.card_phone') }}</div>
                            <div class="card-value">{{ $customer->phone }}</div>
                        </div>
                    </div>

                    <!-- Email Card -->
                    <div class="info-card">
                        <div class="card-icon email-icon">
                            <i class="fa fa-envelope"></i>
                        </div>
                        <div class="card-content">
                            <div class="card-label">{{ __('messages.customer_profile.card_email') }}</div>
                            <div class="card-value">{{ $customer->email }}</div>
                        </div>
                    </div>


                    <!-- VAT Information Card -->
                    @if($customer->vat_company || $customer->tax_id)
                    <div class="info-card">
                        <div class="card-icon vat-icon">
                            <i class="fa fa-file-invoice"></i>
                        </div>
                        <div class="card-content">
                            <div class="card-label">{{ __('messages.customer_profile.card_vat') }}</div>
                            <div class="card-value">
                                @if($customer->vat_company)
                                    <strong>{{ $customer->vat_company }}</strong><br>
                                @endif
                                @if($customer->tax_id)
                                    <small class="text-muted">{{ __('messages.customer_profile.tax_id_prefix') }} {{ $customer->tax_id }}</small>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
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
        
        
        /* Profile Header Card */
        .profile-header-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 24px #e0e7ef;
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
        }

        .profile-avatar {
            flex-shrink: 0;
        }

        .avatar-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            box-shadow: 0 4px 15px rgba(13, 12, 85, 0.3);
            overflow: hidden;
        }

        .avatar-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .profile-info {
            flex: 1;
            position: relative;
        }

        .membership-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #ff6b6b 0%, #ffa500 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(255, 107, 107, 0.3);
        }

        .membership-badge i {
            font-size: 16px;
        }

        .profile-name {
            font-size: 28px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
            margin-bottom: 10px;
        }

        .edit-profile-btn {
            position: absolute;
            top: 0;
            right: 0;
            background: #72ACD6;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            z-index: 1000;
            pointer-events: auto;
            user-select: none;
            text-decoration: none;
            display: inline-block;
        }

        .edit-profile-btn:hover {
            background: #0D0C55;
            transform: translateY(-2px);
        }

        /* Information Cards */
        .info-cards-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .info-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .info-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            flex-shrink: 0;
        }

        .address-icon {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .phone-icon {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .email-icon {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }


        .vat-icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .card-content {
            flex: 1;
        }

        .card-label {
            font-size: 12px;
            font-weight: 600;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .card-value {
            font-size: 16px;
            color: #2c3e50;
        }

        .address-line {
            font-weight: 500;
            margin-bottom: 8px;
        }

        .location-details {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: 8px;
        }

        .ward-badge,
        .province-badge {
            display: inline-block;
            background: #e3f2fd;
            color: #1976d2;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid #bbdefb;
        }

        .province-badge {
            background: #f3e5f5;
            color: #7b1fa2;
            border-color: #e1bee7;
        }

        .card-input {
            border: none;
            background: transparent;
            padding: 0;
            font-size: 16px;
            color: #2c3e50;
            font-weight: 500;
        }

        .card-input:focus {
            outline: none;
            box-shadow: none;
        }

        .card-input[readonly] {
            background: transparent;
        }

        /* Save Button */
        .save-button-container {
            text-align: center;
            margin-top: 30px;
        }

        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        /* Edit Mode */
        .edit-mode .card-input {
            border: 2px solid #007bff;
            border-radius: 8px;
            padding: 8px 12px;
            background: #f8f9fa;
        }

        .edit-mode .save-button-container {
            display: block !important;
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
            
            .profile-header-card {
                flex-direction: column;
                text-align: center;
                padding: 20px;
            }

            .profile-info {
                position: relative;
            }

            .edit-profile-btn {
                position: static;
                margin-top: 15px;
            }

            .info-card {
                padding: 15px;
            }

            .card-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .profile-name {
                font-size: 24px;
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
