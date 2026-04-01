<?php $__env->startSection('content'); ?>
<section class="padding-y bg-light main-content" style="min-height:90vh">
    <div class="container">
        <!-- ====== ĐĂNG KÝ TÀI KHOẢN ====== -->
        <div class="card shadow mx-auto" style="max-width:800px; margin-top:40px;">
            <div class="card-body">
                <?php if(session('error')): ?>
                    <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
                <?php endif; ?>
                <?php if(session('success')): ?>
                    <div class="alert alert-success"><?php echo e(session('success')); ?></div>
                <?php endif; ?>
                <form id="form-signup" role="form" method="POST" action="<?php echo e(route('customer.reg')); ?>" novalidate="true">
                    <?php echo csrf_field(); ?>
                    <h3 class="text-center fw-bold text-primary mb-4"><?php echo e(__('messages.auth.register_title')); ?></h3>

                    <!-- Name -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.auth.full_name')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <input type="text" name="name" value="<?php echo e(old('name')); ?>" class="form-control" required placeholder="<?php echo e(__('messages.auth.full_name_placeholder')); ?>">
                        <?php if($errors->has('name')): ?>
                        <span class="text-danger">* <?php echo e($errors->first('name')); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Phone -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.auth.phone')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <div class="row gx-2">
                            <div class="col-4">
                                <input class="form-control" type="text" value="+84" readonly>
                            </div>
                            <div class="col-8">
                                <input type="text" name="phone" value="<?php echo e(old('phone')); ?>" class="form-control" required placeholder="<?php echo e(__('messages.auth.phone_placeholder')); ?>">
                                <?php if($errors->has('phone')): ?>
                                    <span class="text-danger">* <?php echo e($errors->first('phone')); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Type -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.customer.form.customer_type')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <div class="row">
                            <div class="col-6 col-md-3 mb-2">
                                <input type="radio" id="type_personal" name="customer_type" value="personal" <?php echo e(old('customer_type', 'personal') == 'personal' ? 'checked' : ''); ?>>
                                <label for="type_personal" class="ms-1"><?php echo e(__('messages.customer.form.customer_type_personal')); ?></label>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <input type="radio" id="type_company" name="customer_type" value="company" <?php echo e(old('customer_type') == 'company' ? 'checked' : ''); ?>>
                                <label for="type_company" class="ms-1"><?php echo e(__('messages.customer.form.customer_type_company')); ?></label>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <input type="radio" id="type_university" name="customer_type" value="university" <?php echo e(old('customer_type') == 'university' ? 'checked' : ''); ?>>
                                <label for="type_university" class="ms-1"><?php echo e(__('messages.customer.form.customer_type_university')); ?></label>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <input type="radio" id="type_research" name="customer_type" value="research_institute" <?php echo e(old('customer_type') == 'research_institute' ? 'checked' : ''); ?>>
                                <label for="type_research" class="ms-1"><?php echo e(__('messages.customer.form.customer_type_research_institute')); ?></label>
                            </div>
                        </div>
                        <?php if($errors->has('customer_type')): ?>
                            <span class="text-danger">* <?php echo e($errors->first('customer_type')); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Organization fields (hidden by default if personal) -->
                    <div id="organization-fields" style="<?php echo e(old('customer_type', 'personal') == 'personal' ? 'display:none' : ''); ?>">
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(__('messages.customer.form.vat_company')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                            <input class="form-control" name="vat_company" type="text" value="<?php echo e(old('vat_company')); ?>" placeholder="<?php echo e(__('messages.customer.form.vat_company_placeholder')); ?>">
                            <?php if($errors->has('vat_company')): ?>
                                <span class="text-danger">* <?php echo e($errors->first('vat_company')); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><?php echo e(__('messages.customer.form.tax_id')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                            <input class="form-control" name="tax_id" type="text" value="<?php echo e(old('tax_id')); ?>" placeholder="<?php echo e(__('messages.customer.form.tax_id_placeholder')); ?>">
                            <?php if($errors->has('tax_id')): ?>
                                <span class="text-danger">* <?php echo e($errors->first('tax_id')); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><?php echo e(__('messages.customer.form.tax_address')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                            <input class="form-control" name="tax_address" type="text" value="<?php echo e(old('tax_address')); ?>" placeholder="<?php echo e(__('messages.customer.form.tax_address_placeholder')); ?>">
                            <?php if($errors->has('tax_address')): ?>
                                <span class="text-danger">* <?php echo e($errors->first('tax_address')); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Address -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.auth.address')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <input class="form-control" id="address" name="address" type="text" value="<?php echo e(old('address')); ?>" required placeholder="<?php echo e(__('messages.auth.address_placeholder')); ?>">
                        <input type="hidden" name="customer_catalogue_id" value="1">
                        <input type="hidden" name="company" value="">
                        <?php if($errors->has('address')): ?>
                            <span class="text-danger">* <?php echo e($errors->first('address')); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Province and Ward -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(__('messages.auth_customer_edit.province_city')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                            <select name="province_id" class="form-control province setupSelect2" data-target="wards" required>
                                <option value=""><?php echo e(__('messages.auth_customer_edit.select_province_city')); ?></option>
                                <?php if(isset($provinces)): ?>
                                    <?php $__currentLoopData = $provinces; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $province): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option <?php if(old('province_id') == $province->code): ?> selected <?php endif; ?> value="<?php echo e($province->code); ?>"><?php echo e($province->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <?php endif; ?>
                            </select>
                            <?php if($errors->has('province_id')): ?>
                                <span class="text-danger">* <?php echo e($errors->first('province_id')); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(__('messages.auth_customer_edit.ward_commune')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                            <select name="ward_id" class="form-control wards" required>
                                <option value=""><?php echo e(__('messages.auth_customer_edit.select_ward_commune')); ?></option>
                            </select>
                            <?php if($errors->has('ward_id')): ?>
                                <span class="text-danger">* <?php echo e($errors->first('ward_id')); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.auth.email')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <input class="form-control" id="email" name="email" value="<?php echo e(old('email')); ?>" type="email" required placeholder="<?php echo e(__('messages.auth.email_placeholder')); ?>">
                        <?php if($errors->has('email')): ?>
                        <span class="text-danger">* <?php echo e($errors->first('email')); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.auth.password_create')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <div class="position-relative">
                            <input class="form-control" id="password" name="password" type="password" autocomplete="off" minlength="6" required placeholder="<?php echo e(__('messages.auth.password_create_placeholder')); ?>" style="padding-right: 45px;">
                            <span class="password-toggle-icon" onclick="togglePassword('password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <?php if($errors->has('password')): ?>
                        <span class="text-danger">* <?php echo e($errors->first('password')); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('messages.auth.password_confirm')); ?> <span class="text-danger" style="display: inline;">*</span></label>
                        <div class="position-relative">
                            <input class="form-control" id="re_password" name="re_password" type="password" autocomplete="off" minlength="6" required placeholder="<?php echo e(__('messages.auth.password_confirm_placeholder')); ?>" style="padding-right: 45px;">
                            <span class="password-toggle-icon" onclick="togglePassword('re_password', this)">
                                <i class="fas fa-eye"></i>
                            </span>
                        </div>
                        <?php if($errors->has('re_password')): ?>
                        <span class="text-danger">* <?php echo e($errors->first('re_password')); ?></span>
                        <?php endif; ?>
                    </div>
                    <!-- Điều khoản và điều kiện -->
                    <style>
                        
                    
                        input[type=checkbox].custom-checkbox {
                            -webkit-appearance: checkbox;
                            appearance: checkbox;
                            width: 18px;
                            height: 18px;
                            accent-color: #007bff;
                            cursor: pointer;
                            margin-bottom: 6px !important;
                        }

                        .form-check {
                            display: flex;
                            align-items: center; 
                            gap: 6px;
                            padding-left: 4px !important;
                        }

                        .custom-checkbox:focus {
                            outline: none;
                            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
                        }

                        .text-danger {
                            font-size: 16px !important;
                        }

                        .password-toggle-icon {
                            position: absolute;
                            right: 15px;
                            top: 50%;
                            transform: translateY(-50%);
                            cursor: pointer;
                            color: #6c757d;
                            font-size: 18px;
                            z-index: 10;
                            transition: color 0.3s;
                        }

                        .password-toggle-icon:hover {
                            color: #007bff;
                        }
                    </style>

                    <div class="mb-3">
                       
                        <div class="row gx-2">
                            <div class="col-7">
                                <div class="form-check" style="margin-top: 25px">
                                    <input type="checkbox" name="terms" id="terms" class="custom-checkbox">
                                    <label for="terms">
                                        <?php echo e(__('messages.auth.agree_terms')); ?>

                                        <a href="dieu-khoan-va-dieu-kien.html"><?php echo e(__('messages.auth.terms_and_conditions')); ?></a>
                                    </label>
                                </div>
                                <?php if($errors->has('terms')): ?>
                                <span class="text-danger">* <?php echo e($errors->first('terms')); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Google reCAPTCHA -->
                    <div class="mb-3">
                        <?php echo NoCaptcha::display(); ?>

                        <?php if($errors->has('g-recaptcha-response')): ?>
                            <span class="text-danger">* <?php echo e($errors->first('g-recaptcha-response')); ?></span>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn-custom w-100"><?php echo e(__('messages.auth.register')); ?></button>
                </form>
                <?php echo NoCaptcha::renderJs(); ?>


                <hr>
                <p class="text-center mb-2">
                    <?php echo e(__('messages.auth.have_account')); ?>

                    <a href="<?php echo e(route('fe.auth.login')); ?>"><?php echo e(__('messages.auth.login')); ?></a>
                </p>

            </div> <!-- card-body.// -->
        </div> 
        <!-- card .// -->
        <!-- ====== END ĐĂNG KÝ ====== -->
    </div> <!-- container .// -->
</section>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    body {
        background: #f8f9fa;
        font-family: "Segoe UI", sans-serif;
    }

    .card {
        border: none;
        border-radius: 15px;
    }

    .card-body {
        padding: 2rem 2.5rem;
    }

    h4.card-title {
        font-weight: 700;
        font-size: 1.8rem;
        color: #333;
        margin-bottom: 1.5rem;
        text-align: center;
    }

    .form-label {
        font-weight: 600;
        margin-bottom: 0.3rem;
        color: #555;
    }

    .form-control {
        border-radius: 10px;
        padding: 0.6rem 1rem;
        border: 1px solid #ccc;
        transition: border-color 0.3s;
    }

    .form-control:focus {
        border-color: #007bff;
        box-shadow: none;
    }

    .form-check-input {
        width: 1.2em;
        height: 1.2em;
        margin-top: 0.3em;
        margin-right: 0.6em;
        cursor: pointer;
    }

    .form-check-label a {
        color: #007bff;
        text-decoration: underline;
    }

    .btn-custom {
background-color: #00319a;
color: white;
font-weight: 600;
padding: 10px;
border: none;
border-radius: 5px;
transition: background-color 0.3s ease;
}

.btn-custom:hover {
background-color: #0066CC;
}


    .text-danger {
        font-size: 0.9rem;
        margin-top: 0.3rem;
        display: block;
    }

    hr {
        margin-top: 2rem;
        margin-bottom: 1.5rem;
    }

    .text-center a {
        color: #007bff;
        font-weight: 600;
        text-decoration: none;
    }

    .text-center a:hover {
        text-decoration: underline;
    }

    /* Select2 Simple Styles */
    .select2-container {
        width: 100% !important;
    }

    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ccc;
        border-radius: 10px;
    }

    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #007bff;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
        padding-left: 12px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 10px;
    }

    .select2-dropdown {
        border: 1px solid #ccc;
        border-radius: 10px;
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #007bff;
    }
    
</style>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="<?php echo e(asset('backend/library/location.js')); ?>"></script>

<script>
const registerI18n = {
    selectProvincePlaceholder: <?php echo json_encode(__('messages.auth_customer_edit.select_province_city'), 15, 512) ?>,
    selectWardPlaceholder: <?php echo json_encode(__('messages.auth_customer_edit.select_ward_commune'), 15, 512) ?>,
    select2NoResults: <?php echo json_encode(__('messages.auth.select2_no_results'), 15, 512) ?>,
    select2Searching: <?php echo json_encode(__('messages.auth.select2_searching'), 15, 512) ?>,
    locationLoadError: <?php echo json_encode(__('messages.auth.location_load_error'), 15, 512) ?>,
};
// Toggle password visibility
function togglePassword(fieldId, iconElement) {
    const passwordField = document.getElementById(fieldId);
    const icon = iconElement.querySelector('i');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordField.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Toggle organization fields based on customer type
$(document).ready(function() {
    $('input[name="customer_type"]').on('change', function() {
        const customerType = $(this).val();
        if (customerType === 'personal') {
            $('#organization-fields').slideUp();
            // Clear organization fields when personal is selected
            $('#organization-fields input').val('').prop('required', false);
        } else {
            $('#organization-fields').slideDown();
            $('#organization-fields input').prop('required', true);
        }
    });

    // Trigger on page load if old value exists
    $('input[name="customer_type"]:checked').trigger('change');
});

// Initialize location variables for register form
var province_id = '<?php echo e(old("province_id", "")); ?>';
var ward_id = '<?php echo e(old("ward_id", "")); ?>';

// Function to wait for Select2 to load
function waitForSelect2(callback, maxAttempts = 50) {
    let attempts = 0;
    const checkInterval = setInterval(function() {
        attempts++;
        if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
            clearInterval(checkInterval);
            callback();
        } else if (attempts >= maxAttempts) {
            clearInterval(checkInterval);
            console.error('Select2 failed to load after ' + maxAttempts + ' attempts');
        }
    }, 100); // Check every 100ms
}

// Wait for Select2 then initialize
waitForSelect2(function() {
    $(document).ready(function() {
        console.log('Register form: Initializing location functionality');
        console.log('Province ID:', province_id);
        console.log('Ward ID:', ward_id);
        
        // Initialize Select2 for province dropdown
        var $provinceSelect = $('.province.setupSelect2');
        $provinceSelect.select2({
        placeholder: registerI18n.selectProvincePlaceholder,
        allowClear: false,
        width: '100%',
        language: {
            noResults: function() {
                return registerI18n.select2NoResults;
            },
            searching: function() {
                return registerI18n.select2Searching;
            }
        }
    });
    
    // Initialize Select2 for wards dropdown
    var $wardSelect = $('.wards');
    $wardSelect.select2({
        placeholder: registerI18n.selectWardPlaceholder,
        allowClear: false,
        width: '100%',
        language: {
            noResults: function() {
                return registerI18n.select2NoResults;
            },
            searching: function() {
                return registerI18n.select2Searching;
            }
        }
    });
    
    // Function to reinitialize ward Select2
    function reinitWardSelect2() {
        if ($wardSelect.hasClass('select2-hidden-accessible')) {
            $wardSelect.select2('destroy');
        }
        $wardSelect.select2({
            placeholder: registerI18n.selectWardPlaceholder,
            allowClear: false,
            width: '100%',
            language: {
                noResults: function() {
                    return registerI18n.select2NoResults;
                },
                searching: function() {
                    return registerI18n.select2Searching;
                }
            }
        });
    }
    
    // Function to load wards based on province
    function loadWards(provinceId, callback) {
        if (!provinceId) {
            $('.wards').empty().append($('<option></option>').val('').text(registerI18n.selectWardPlaceholder));
            reinitWardSelect2();
            return;
        }
        
        console.log('Loading wards for province:', provinceId);
        
        var ajaxUrl = window.location.origin + '/ajax/location/getLocation';
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            data: {
                data: { location_id: provinceId },
                target: 'wards'
            },
            dataType: 'json',
            success: function(res) {
                if (res && res.html) {
                    $('.wards').html(res.html);
                    reinitWardSelect2();
                    console.log('Wards loaded successfully');
                    if (callback) callback();
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Lỗi khi load xã/phường:', textStatus);
                $('.wards').empty().append($('<option></option>').val('').text(registerI18n.locationLoadError));
                reinitWardSelect2();
            }
        });
    }
    
    // Listen to Select2 select event for province dropdown
    $provinceSelect.on('select2:select', function(e) {
        var selectedValue = $(this).val();
        console.log('Province selected:', selectedValue);
        loadWards(selectedValue);
    });
    
    // Handle clear province
    $provinceSelect.on('select2:clear', function() {
        console.log('Province cleared');
        loadWards(null);
    });
    
    // Load wards if province_id exists (after validation error)
    if (province_id && province_id != '') {
        console.log('Restoring location after validation error...');
        console.log('Province:', province_id, 'Ward:', ward_id);
        
        setTimeout(function() {
            loadWards(province_id, function() {
                // After wards are loaded, select the saved ward_id if exists
                if (ward_id && ward_id != '') {
                    setTimeout(function() {
                        $('.wards').val(ward_id).trigger('change');
                        console.log('Ward restored:', ward_id);
                    }, 150);
                }
            });
        }, 300);
    }
    }); // End $(document).ready
}); // End waitForSelect2
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('frontend.homepage.layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\phusa\resources\views/frontend/auth/customer/register.blade.php ENDPATH**/ ?>