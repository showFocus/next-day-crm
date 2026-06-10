<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProspectController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? to_route('leads.index')
    : to_route('login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')
        ->middleware('can:viewAdminDashboard')
        ->name('dashboard');
    Route::inertia('queue', 'queue/index')
        ->middleware('can:accessSetterQueue')
        ->name('queue.index');
    Route::inertia('users', 'users/index')
        ->middleware('can:manageUsers')
        ->name('users.index');
    Route::redirect('business-leads', 'prospects')->name('business-leads.index');
    Route::post('prospects/{prospect}/convert-to-lead', [ProspectController::class, 'convertToLead'])
        ->name('prospects.convert-to-lead');
    Route::resource('prospects', ProspectController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('leads/{lead}/book-appointment', [LeadController::class, 'bookAppointment'])
        ->name('leads.book-appointment');
    Route::resource('leads', LeadController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('appointments/{appointment}/complete', [AppointmentController::class, 'complete'])
        ->name('appointments.complete');
    Route::resource('appointments', AppointmentController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
});

require __DIR__.'/settings.php';
