@extends('layouts.app')

@section('content')
<h4>Appointment Details</h4>
<table class="table table-bordered w-50">
    <tr><th>Customer</th><td>{{ $appointment->customer_name }}</td></tr>
    <tr><th>Contact</th><td>{{ $appointment->customer_contact }}</td></tr>
    <tr><th>Service</th><td>{{ $appointment->service->name }}</td></tr>
    <tr><th>Price</th><td>₱{{ number_format($appointment->service->price, 2) }}</td></tr>
    <tr><th>Date</th><td>{{ $appointment->appointment_date }}</td></tr>
    <tr><th>Time</th><td>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</td></tr>
    <tr><th>Status</th><td>{{ ucfirst($appointment->status) }}</td></tr>
    <tr>
        <th>Payment</th>
        <td>
            @if($appointment->payment)
                {{ ucfirst($appointment->payment->status) }} — ₱{{ number_format($appointment->payment->amount, 2) }}
            @else
                Not yet processed
            @endif
        </td>
    </tr>
</table>
<a href="{{ route('appointments.index') }}" class="btn btn-secondary">Back</a>
<a href="{{ route('appointments.edit', $appointment) }}" class="btn btn-warning">Edit</a>
@endsection