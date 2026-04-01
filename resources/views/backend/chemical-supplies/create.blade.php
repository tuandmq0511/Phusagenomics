@extends('backend.dashboard.layout')
@section('content')
<div class="container mt-4">
    <h2>{{ __('chemical.backend.create_title') }}</h2>
    <form action="{{ route('chemical-supplies.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label>{{ __('chemical.backend.package_name') }} <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required value="{{ old('name') }}">
        </div>
        <div class="form-group">
            <label>{{ __('chemical.backend.price_vnd') }} <span class="text-danger">*</span></label>
            <input type="number" name="price" class="form-control" required min="0" value="{{ old('price') }}">
        </div>
        <div class="form-group">
            <label>{{ __('chemical.backend.description') }}</label>
            <textarea name="description" class="form-control">{{ old('description') }}</textarea>
        </div>
        <div class="form-group">
            <label>{{ __('chemical.backend.status') }}</label>
            <select name="status" class="form-control">
                <option value="1" {{ old('status', 1)==1 ? 'selected' : '' }}>{{ __('chemical.backend.visible') }}</option>
                <option value="0" {{ old('status')==="0" ? 'selected' : '' }}>{{ __('chemical.backend.hidden') }}</option>
            </select>
        </div>
        <button type="submit" class="btn btn-success">{{ __('chemical.backend.save') }}</button>
        <a href="{{ route('chemical-supplies.index') }}" class="btn btn-secondary">{{ __('chemical.backend.back') }}</a>
    </form>
</div>
@endsection 