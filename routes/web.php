<?php

use App\Http\Controllers\BusinessLeadController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::resource('business-leads', BusinessLeadController::class)
        ->only(['index', 'store', 'update']);
});

require __DIR__.'/settings.php';
