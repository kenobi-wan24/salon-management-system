@extends('layouts.app')

@section('content')
<h4>Add New Service</h4>
<form action="{{ route('services.store') }}" method="POST">
    @csrf
    <div class="mb-3">
        <label>Service Name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name') }}">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label>Price (₱)</label>
        <input type="number" step="0.01" name="price" class="form-control @error('price') is-invalid @enderror"
               value="{{ old('price') }}">
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label>Duration</label>
        <input type="text" name="duration" class="form-control" placeholder="e.g. 30 mins"
               value="{{ old('duration') }}">
    </div>
    <div class="mb-3">
        <label>Description (optional)</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
    </div>
    <a href="{{ route('services.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Save Service</button>
</form>
@endsection