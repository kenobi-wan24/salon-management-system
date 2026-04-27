@extends('layouts.app')

@section('content')
<h4>New Booking</h4>
<form action="{{ route('appointments.store') }}" method="POST">
    @csrf
    <div class="mb-3">
        <label>Customer Name</label>
        <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}" required>
    </div>
    <div class="mb-3">
        <label>Contact (Phone / Email)</label>
        <input type="text" name="customer_contact" class="form-control" value="{{ old('customer_contact') }}" required>
    </div>
    <div class="mb-3">
        <label>Service</label>
        <select name="service_id" class="form-select" required>
            <option value="">-- Select Service --</option>
            @foreach($services as $service)
                <option value="{{ $service->id }}" {{ old('service_id') == $service->id ? 'selected' : '' }}>
                    {{ $service->name }} — ₱{{ number_format($service->price, 2) }} ({{ $service->duration }})
                </option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label>Date</label>
        <input type="date" name="appointment_date" class="form-control" value="{{ old('appointment_date') }}" required>
    </div>
    <div class="mb-3">
        <label>Time</label>
        <input type="time" name="appointment_time" class="form-control" value="{{ old('appointment_time') }}" required>
    </div>
    <a href="{{ route('appointments.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Book Appointment</button>
</form>
@endsection