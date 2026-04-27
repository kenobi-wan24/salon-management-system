<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Appointment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with('appointment.service')->latest()->get();
        return view('payments.index', compact('payments'));
    }

    public function create(Request $request)
    {
        $appointment = Appointment::with('service')->findOrFail($request->appointment_id);
        return view('payments.create', compact('appointment'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'amount' => 'required|numeric|min:0',
            'status' => 'required|in:paid,unpaid',
            'payment_date' => 'required|date',
        ]);

        $existing = Payment::where('appointment_id', $request->appointment_id)->first();
        if ($existing) {
            return back()->with('error', 'Payment already recorded for this appointment.');
        }

        Payment::create($request->all()); 
        return redirect()->route('payments.index')
                        ->with('success', 'Payment recorded.');
    }

    public function edit(Payment $payment)
    {
        return view('payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'status' => 'required|in:paid,unpaid',
            'payment_date' => 'nullable|date',
        ]);

        $payment->update($request->only('status', 'payment_date'));

        return redirect()->route('payments.index')
                        ->with('success', 'Payment updated.');
    }
}
