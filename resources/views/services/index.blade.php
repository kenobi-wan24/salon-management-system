@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h4>Services</h4>
    <a href="{{ route('services.create') }}" class="btn btn-primary">+ Add Service</a>
</div>

<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>#</th><th>Name</th><th>Price</th><th>Duration</th><th>Description</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($services as $service)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $service->name }}</td>
            <td>₱{{ number_format($service->price, 2) }}</td>
            <td>{{ $service->duration }}</td>
            <td>{{ $service->description ?? '—' }}</td>
            <td>
                <a href="{{ route('services.edit', $service) }}" class="btn btn-sm btn-warning">Edit</a>
                <form action="{{ route('services.destroy', $service) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Delete this service?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="6" class="text-center">No services yet.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection