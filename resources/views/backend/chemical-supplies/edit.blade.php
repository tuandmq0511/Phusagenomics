@extends('backend.dashboard.layout')
@section('content')
<div class="container mt-4">
    <h2>{{ __('chemical.backend.edit_title') }}</h2>
    <form action="{{ route('chemical-supplies.update', $supply->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label>{{ __('chemical.backend.package_name') }} <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required value="{{ old('name', $supply->name) }}">
        </div>
        <div class="form-group">
            <label>{{ __('chemical.backend.price_vnd') }} <span class="text-danger">*</span></label>
            <input type="number" name="price" class="form-control" required min="0" value="{{ old('price', $supply->price) }}">
        </div>
        <div class="form-group">
            <label>{{ __('chemical.backend.description') }}</label>
            <textarea name="description" class="form-control">{{ old('description', $supply->description) }}</textarea>
        </div>
        <div class="form-group">
            <label>{{ __('chemical.backend.status') }}</label>
            <select name="status" class="form-control">
                <option value="1" {{ old('status', $supply->status)==1 ? 'selected' : '' }}>{{ __('chemical.backend.visible') }}</option>
                <option value="0" {{ old('status', $supply->status)==0 ? 'selected' : '' }}>{{ __('chemical.backend.hidden') }}</option>
            </select>
        </div>
        <button type="submit" class="btn btn-success">{{ __('chemical.backend.update') }}</button>
        <a href="{{ route('chemical-supplies.index') }}" class="btn btn-secondary">{{ __('chemical.backend.back') }}</a>
    </form>
</div>
@endsection 