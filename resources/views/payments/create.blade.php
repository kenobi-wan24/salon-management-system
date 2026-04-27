@extends('layouts.app')

@section('content')
<h4>Process Payment</h4>

<div class="card mb-3 w-50">
    <div class="card-body">
        <p><strong>Customer:</strong> {{ $appointment->customer_name }}</p>
        <p><strong>Service:</strong> {{ $appointment->service->name }}</p>
        <p><strong>Date:</strong> {{ $appointment->appointment_date }}</p>
        <p><strong>Amount Due:</strong> ₱{{ number_format($appointment->service->price, 2) }}</p>
    </div>
</div>

<form action="{{ route('payments.store') }}" method="POST">
    @csrf
    <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">

    <div class="mb-3">
        <label>Amount (₱)</label>
        <input type="number" step="0.01" name="amount" class="form-control"
               value="{{ $appointment->service->price }}" required>
    </div>
    <div class="mb-3">
        <label>Status</label>
        <select name="status" class="form-select">
            <option value="paid">Paid</option>
            <option value="unpaid">Unpaid</option>
        </select>
    </div>
    <div class="mb-3">
        <label>Payment Date</label>
        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}">
    </div>
    <a href="{{ route('appointments.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-success">Record Payment</button>
</form>
@endsection