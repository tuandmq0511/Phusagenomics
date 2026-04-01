@extends('frontend.homepage.layout')
@section('content')
    <div class="profile-container pt20 pb20" main-content>
        <div class="uk-container uk-container-center">
            <div class="uk-grid uk-grid-medium">
                <div class="uk-width-large-1-4">
                    @include('frontend.auth.agency.components.sidebar')
                </div>
                <div class="uk-width-large-2-4">
                    <div class="panel-profile">
                        <div class="panel-head">
                            <h2 class="heading-2"><span>{{ __('messages.auth_agency.profile_title') }}</span></h2>
                            <div class="description">
                                {{ __('messages.auth_agency.profile_description') }}
                            </div>
                        </div>
                        <div class="panel-body">
                            @include('backend/dashboard/component/formError')
                            <form action="{{ route('agency.profile.update') }}" method="post" class="uk-form uk-form-horizontal login-form profile-form">
                                @csrf
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">{{ __('messages.auth_agency.login_account') }}</label>
                                    <div class="uk-form-controls">
                                        {{ $agency->email }}
                                    </div>
                                </div>
                                
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">{{ __('messages.auth.full_name') }}</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="input-text"
                                            placeholder="{{ __('messages.auth.full_name_placeholder_short') }}"
                                            name="name"
                                            value="{{ old('name', $agency->name) }}"
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">Email</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="input-text"
                                            placeholder="Email"
                                            name="email"
                                            value="{{ old('email', $agency->email) }}"
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">{{ __('messages.auth.phone') }}</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="input-text"
                                            placeholder="{{ __('messages.auth.phone_placeholder_short') }}"
                                            name="phone"
                                            value="{{ old('phone', $agency->phone) }}"
                                        >
                                    </div>
                                </div>
                                <div class="uk-form-row form-row">
                                    <label class="uk-form-label" for="form-h-it">{{ __('messages.auth.address') }}</label>
                                    <div class="uk-form-controls">
                                        <input 
                                            type="text" 
                                            class="input-text"
                                            placeholder="{{ __('messages.auth.address_placeholder_short') }}"
                                            name="address"
                                            value="{{ old('address', $agency->address) }}"
                                        >
                                    </div>
                                </div>
                                <button type="submit" name="send" value="create">{{ __('messages.auth_agency.save_information') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection



