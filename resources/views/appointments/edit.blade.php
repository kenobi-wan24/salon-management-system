@extends('layouts.app')

@section('content')
<h4>Edit Appointment</h4>
<form action="{{ route('appointments.update', $appointment) }}" method="POST">
    @csrf @method('PUT')
    <div class="mb-3">
        <label>Customer Name</label>
        <input type="text" name="customer_name" class="form-control"
               value="{{ old('customer_name', $appointment->customer_name) }}" required>
    </div>
    <div class="mb-3">
        <label>Contact</label>
        <input type="text" name="customer_contact" class="form-control"
               value="{{ old('customer_contact', $appointment->customer_contact) }}" required>
    </div>
    <div class="mb-3">
        <label>Service</label>
        <select name="service_id" class="form-select" required>
            @foreach($services as $service)
                <option value="{{ $service->id }}"
                    {{ old('service_id', $appointment->service_id) == $service->id ? 'selected' : '' }}>
                    {{ $service->name }} — ₱{{ number_format($service->price, 2) }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label>Date</label>
        <input type="date" name="appointment_date" class="form-control"
               value="{{ old('appointment_date', $appointment->appointment_date) }}" required>
    </div>
    <div class="mb-3">
        <label>Time</label>
        <input type="time" name="appointment_time" class="form-control"
               value="{{ old('appointment_time', $appointment->appointment_time) }}" required>
    </div>
    <div class="mb-3">
        <label>Status</label>
        <select name="status" class="form-select">
            @foreach(['pending','confirmed','completed','cancelled'] as $status)
                <option value="{{ $status }}"
                    {{ old('status', $appointment->status) === $status ? 'selected' : '' }}>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
    </div>
    <a href="{{ route('appointments.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Update</button>
</form>
@endsection