@extends('frontend.homepage.layout')
@section('content')
    <div class="login-container" main-content>
        <div class="uk-container uk-container-center">
            <div class="login-page">
                <div class="uk-grid uk-grid-medium">
                    <div class="uk-width-large-2-3">
                        <div class="login-wrapper">                           
                        </div>
                    </div>
                    <div class="uk-width-large-1-3">
                        <div class="login-form">
                            <form action="{{ route('fe.auth.agency.dologin') }}" class="uk-form form">
                                @csrf
                                <div class="form-heading">{{ __('messages.auth.agency_login_title') }}</div>
                                <div class="form-row">
                                    <input 
                                        type="text"
                                        name="email"
                                        value=""
                                        placeholder="{{ __('messages.auth.email_placeholder') }}"
                                        class="input-text"
                                    >
                                </div>
                                <div class="form-row">
                                    <input 
                                        type="password"
                                        name="password"
                                        value=""
                                        placeholder="{{ __('messages.auth.password_placeholder') }}"
                                        class="input-text"
                                    >
                                </div>
                                <button type="submit" value="login" name="login">{{ __('messages.auth.agency_login_button') }}</button>
                                <div class="form-row forgot-password">
                                    <div class="uk-flex uk-flex-middle">
                                        <a href="{{ route('forgot.agency.password') }}"></a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

