<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProspectController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::redirect('business-leads', 'prospects')->name('business-leads.index');
    Route::resource('prospects', ProspectController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('leads', LeadController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('appointments', AppointmentController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
});

require __DIR__.'/settings.php';
