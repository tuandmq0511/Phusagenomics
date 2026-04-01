@extends('backend.dashboard.layout')

@section('title', __('accumulated_fund.create_promotion_title'))

@section('content')
@include('backend.dashboard.component.breadcrumb', ['title' => __('accumulated_fund.create_promotion_title')])

<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>{{ __('accumulated_fund.create_promotion_title') }}</h5>
                    <div class="ibox-tools">
                        <a href="{{ route('admin.accumulated-fund.promotions') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> {{ __('accumulated_fund.back') }}
                        </a>
                        <a class="collapse-link">
                            <i class="fa fa-chevron-up"></i>
                        </a>
                    </div>
                </div>
                <div class="ibox-content">
                    <form method="POST" action="{{ route('admin.accumulated-fund.store-promotion') }}">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="code">{{ __('accumulated_fund.promotion_code') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" 
                                           value="{{ old('code') }}" required>
                                    @error('code')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="name">{{ __('accumulated_fund.promotion_name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                                           value="{{ old('name') }}" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description">{{ __('accumulated_fund.description') }}</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" 
                                      rows="3">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="type">{{ __('accumulated_fund.promotion_type') }} <span class="text-danger">*</span></label>
                                    <select name="type" id="type" class="form-control @error('type') is-invalid @enderror" required>
                                        <option value="">{{ __('accumulated_fund.choose_type') }}</option>
                                        <option value="percentage" {{ old('type') == 'percentage' ? 'selected' : '' }}>{{ __('accumulated_fund.percentage') }} (%)</option>
                                        <option value="fixed" {{ old('type') == 'fixed' ? 'selected' : '' }}>{{ __('accumulated_fund.fixed') }} (VNĐ)</option>
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="value">{{ __('accumulated_fund.value') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="value" id="value" class="form-control @error('value') is-invalid @enderror" 
                                           value="{{ old('value') }}" required min="1" step="1">
                                    @error('value')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="min_amount">{{ __('accumulated_fund.minimum_amount_vnd') }}</label>
                                    <input type="number" name="min_amount" id="min_amount" class="form-control @error('min_amount') is-invalid @enderror" 
                                           value="{{ old('min_amount', 0) }}" min="0" step="1">
                                    @error('min_amount')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="max_discount">{{ __('accumulated_fund.max_discount_vnd') }}</label>
                                    <input type="number" name="max_discount" id="max_discount" class="form-control @error('max_discount') is-invalid @enderror" 
                                           value="{{ old('max_discount') }}" min="0" step="1">
                                    <small class="form-text text-muted">{{ __('accumulated_fund.apply_percentage_only') }}</small>
                                    @error('max_discount')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="max_usage">{{ __('accumulated_fund.max_usage') }}</label>
                                    <input type="number" name="max_usage" id="max_usage" class="form-control @error('max_usage') is-invalid @enderror" 
                                           value="{{ old('max_usage') }}" min="1">
                                    <small class="form-text text-muted">{{ __('accumulated_fund.blank_unlimited') }}</small>
                                    @error('max_usage')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="is_active">{{ __('accumulated_fund.status') }}</label>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" name="is_active" id="is_active" class="custom-control-input" 
                                               value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_active">{{ __('accumulated_fund.visible') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="start_date">{{ __('accumulated_fund.start_date') }}</label>
                                    <input type="datetime-local" name="start_date" id="start_date" class="form-control @error('start_date') is-invalid @enderror" 
                                           value="{{ old('start_date') }}">
                                    @error('start_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="end_date">{{ __('accumulated_fund.end_date') }}</label>
                                    <input type="datetime-local" name="end_date" id="end_date" class="form-control @error('end_date') is-invalid @enderror" 
                                           value="{{ old('end_date') }}">
                                    @error('end_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> {{ __('accumulated_fund.create_promotion_btn') }}
                            </button>
                            <a href="{{ route('admin.accumulated-fund.promotions') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> {{ __('accumulated_fund.cancel') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-generate code if empty
document.getElementById('name').addEventListener('input', function() {
    const codeField = document.getElementById('code');
    if (!codeField.value) {
        const name = this.value;
        const code = name.toUpperCase().replace(/[^A-Z0-9]/g, '').substring(0, 10);
        codeField.value = code;
    }
});

// Show/hide max_discount based on type
document.getElementById('type').addEventListener('change', function() {
    const maxDiscountField = document.getElementById('max_discount');
    const maxDiscountGroup = maxDiscountField.closest('.form-group');
    
    if (this.value === 'percentage') {
        maxDiscountGroup.style.display = 'block';
    } else {
        maxDiscountGroup.style.display = 'none';
        maxDiscountField.value = '';
    }
});
</script>
@endsection


