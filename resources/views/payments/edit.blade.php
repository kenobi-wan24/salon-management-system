@extends('layouts.app')

@section('content')
<h4>Update Payment Status</h4>

<div class="card mb-3 w-50">
    <div class="card-body">
        <p><strong>Customer:</strong> {{ $payment->appointment->customer_name }}</p>
        <p><strong>Service:</strong> {{ $payment->appointment->service->name }}</p>
        <p><strong>Amount:</strong> ₱{{ number_format($payment->amount, 2) }}</p>
    </div>
</div>

<form action="{{ route('payments.update', $payment) }}" method="POST">
    @csrf @method('PUT')
    <div class="mb-3">
        <label>Status</label>
        <select name="status" class="form-select">
            <option value="paid" {{ $payment->status === 'paid' ? 'selected' : '' }}>Paid</option>
            <option value="unpaid" {{ $payment->status === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
        </select>
    </div>
    <div class="mb-3">
        <label>Payment Date</label>
        <input type="date" name="payment_date" class="form-control"
               value="{{ $payment->payment_date ?? date('Y-m-d') }}">
    </div>
    <a href="{{ route('payments.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Update</button>
</form>
@endsection