# Laravel Salon Management System — Full Build Guide

---

## OVERVIEW

**Modules:** Auth · Services · Appointments · Payments  
**Stack:** Laravel, MySQL, Bootstrap 5, Blade  
**Architecture:** MVC — Routes → Controller → Model → View

**Database tables we'll create:**
- `users` — (already made by Laravel)
- `services` — salon services
- `appointments` — bookings with customer info + service
- `payments` — payment records linked to appointments

---

## STEP 1 — Create the Project

```bash
composer create-project laravel/laravel salon-system
cd salon-system
```

---

## STEP 2 — Set Up Authentication

```bash
composer require laravel/ui
php artisan ui bootstrap --auth
npm install && npm run build
```

> This generates: login, register views, AuthController logic, and the `/login` `/logout` routes automatically.

---

## STEP 3 — Configure the Database

Edit `.env`:

```env
DB_DATABASE=salon_db
DB_USERNAME=root
DB_PASSWORD=
```

Then create the database in phpMyAdmin or MySQL:
```sql
CREATE DATABASE salon_db;
```

---

## STEP 4 — Migrations

### 4a. Services Table

```bash
php artisan make:migration create_services_table
```

`database/migrations/xxxx_create_services_table.php`:
```php
public function up(): void
{
    Schema::create('services', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->decimal('price', 8, 2);
        $table->string('duration');           // e.g. "30 mins", "1 hour"
        $table->text('description')->nullable();
        $table->timestamps();
    });
}
```

---

### 4b. Appointments Table

```bash
php artisan make:migration create_appointments_table
```

```php
public function up(): void
{
    Schema::create('appointments', function (Blueprint $table) {
        $table->id();
        $table->string('customer_name');
        $table->string('customer_contact');
        $table->foreignId('service_id')->constrained()->onDelete('cascade');
        $table->date('appointment_date');
        $table->time('appointment_time');
        $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])
              ->default('pending');
        $table->timestamps();
    });
}
```

> `foreignId('service_id')->constrained()` = creates a FK that links to `services.id`

---

### 4c. Payments Table

```bash
php artisan make:migration create_payments_table
```

```php
public function up(): void
{
    Schema::create('payments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('appointment_id')->constrained()->onDelete('cascade');
        $table->decimal('amount', 8, 2);
        $table->enum('status', ['paid', 'unpaid'])->default('unpaid');
        $table->date('payment_date')->nullable();
        $table->timestamps();
    });
}
```

### Run all migrations:
```bash
php artisan migrate
```

---

## STEP 5 — Models

### 5a. Service Model

```bash
php artisan make:model Service
```

`app/Models/Service.php`:
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['name', 'price', 'duration', 'description'];

    // A service can have many appointments
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
```

---

### 5b. Appointment Model

```bash
php artisan make:model Appointment
```

`app/Models/Appointment.php`:
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'customer_name', 'customer_contact',
        'service_id', 'appointment_date',
        'appointment_time', 'status'
    ];

    // Appointment belongs to one Service
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    // Appointment has one Payment
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
```

---

### 5c. Payment Model

```bash
php artisan make:model Payment
```

`app/Models/Payment.php`:
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['appointment_id', 'amount', 'status', 'payment_date'];

    // Payment belongs to one Appointment
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
```

> **Relationship summary:**
> - Service → hasMany → Appointments
> - Appointment → belongsTo → Service
> - Appointment → hasOne → Payment
> - Payment → belongsTo → Appointment

---

## STEP 6 — Controllers

```bash
php artisan make:controller ServiceController --resource
php artisan make:controller AppointmentController --resource
php artisan make:controller PaymentController
```

> `--resource` auto-generates: `index, create, store, show, edit, update, destroy`

---

### 6a. ServiceController

`app/Http/Controllers/ServiceController.php`:
```php
<?php
namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    // Show all services
    public function index()
    {
        $services = Service::all();
        return view('services.index', compact('services'));
    }

    // Show create form
    public function create()
    {
        return view('services.create');
    }

    // Store new service
    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'price'    => 'required|numeric|min:0',
            'duration' => 'required|string|max:100',
        ]);

        Service::create($request->all());

        return redirect()->route('services.index')
                         ->with('success', 'Service added successfully.');
    }

    // Show edit form
    public function edit(Service $service)
    {
        return view('services.edit', compact('service'));
    }

    // Update service
    public function update(Request $request, Service $service)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'price'    => 'required|numeric|min:0',
            'duration' => 'required|string|max:100',
        ]);

        $service->update($request->all());

        return redirect()->route('services.index')
                         ->with('success', 'Service updated successfully.');
    }

    // Delete service
    public function destroy(Service $service)
    {
        $service->delete();
        return redirect()->route('services.index')
                         ->with('success', 'Service deleted.');
    }
}
```

---

### 6b. AppointmentController

`app/Http/Controllers/AppointmentController.php`:
```php
<?php
namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index()
    {
        // eager load 'service' and 'payment' to avoid N+1 queries
        $appointments = Appointment::with(['service', 'payment'])->latest()->get();
        return view('appointments.index', compact('appointments'));
    }

    public function create()
    {
        $services = Service::all();
        return view('appointments.create', compact('services'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name'    => 'required|string|max:255',
            'customer_contact' => 'required|string|max:100',
            'service_id'       => 'required|exists:services,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
        ]);

        Appointment::create($request->all());

        return redirect()->route('appointments.index')
                         ->with('success', 'Appointment booked successfully.');
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['service', 'payment']);
        return view('appointments.show', compact('appointment'));
    }

    public function edit(Appointment $appointment)
    {
        $services = Service::all();
        return view('appointments.edit', compact('appointment', 'services'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $request->validate([
            'customer_name'    => 'required|string|max:255',
            'customer_contact' => 'required|string|max:100',
            'service_id'       => 'required|exists:services,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
            'status'           => 'required|in:pending,confirmed,completed,cancelled',
        ]);

        $appointment->update($request->all());

        return redirect()->route('appointments.index')
                         ->with('success', 'Appointment updated.');
    }

    public function destroy(Appointment $appointment)
    {
        $appointment->delete();
        return redirect()->route('appointments.index')
                         ->with('success', 'Appointment deleted.');
    }
}
```

---

### 6c. PaymentController

`app/Http/Controllers/PaymentController.php`:
```php
<?php
namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Appointment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // List all payments
    public function index()
    {
        $payments = Payment::with('appointment.service')->latest()->get();
        return view('payments.index', compact('payments'));
    }

    // Show form to process payment for an appointment
    public function create(Request $request)
    {
        // We pass appointment_id via query string: /payments/create?appointment_id=3
        $appointment = Appointment::with('service')->findOrFail($request->appointment_id);
        return view('payments.create', compact('appointment'));
    }

    // Store the payment
    public function store(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'amount'         => 'required|numeric|min:0',
            'status'         => 'required|in:paid,unpaid',
            'payment_date'   => 'nullable|date',
        ]);

        // Prevent duplicate payments
        $existing = Payment::where('appointment_id', $request->appointment_id)->first();
        if ($existing) {
            return back()->with('error', 'Payment already recorded for this appointment.');
        }

        Payment::create($request->all());

        return redirect()->route('payments.index')
                         ->with('success', 'Payment recorded.');
    }

    // Show form to update payment status
    public function edit(Payment $payment)
    {
        return view('payments.edit', compact('payment'));
    }

    // Update payment status
    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'status'       => 'required|in:paid,unpaid',
            'payment_date' => 'nullable|date',
        ]);

        $payment->update($request->only('status', 'payment_date'));

        return redirect()->route('payments.index')
                         ->with('success', 'Payment status updated.');
    }
}
```

---

## STEP 7 — Routes

`routes/web.php`:
```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PaymentController;

// Default home → redirect to login or dashboard
Route::get('/', function () {
    return redirect()->route('appointments.index');
});

// Auth routes (login/logout/register) - generated by laravel/ui
Auth::routes();

// Protected routes — must be logged in
Route::middleware(['auth'])->group(function () {

    Route::resource('services', ServiceController::class);
    Route::resource('appointments', AppointmentController::class);

    // Payments (no destroy needed per spec)
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
    Route::put('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');

});
```

> **Key concept:** `Route::resource()` auto-generates 7 named routes:
> `index, create, store, show, edit, update, destroy`
> e.g. `route('services.index')`, `route('services.create')`, etc.

---

## STEP 8 — Blade Views (Simple Bootstrap 5)

### Layout: `resources/views/layouts/app.blade.php`
```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Salon System</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
    <a class="navbar-brand" href="#">NailSalon</a>
    <div class="collapse navbar-collapse">
        <ul class="navbar-nav me-auto">
            <li class="nav-item">
                <a class="nav-link" href="{{ route('services.index') }}">Services</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{ route('appointments.index') }}">Appointments</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{ route('payments.index') }}">Payments</a>
            </li>
        </ul>
        <ul class="navbar-nav ms-auto">
            @auth
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-light">Logout</button>
                </form>
            </li>
            @endauth
        </ul>
    </div>
</nav>

<div class="container mt-4">
    {{-- Flash messages --}}
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @yield('content')
</div>

</body>
</html>
```

---

### Services — Index: `resources/views/services/index.blade.php`
```html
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
```

---

### Services — Create: `resources/views/services/create.blade.php`
```html
@extends('layouts.app')

@section('content')
<h4>Add New Service</h4>
<form action="{{ route('services.store') }}" method="POST">
    @csrf
    <div class="mb-3">
        <label>Service Name</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name') }}">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label>Price (₱)</label>
        <input type="number" step="0.01" name="price" class="form-control @error('price') is-invalid @enderror"
               value="{{ old('price') }}">
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mb-3">
        <label>Duration</label>
        <input type="text" name="duration" class="form-control" placeholder="e.g. 30 mins"
               value="{{ old('duration') }}">
    </div>
    <div class="mb-3">
        <label>Description (optional)</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
    </div>
    <a href="{{ route('services.index') }}" class="btn btn-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">Save Service</button>
</form>
@endsection
```

---

### Services — Edit: `resources/views/services/edit.blade.php`
```html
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
```

---

### Appointments — Index: `resources/views/appointments/index.blade.php`
```html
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
```

---

### Appointments — Create: `resources/views/appointments/create.blade.php`
```html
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
```

---

### Appointments — Show: `resources/views/appointments/show.blade.php`
```html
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
```

---

### Appointments — Edit: `resources/views/appointments/edit.blade.php`
```html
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
```

---

### Payments — Index: `resources/views/payments/index.blade.php`
```html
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
```

---

### Payments — Create: `resources/views/payments/create.blade.php`
```html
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
```

---

### Payments — Edit: `resources/views/payments/edit.blade.php`
```html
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
```

---

## STEP 9 — Protect Routes (Middleware)

In each controller's `__construct()`, add auth middleware so unauthenticated users get redirected to login:

```php
public function __construct()
{
    $this->middleware('auth');
}
```

> Or use `Route::middleware(['auth'])->group(...)` in routes (already done in Step 7 — pick one approach).

---

## STEP 10 — Run the App

```bash
php artisan serve
```

Visit `http://127.0.0.1:8000`  
Register an account → Login → Use the system.

---

## QUICK REFERENCE — Key Concepts

| Concept | What it means |
|---|---|
| `$fillable` | Columns that can be mass-assigned via `Model::create()` |
| `compact('var')` | Passes PHP variable to Blade as `$var` |
| `@csrf` | Required in every POST form — Laravel security token |
| `@method('PUT')` | Spoofs PUT/DELETE since HTML only supports GET/POST |
| `Route::resource()` | Auto-registers 7 CRUD routes in one line |
| `with('success', ...)` | Flashes a session message to the next request |
| `->constrained()` | Adds FK constraint matching the table name |
| `with(['rel'])` | Eager loads relationships to avoid N+1 queries |
| `old('field')` | Repopulates form input after validation fails |
| `@error('field')` | Shows validation error message for that field |
| `$loop->iteration` | Blade loop variable — current row number |

---

## COMMON ARTISAN COMMANDS

```bash
php artisan make:model ModelName
php artisan make:migration create_table_name_table
php artisan make:controller NameController --resource
php artisan migrate
php artisan migrate:rollback      # undo last migration
php artisan migrate:fresh         # drop all + re-migrate
php artisan route:list            # see all registered routes
php artisan serve                 # start local dev server
```
