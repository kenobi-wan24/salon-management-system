@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h4>Appointments</h4>
    <a href="{{ route('appointments.create') }}" class="btn btn-primary">+ New Booking</a>
</div>

<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>#</th><th>Customer</th><th>Contact</th><th>Service</th>
            <th>Date</th><th>Time</th><th>Status</th><th>Payment</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($appointments as $appointment)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $appointment->customer_name }}</td>
            <td>{{ $appointment->customer_contact }}</td>
            <td>{{ $appointment->service->name }}</td>
            <td>{{ $appointment->appointment_date }}</td>
            <td>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</td>
            <td>
                <span class="badge bg-{{ 
                    $appointment->status === 'completed' ? 'success' : 
                    ($appointment->status === 'cancelled' ? 'danger' : 
                    ($appointment->status === 'confirmed' ? 'info' : 'secondary')) }}">
                    {{ ucfirst($appointment->status) }}
                </span>
            </td>
            <td>
                @if($appointment->payment)
                    <span class="badge bg-{{ $appointment->payment->status === 'paid' ? 'success' : 'warning text-dark' }}">
                        {{ ucfirst($appointment->payment->status) }}
                    </span>
                @else
                    <a href="{{ route('payments.create', ['appointment_id' => $appointment->id]) }}"
                       class="btn btn-sm btn-outline-success">Process</a>
                @endif
            </td>
            <td>
                <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-info">View</a>
                <a href="{{ route('appointments.edit', $appointment) }}" class="btn btn-sm btn-warning">Edit</a>
                <form action="{{ route('appointments.destroy', $appointment) }}" method="POST"
                      class="d-inline" onsubmit="return confirm('Delete this appointment?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Del</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="9" class="text-center">No appointments yet.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection