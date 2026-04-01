@extends('frontend.homepage.layout')
@section('content')
    <style>
        .icon-search-main {
            margin-bottom: 23px !important;

        }
    </style>
    <div class="product-catalogue page-wrapper main-content">
        {{-- Thông báo cho khách chưa đăng nhập --}}
        @if(isset($isGuest) && $isGuest)
            <div class="uk-container uk-container-center mt20">
                <div class="guest-notice-banner">
                    <div class="notice-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="notice-content">
                        <h3 class="notice-title">{{ __('messages.common.not_logged_in') }}</h3>
                        <p class="notice-text">{{ __('messages.common.login_to_view_price') }}</p>
                    </div>
                    <div class="notice-actions">
                        <a href="{{ route('fe.auth.login.template') }}" class="notice-btn btn-login">
                            <i class="fas fa-sign-in-alt"></i>
                            {{ __('messages.auth.login') }}
                        </a>
                        <a href="{{ route('customer.register') }}" class="notice-btn btn-register">
                            <i class="fas fa-user-plus"></i>
                            {{ __('messages.auth.register') }}
                        </a>
                    </div>
                    <button class="notice-close" onclick="this.parentElement.style.display='none'">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endif
        
        <div class="uk-container uk-container-center mt20">
           
            <div class="panel-body">
                <h2 class="heading-1 mb20"><span>{{ $seo['meta_title'] }}</span></h2>
                @if(!is_null($products) && count($products))
                <div class="product-list">
                    <div class="uk-grid uk-grid-medium">
                        @foreach($products as $product)
                        <div class="uk-width-1-2 uk-width-small-1-2 uk-width-medium-1-3 uk-width-large-1-5 mb20">
                            @include('frontend.component.product-item-search', ['product'  => $product])
                        </div>
                        @endforeach
                    </div>
                </div>
                @else
                    <div class="pt20 pb20">
                        {{ __('messages.product_search.no_products_found') }}
                    </div>

                @endif
            </div>

        </div>
    </div>

@endsection

@section('css')
<style>
    /* Guest Notice Banner */
    .guest-notice-banner {
        background: linear-gradient(135deg, rgba(13, 12, 85, 0.95), rgba(114, 172, 214, 0.95));
        border-radius: 12px;
        padding: 16px 24px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(13, 12, 85, 0.2);
        display: flex;
        align-items: center;
        gap: 20px;
        position: relative;
        overflow: hidden;
        animation: slideDown 0.5s ease-out;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .guest-notice-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #F4763E, #ffa366, #F4763E);
    }

    .notice-icon {
        font-size: 36px;
        color: #F4763E;
        flex-shrink: 0;
        animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
    }

    .notice-content {
        flex: 1;
        color: white;
    }

    .notice-title {
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 4px 0;
        color: white;
    }

    .notice-text {
        font-size: 14px;
        margin: 0;
        opacity: 0.95;
        line-height: 1.4;
    }

    .notice-actions {
        display: flex;
        gap: 12px;
        flex-shrink: 0;
    }

    .notice-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
    }

    .btn-login {
        background: white;
        color: #0D0C55;
        box-shadow: 0 4px 12px rgba(255, 255, 255, 0.2);
    }

    .btn-login:hover {
        background: #F4763E;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(244, 118, 62, 0.3);
    }

    .btn-register {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 2px solid white;
    }

    .btn-register:hover {
        background: white;
        color: #0D0C55;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(255, 255, 255, 0.3);
    }

    .notice-close {
        position: absolute;
        top: 16px;
        right: 16px;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        font-size: 16px;
    }

    .notice-close:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: rotate(90deg);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .guest-notice-banner {
            flex-direction: column;
            padding: 20px;
            text-align: center;
        }

        .notice-icon {
            font-size: 36px;
        }

        .notice-title {
            font-size: 18px;
        }

        .notice-text {
            font-size: 14px;
        }

        .notice-actions {
            flex-direction: column;
            width: 100%;
        }

        .notice-btn {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .guest-notice-banner {
            padding: 16px;
        }

        .notice-icon {
            font-size: 32px;
        }

        .notice-btn {
            padding: 10px 20px;
            font-size: 14px;
        }

        .notice-close {
            top: 12px;
            right: 12px;
            width: 28px;
            height: 28px;
        }
    }
</style>
@endsection

