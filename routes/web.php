<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProspectController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? to_route('leads.index')
    : to_route('login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->middleware('can:viewAdminDashboard')
        ->name('dashboard');
    Route::get('queue', [QueueController::class, 'index'])
        ->middleware('can:accessSetterQueue')
        ->name('queue.index');
    Route::post('callbacks/{callback}/complete', [QueueController::class, 'completeCallback'])
        ->middleware('can:accessSetterQueue')
        ->name('callbacks.complete');
    Route::get('users', [UserController::class, 'index'])
        ->middleware('can:manageUsers')
        ->name('users.index');
    Route::post('users', [UserController::class, 'store'])
        ->middleware('can:manageUsers')
        ->name('users.store');
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('can:manageUsers')
        ->name('users.update');
    Route::redirect('business-leads', 'prospects')->name('business-leads.index');
    Route::post('prospects/{prospect}/convert-to-lead', [ProspectController::class, 'convertToLead'])
        ->name('prospects.convert-to-lead');
    Route::resource('prospects', ProspectController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
    Route::get('leads/duplicates', [LeadController::class, 'duplicates'])
        ->name('leads.duplicates');
    Route::post('leads/{lead}/activities', [LeadController::class, 'storeActivity'])
        ->name('leads.activities.store');
    Route::post('leads/{lead}/contacts', [LeadController::class, 'storeContact'])
        ->name('leads.contacts.store');
    Route::put('leads/{lead}/contacts/{contact}', [LeadController::class, 'updateContact'])
        ->name('leads.contacts.update');
    Route::post('leads/{lead}/submit-qualification', [LeadController::class, 'submitForQualification'])
        ->name('leads.submit-qualification');
    Route::post('leads/{lead}/claim', [LeadController::class, 'claimForContacting'])
        ->name('leads.claim');
    Route::post('leads/{lead}/book-appointment', [LeadController::class, 'bookAppointment'])
        ->name('leads.book-appointment');
    Route::post('leads/{lead}/appointments/{appointment}/outcome', [LeadController::class, 'recordAppointmentOutcome'])
        ->name('leads.appointments.outcome');
    Route::post('leads/{lead}/won', [LeadController::class, 'markWon'])
        ->name('leads.won');
    Route::post('leads/{lead}/lost', [LeadController::class, 'markLost'])
        ->name('leads.lost');
    Route::post('leads/{lead}/reopen', [LeadController::class, 'reopen'])
        ->name('leads.reopen');
    Route::post('leads/{lead}/move-stage', [LeadController::class, 'moveStage'])
        ->name('leads.move-stage');
    Route::resource('leads', LeadController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::post('appointments/{appointment}/outcome', [AppointmentController::class, 'recordOutcome'])
        ->name('appointments.outcome');
    Route::post('appointments/{appointment}/complete', [AppointmentController::class, 'complete'])
        ->name('appointments.complete');
    Route::resource('appointments', AppointmentController::class)
        ->only(['index', 'create', 'store', 'edit', 'update']);
});

require __DIR__.'/settings.php';
