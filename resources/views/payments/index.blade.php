@extends('layouts.app')

@section('content')
<h4 class="mb-3">Payment History</h4>

<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>#</th><th>Customer</th><th>Service</th>
            <th>Amount</th><th>Status</th><th>Payment Date</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payments as $payment)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $payment->appointment->customer_name }}</td>
            <td>{{ $payment->appointment->service->name }}</td>
            <td>₱{{ number_format($payment->amount, 2) }}</td>
            <td>
                <span class="badge bg-{{ $payment->status === 'paid' ? 'success' : 'warning text-dark' }}">
                    {{ ucfirst($payment->status) }}
                </span>
            </td>
            <td>{{ $payment->payment_date ?? '—' }}</td>
            <td>
                <a href="{{ route('payments.edit', $payment) }}" class="btn btn-sm btn-warning">Update Status</a>
            </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center">No payments recorded.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection