@extends('frontend.homepage.layout')
@section('content')
<div class="container p-5" main-content>
    <div class="row">
        <div class="col-12 col-md-4 col-lg-3">
            @include('frontend.auth.customer.components.sidebar')
        </div>
        
        <div class="col-12 col-md-8 col-lg-9 mx-auto">
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            
            @if(session('email_verified'))
                <div class="alert alert-info" style="background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> 
                    <strong>{{ __('messages.auth_customer_edit.email_verified_title') }}</strong> 
                    {{ __('messages.auth_customer_edit.email_verified_desc') }}
                </div>
            @endif
            
            @if(isset($pendingEmailChange) && $pendingEmailChange)
                <div class="alert alert-warning" style="background-color: #fff3cd; border-color: #ffc107; color: #856404; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                    <div style="display: flex; align-items: start; gap: 10px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 20px; margin-top: 2px;"></i>
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 8px;">{{ __('messages.auth_customer_edit.email_pending_title') }}</strong>
                            <p style="margin: 5px 0; font-size: 14px;">
                                {{ __('messages.auth_customer_edit.email_pending_desc_from') }} <strong style="color: #dc3545;">{{ $pendingEmailChange->old_email }}</strong> 
                                {{ __('messages.auth_customer_edit.email_pending_desc_to') }} <strong style="color: #28a745;">{{ $pendingEmailChange->new_email }}</strong>
                            </p>
                            <p style="margin: 5px 0; font-size: 13px; color: #6c757d;">
                                <i class="fas fa-envelope"></i> {{ __('messages.auth_customer_edit.email_pending_sent') }} <strong>{{ $pendingEmailChange->new_email }}</strong>
                            </p>
                            <p style="margin: 8px 0 0 0; font-size: 13px; color: #6c757d;">
                                <i class="fas fa-clock"></i> {{ __('messages.auth_customer_edit.email_pending_expires') }} 
                                <strong>{{ $pendingEmailChange->expires_at->diffForHumans() }}</strong>
                                ({{ $pendingEmailChange->expires_at->format('d/m/Y H:i') }})
                            </p>
                        </div>
                    </div>
                </div>
            @endif
            
            @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                <div class="alert alert-success" style="background-color: #d4edda; border-color: #c3e6cb; color: #155724; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                    <div style="display: flex; align-items: start; gap: 10px;">
                        <i class="fas fa-check-circle" style="font-size: 20px; margin-top: 2px;"></i>
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 8px;">{{ __('messages.auth_customer_edit.email_verified_block_title') }}</strong>
                            <p style="margin: 5px 0; font-size: 14px;">
                                {{ __('messages.auth_customer_edit.email_verified_block_desc') }} <strong style="color: #28a745;">{{ $verifiedEmailChange->new_email }}</strong>.
                            </p>
                            <p style="margin: 8px 0 0 0; font-size: 13px;">
                                {{ __('messages.auth_customer_edit.email_verified_block_note') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif
            
            <!-- Edit Profile Form -->
            <div class="edit-profile-container">
                <h2 class="form-title page-title">
                    <i class="fas fa-edit"></i>
                    {{ __('messages.auth_customer_edit.update_information') }}
                </h2>
                
                <form action="{{ route('customer.profile.update') }}" method="post" id="edit-profile-form" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- Personal Information Section -->
                    <div class="form-section">
                        <h3 class="section-title">{{ __('messages.auth_customer_edit.personal_information') }}</h3>
                        
                        <!-- Avatar -->
                        <div class="form-group">
                            <label for="avatar">{{ __('messages.auth_customer_edit.avatar') }}</label>
                            <div class="avatar-upload-container">
                                <div class="current-avatar">
                                    @if($customer->image)
                                        <img src="{{ asset('storage/' . $customer->image) }}" alt="Avatar" class="avatar-preview" id="avatar-preview">
                                    @else
                                        <div class="avatar-placeholder" id="avatar-placeholder">
                                            <i class="fa fa-user"></i>
                                        </div>
                                    @endif
                                </div>
                                <input 
                                    type="file" 
                                    class="form-control" 
                                    name="avatar"
                                    id="avatar"
                                    accept="image/*"
                                    onchange="previewAvatar(this)"
                                >
                                <small class="form-text text-muted">{{ __('messages.auth_customer_edit.avatar_hint') }}</small>
                            </div>
                            @if($errors->has('avatar'))
                                <span class="text-danger">* {{ $errors->first('avatar') }}</span>
                            @endif
                        </div>

                        <!-- Full Name -->
                        <div class="form-group">
                            <label for="name">{{ __('messages.auth_customer_edit.full_name') }}</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="name"
                                id="name"
                                value="{{ old('name', $customer->name) }}"
                                required
                            >
                            @if($errors->has('name'))
                                <span class="text-danger">* {{ $errors->first('name') }}</span>
                            @endif
                        </div>


                        <!-- Address -->
                        <div class="form-group">
                            <label for="address">{{ __('messages.auth_customer_edit.address') }}</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="address"
                                id="address"
                                value="{{ old('address', $customer->address) }}"
                                required
                            >
                            @if($errors->has('address'))
                                <span class="text-danger">* {{ $errors->first('address') }}</span>
                            @endif
                        </div>

                        <!-- Province and Ward -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="province_id">{{ __('messages.auth_customer_edit.province_city') }}</label>
                                    <select name="province_id" class="form-control province location" data-target="wards">
                                        <option value="0">{{ __('messages.auth_customer_edit.select_province_city') }}</option>
                                        @if(isset($provinces))
                                            @foreach($provinces as $province)
                                            <option @if(old('province_id', $customer->province_id ?? '') == $province->code) selected @endif value="{{ $province->code }}">{{ $province->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @if($errors->has('province_id'))
                                        <span class="text-danger">* {{ $errors->first('province_id') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ward_id">{{ __('messages.auth_customer_edit.ward_commune') }}</label>
                                    <select name="ward_id" class="form-control wards location">
                                        <option value="0">{{ __('messages.auth_customer_edit.select_ward_commune') }}</option>
                                        @if(isset($wards) && count($wards) > 0)
                                            @foreach($wards as $ward)
                                                <option @if(old('ward_id', $customer->ward_id) == $ward->code) selected @endif value="{{ $ward->code }}">{{ $ward->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @if($errors->has('ward_id'))
                                        <span class="text-danger">* {{ $errors->first('ward_id') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Phone -->
                        <div class="form-group">
                            <label for="phone">{{ __('messages.auth_customer_edit.phone') }}</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="phone"
                                id="phone"
                                value="{{ old('phone', $customer->phone) }}"
                                required
                            >
                            @if($errors->has('phone'))
                                <span class="text-danger">* {{ $errors->first('phone') }}</span>
                            @endif
                        </div>

                        <!-- Email -->
                        <div class="form-group">
                            <label for="email">Email</label>
                            <div style="display: flex; gap: 10px; align-items: flex-start;">
                                <div style="flex: 1;">
                                    <input 
                                        type="email" 
                                        class="form-control" 
                                        name="email"
                                        id="email"
                                        value="{{ old('email', isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified() ? $verifiedEmailChange->new_email : $customer->email) }}"
                                        required
                                        @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                                            readonly
                                            style="background-color: #d4edda; border-color: #28a745;"
                                        @elseif(isset($pendingEmailChange) && $pendingEmailChange)
                                            style="background-color: #fff3cd; border-color: #ffc107;"
                                        @endif
                                    >
                                    @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                                        <small style="display: block; margin-top: 5px; color: #155724; font-size: 12px;">
                                            <i class="fas fa-check-circle"></i> 
                                            {{ __('messages.auth_customer_edit.email_verified_input_hint') }}
                                        </small>
                                    @elseif(isset($pendingEmailChange) && $pendingEmailChange)
                                        <small style="display: block; margin-top: 5px; color: #856404; font-size: 12px;">
                                            <i class="fas fa-clock"></i> 
                                            {{ __('messages.auth_customer_edit.email_pending_input_hint') }}
                                        </small>
                                    @else
                                        <small style="display: block; margin-top: 5px; color: #6c757d; font-size: 12px;">
                                            <i class="fas fa-info-circle"></i> 
                                            {{ __('messages.auth_customer_edit.email_input_hint') }}
                                        </small>
                                    @endif
                                    @if($errors->has('email'))
                                        <span class="text-danger">* {{ $errors->first('email') }}</span>
                                    @endif
                                </div>
                                <button 
                                    type="button" 
                                    id="btn-verify-email" 
                                    class="btn btn-verify-email"
                                    @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                                        disabled
                                        style="background-color: #28a745; color: white; border: none; padding: 8px 20px; border-radius: 6px; cursor: not-allowed; opacity: 0.6; white-space: nowrap;"
                                    @else
                                        style="background-color: #0D0C55; color: white; border: none; padding: 8px 20px; border-radius: 6px; cursor: pointer; white-space: nowrap;"
                                    @endif
                                >
                                    @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                                        <i class="fas fa-check"></i> {{ __('messages.auth_customer_edit.verified') }}
                                    @else
                                        <i class="fas fa-envelope"></i> {{ __('messages.auth_customer_edit.verify_email') }}
                                    @endif
                                </button>
                            </div>
                            <div id="email-verification-message" style="margin-top: 10px; display: none;"></div>
                        </div>
                    </div>

                    <!-- VAT Invoice Section -->
                    <div class="form-section">
                        <h3 class="section-title">{{ __('messages.auth_customer_edit.vat_information') }}</h3>
                        
                        <!-- Company -->
                        <div class="form-group">
                            <label for="vat_company">{{ __('messages.auth_customer_edit.company_org') }}</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="vat_company"
                                id="vat_company"
                                placeholder="{{ __('messages.auth.vat_company_placeholder') }}"
                                value="{{ old('vat_company', $customer->vat_company ?? '') }}"
                            >
                            @if($errors->has('vat_company'))
                                <span class="text-danger">* {{ $errors->first('vat_company') }}</span>
                            @endif
                        </div>

                        <!-- Tax ID -->
                        <div class="form-group">
                            <label for="tax_id">{{ __('messages.auth_customer_edit.tax_id') }}</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="tax_id"
                                id="tax_id"
                                placeholder="{{ __('messages.auth.tax_id_placeholder') }}"
                                value="{{ old('tax_id', $customer->tax_id ?? '') }}"
                            >
                            @if($errors->has('tax_id'))
                                <span class="text-danger">* {{ $errors->first('tax_id') }}</span>
                            @endif
                        </div>

                        <!-- Tax Address -->
                        <div class="form-group">
                            <label for="tax_address">{{ __('messages.auth_customer_edit.tax_address') }}</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="tax_address"
                                id="tax_address"
                                placeholder="{{ __('messages.auth.tax_address_placeholder') }}"
                                value="{{ old('tax_address', $customer->tax_address ?? '') }}"
                            >
                            @if($errors->has('tax_address'))
                                <span class="text-danger">* {{ $errors->first('tax_address') }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Account Verification Section -->
                    <div class="form-section">
                        <div class="section-divider"></div>
                        <h3 class="section-title">{{ __('messages.auth_customer_edit.account_verification') }}</h3>
                        
                        <!-- Password -->
                        <div class="form-group">
                            <label for="current_password">{{ __('messages.auth_customer_edit.account_verification') }}</label>
                            <input 
                                type="password" 
                                class="form-control" 
                                name="current_password"
                                id="current_password"
                                placeholder="{{ __('messages.auth_customer_edit.current_password_placeholder') }}"
                                required
                                @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                                    style="border-color: #28a745;"
                                @endif
                            >
                            @if($errors->has('current_password'))
                                <span class="text-danger">* {{ $errors->first('current_password') }}</span>
                            @endif
                            @if(isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified())
                                <small style="display: block; margin-top: 5px; color: #155724; font-size: 12px;">
                                    <i class="fas fa-check-circle"></i> 
                                    {{ __('messages.auth_customer_edit.email_verified_password_hint') }}
                                </small>
                            @endif
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="form-actions">
                        <a href="{{ route('customer.profile') }}" class="btn-cancel">{{ __('messages.auth_customer_edit.cancel') }}</a>
                        <button type="submit" class="btn-save">{{ __('messages.auth_customer_edit.update') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('edit-profile-form');
    const emailInput = document.getElementById('email');
    const btnVerifyEmail = document.getElementById('btn-verify-email');
    const emailVerificationMessage = document.getElementById('email-verification-message');
    const currentEmail = '{{ $customer->email }}';
    let emailVerified = {{ isset($verifiedEmailChange) && $verifiedEmailChange && $verifiedEmailChange->isEmailVerified() ? 'true' : 'false' }};
    
    // Xử lý nút Xác nhận email
    if (btnVerifyEmail && !btnVerifyEmail.disabled) {
        btnVerifyEmail.addEventListener('click', function() {
            const newEmail = emailInput.value.trim();
            
            if (!newEmail) {
                showMessage('{{ __("messages.auth_customer_edit.js_enter_email") }}', 'danger');
                return;
            }
            
            if (newEmail === currentEmail) {
                showMessage('{{ __("messages.auth_customer_edit.js_new_email_must_different") }}', 'danger');
                return;
            }
            
            // Validate email format
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(newEmail)) {
                showMessage('{{ __("messages.auth_customer_edit.js_invalid_email_format") }}', 'danger');
                return;
            }
            
            // Disable button và hiển thị loading
            btnVerifyEmail.disabled = true;
            btnVerifyEmail.innerHTML = '<i class="fas fa-spinner fa-spin"></i> {{ __("messages.auth_customer_edit.js_sending") }}';
            
            // Gửi AJAX request
            fetch('{{ route("customer.email-change.send-verification") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    email: newEmail
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    emailInput.style.backgroundColor = '#fff3cd';
                    emailInput.style.borderColor = '#ffc107';
                    emailInput.readOnly = false;
                    // Reload page sau 2 giây để hiển thị trạng thái mới
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showMessage(data.message || '{{ __("messages.auth_customer_edit.js_error_occurred") }}', 'danger');
                    btnVerifyEmail.disabled = false;
                    btnVerifyEmail.innerHTML = '<i class="fas fa-envelope"></i> {{ __("messages.auth_customer_edit.verify_email") }}';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('{{ __("messages.auth_customer_edit.js_try_again_later") }}', 'danger');
                btnVerifyEmail.disabled = false;
                btnVerifyEmail.innerHTML = '<i class="fas fa-envelope"></i> {{ __("messages.auth_customer_edit.verify_email") }}';
            });
        });
    }
    
    // Cập nhật emailVerified khi email input thay đổi
    if (emailInput) {
        emailInput.addEventListener('change', function() {
            const newEmail = emailInput.value.trim();
            const emailChanged = newEmail !== currentEmail;
            // Nếu email thay đổi, reset emailVerified về false
            if (emailChanged) {
                emailVerified = false;
                // Reset button state
                if (btnVerifyEmail) {
                    btnVerifyEmail.disabled = false;
                    btnVerifyEmail.innerHTML = '<i class="fas fa-envelope"></i> {{ __("messages.auth_customer_edit.verify_email") }}';
                    btnVerifyEmail.style.backgroundColor = '#0D0C55';
                    btnVerifyEmail.style.opacity = '1';
                    btnVerifyEmail.style.cursor = 'pointer';
                }
                // Reset input style
                emailInput.style.backgroundColor = '';
                emailInput.style.borderColor = '';
                emailInput.readOnly = false;
            }
        });
    }
    
    // Hàm hiển thị message
    function showMessage(message, type) {
        emailVerificationMessage.style.display = 'block';
        emailVerificationMessage.className = 'alert alert-' + type;
        emailVerificationMessage.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + message;
        
        if (type === 'success') {
            setTimeout(() => {
                emailVerificationMessage.style.display = 'none';
            }, 5000);
        }
    }
    
    // Validate form submit
    if (form) {
        form.addEventListener('submit', function(e) {
            const newEmail = emailInput.value.trim();
            const emailChanged = newEmail !== currentEmail;
            
            // Nếu email thay đổi nhưng chưa được verified
            if (emailChanged && !emailVerified) {
                e.preventDefault();
                showMessage('{{ __("messages.auth_customer_edit.js_verify_email_before_update") }}', 'danger');
                emailInput.focus();
                return false;
            }
            
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#dc3545';
                } else {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('{{ __("messages.error.form_validation_required") }}');
            }
        });
    }
});

// Initialize location.js functionality
var province_id = '{{ old("province_id", $customer->province_id ?? "") }}';
var ward_id = '{{ old("ward_id", $customer->ward_id ?? "") }}';

$(document).ready(function() {
    console.log('Initializing location functionality');
    console.log('Province ID:', province_id);
    console.log('Ward ID:', ward_id);
    
    // Initialize HT.getLocation from location.js
    if (typeof HT !== 'undefined' && HT.getLocation) {
        HT.getLocation();
        HT.loadCity();
    } else {
        console.error('HT location object not found');
    }
});

// Avatar preview function
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('avatar-preview');
            const placeholder = document.getElementById('avatar-placeholder');
            
            if (preview) {
                preview.src = e.target.result;
            } else {
                // Create new preview image
                const newPreview = document.createElement('img');
                newPreview.src = e.target.result;
                newPreview.alt = 'Avatar Preview';
                newPreview.className = 'avatar-preview';
                newPreview.id = 'avatar-preview';
                
                // Replace placeholder with preview
                if (placeholder) {
                    placeholder.parentNode.replaceChild(newPreview, placeholder);
                }
            }
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection

@section('css')
<style>
    .edit-profile-container {
        background: white;
        border-radius: 12px;
        padding: 40px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 30px;
    }

    /* Fonts */
    * {
        font-family: 'SVN-Shape', sans-serif;
    }
    
    
    .form-title {
        font-family: 'Montserrat', sans-serif;
        text-align: center;
        color: #0D0C55;
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 40px;
        letter-spacing: 0.5px;
    }
    
    .form-title i {
        color: #72ACD6;
        margin-right: 10px;
    }

    .form-section {
        margin-bottom: 40px;
    }

    .section-title {
        font-family: 'Montserrat', sans-serif;
        color: #0D0C55;
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 25px;
        padding-bottom: 10px;
        border-bottom: 2px solid #72ACD6;
    }

    .section-divider {
        height: 1px;
        background: #e9ecef;
        margin: 30px 0;
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #2c3e50;
        font-size: 14px;
    }

    .form-group .form-control {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.3s ease;
        background: white;
        min-height: 38px;
        height: auto;
        box-sizing: border-box;
    }

    .form-group .form-control:focus {
        outline: none;
        border-color: #72ACD6;
        box-shadow: 0 0 0 3px rgba(114, 172, 214, 0.1);
    }

    /* Avatar Upload Styles */
    .avatar-upload-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 15px;
    }

    .current-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        transition: all 0.3s ease;
    }

    .current-avatar:hover {
        border-color: #72ACD6;
        transform: scale(1.05);
        box-shadow: 0 4px 15px rgba(13, 12, 85, 0.2);
    }

    .avatar-preview {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        font-size: 48px;
    }

    .avatar-upload-container input[type="file"] {
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: white;
        cursor: pointer;
        transition: border-color 0.3s ease;
    }

    .avatar-upload-container input[type="file"]:hover {
        border-color: #72ACD6;
    }

    .form-text {
        font-size: 12px;
        color: #6c757d;
        text-align: center;
    }

    .form-group select.form-control {
        cursor: pointer;
    }
    
    /* Tăng width cho dropdown Tỉnh/Thành phố và Phường/Xã */
    .form-group select.province,
    .form-group select.wards {
        min-width: 200px;
        width: 100%;
    }
    
    /* Responsive width cho mobile */
    @media (max-width: 768px) {
        .form-group select.province,
        .form-group select.wards {
            min-width: 150px;
            width: 100%;
        }
    }
    
    /* Đảm bảo row không bị thu nhỏ */
    .row .col-md-6 {
        flex: 0 0 50%;
        max-width: 50%;
    }
    
    @media (max-width: 768px) {
        .row .col-md-6 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
    
    /* Cải thiện hiển thị cho form group chứa dropdown */
    .form-group {
        display: flex;
        flex-direction: column;
    }
    
    .form-group label {
        margin-bottom: 8px;
    }
    
    /* Đảm bảo dropdown có đủ không gian */
    .form-group select.province,
    .form-group select.wards {
        padding: 8px 12px;
        font-size: 14px;
        border: 1px solid #ddd;
        border-radius: 6px;
        background: white;
        transition: border-color 0.3s ease;
        min-height: 38px;
        height: auto;
    }
    
    .form-group select.province:focus,
    .form-group select.wards:focus {
        outline: none;
        border-color: #72ACD6;
        box-shadow: 0 0 0 3px rgba(114, 172, 214, 0.1);
    }
    
    /* Thêm mũi tên dropdown cho select */
    .form-group select.province,
    .form-group select.wards {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 16px;
        padding-right: 40px;
    }

    .form-actions {
        display: flex;
        justify-content: center;
        gap: 20px;
        margin-top: 40px;
        padding-top: 30px;
        border-top: 1px solid #e9ecef;
    }

    .btn-cancel {
        background: #6c757d;
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-block;
    }

    .btn-cancel:hover {
        background: #5a6268;
        transform: translateY(-1px);
        color: white;
        text-decoration: none;
    }

    .btn-save {
        background: linear-gradient(135deg, #0D0C55 0%, #72ACD6 100%);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 25px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(13, 12, 85, 0.3);
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(13, 12, 85, 0.4);
    }

    .text-danger {
        color: #dc3545;
        font-size: 12px;
        margin-top: 5px;
        display: block;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .edit-profile-container {
            padding: 20px;
        }

        .form-title {
            font-size: 24px;
        }

        .form-actions {
            flex-direction: column;
            gap: 15px;
        }

        .btn-cancel,
        .btn-save {
            width: 100%;
        }
        
        /* Tăng chiều cao cho mobile */
        .form-group .form-control {
            min-height: 42px;
            padding: 10px 12px;
        }
        
        .form-group select.province,
        .form-group select.wards {
            min-height: 42px;
            padding: 10px 12px;
        }
    }
    </style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=SVN-Shape&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('backend/library/location.js') }}"></script>
@endsection

