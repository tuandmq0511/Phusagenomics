@extends('frontend.homepage.layout')
@section('content')
    <div class="register-container" main-content>
        <div class="uk-container uk-container-center">
            <div class="register-page">
                <div class="uk-grid uk-grid-medium">
                    <div class="uk-width-large-2-3">
                        <div class="register-wrapper">
                        </div>
                    </div>
                    <div class="uk-width-large-1-3">
                        <div class="register-form">
                            <form action="{{ route('fe.auth.registeraccount')}}" method="post">
                                @csrf
                                    <div class="form-heading">{{ __('messages.auth.register') }}</div>
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            class="input-text" 
                                            name="name"
                                            value="{{ old('name') }}"  
                                            placeholder="{{ __('messages.auth.full_name_placeholder_short') }}"
                                        >
                                        @if($errors->has('name'))
                                            <span class="error-message">* {{ $errors->first('name') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            class="input-text" 
                                            name="email"
                                            value="{{ old('email') }}" 
                                            placeholder="Email"
                                        >
                                        @if($errors->has('email'))
                                            <span class="error-message">* {{ $errors->first('email') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-row">
                                        <input 
                                            type="password" 
                                            name="password"
                                            class="input-text" 
                                            placeholder="{{ __('messages.auth.password_placeholder') }}"
                                            autocomplete="off"
                                        >
                                        @if($errors->has('password'))
                                            <span class="error-message">* {{ $errors->first('password') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-row">
                                        <input 
                                            type="password" 
                                            class="input-text" 
                                            name="re_password"
                                            placeholder="{{ __('messages.auth.password_confirm_placeholder') }}"
                                            autocomplete="off"
                                        >
                                        @if($errors->has('re_password'))
                                            <span class="error-message">* {{ $errors->first('re_password') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            class="input-text" 
                                            name="phone"
                                            value="{{ old('phone') }}" 
                                            placeholder="{{ __('messages.auth.phone_placeholder_short') }}"
                                        >
                                    </div>
                                    <div class="form-row">
                                        <input 
                                            type="text" 
                                            class="input-text" 
                                            name="address"
                                            value="{{ old('address') }}" 
                                            placeholder="{{ __('messages.auth.address_placeholder_short') }}"
                                        >
                                    </div>
                                    <button type="submit" class="btn btn-primary block full-width m-b">{{ __('messages.auth.register') }}</button>  
                            </form>
                            <p class="m-t mt5">
                                <small>Newbie Code we app framework base on Bootstrap 3 © 2023</small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
