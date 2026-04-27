@extends('layouts.app')

@section('content')
<h4>Edit Service</h4>
<form action="{{ route('services.update', $service) }}" method="POST">
    @csrf @method('PUT')
    <div class="mb-3">
        <label>Service Name</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $service->name) }}">
    </div>
    <div class="mb-3">
        <label>Price (₱)</label>
        <input type="number" step="0.01" name="price" class="form-control"
               value="{{ old('price', $service->price) }}">
    </div>
    <div class="mb-3">
        <label>Duration</label>
        <input type="text" name="duration" class="form-control"
               value="{{ old('duration', $service->duration) }}">
    </div>
    <div class="mb-3">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description', $service->description) }}</textarea>
    </div>
    <a href="{{ route('services.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Update Service</button>
</form>
@endsection