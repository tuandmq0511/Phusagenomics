<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ __($config['seo'][$config['method']]['title'] ?? 'lab.backend.location.title') }}</h3>
    </div>

    <form action="{{ isset($model) ? route('location.update', $model->id) : route('location.store') }}" 
          method="POST">
        @csrf
        @if(isset($model))
            @method('PUT')
        @endif

        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label for="province_code">
                            {{ __('lab.backend.location.form.select_province') }} <span class="text-danger">*</span>
                        </label>
                        <select class="form-control @error('province_code') is-invalid @enderror" 
                                id="province_code" 
                                name="province_code" 
                                required>
                            <option value="">{{ __('lab.backend.location.form.select_province_placeholder') }}</option>
                            @foreach($provinces as $province)
                                <option value="{{ $province->code }}" 
                                    {{ old('province_code', $model->province_code ?? '') == $province->code ? 'selected' : '' }}>
                                    {{ $province->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('province_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">
                            {{ __('lab.backend.location.form.province_note') }}
                        </small>
                    </div>
                </div>
            </div>

            @if(isset($model))
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <strong>{{ __('lab.backend.location.form.info_label') }}</strong>
                            {{ __('lab.backend.location.form.rooms_info', ['count' => $model->labs_count ?? $model->labs()->count()]) }}
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="card-footer">
            <div class="d-flex justify-content-between">
                <a href="{{ route('location.index') }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> {{ __('lab.backend.common.back') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> {{ isset($model) ? __('lab.backend.common.update') : __('lab.backend.location.form.create') }}
                </button>
            </div>
        </div>
    </form>
</div>

@if($errors->any())
    <script>
        @foreach($errors->all() as $error)
            toastr.error('{{ $error }}');
        @endforeach
    </script>
@endif

