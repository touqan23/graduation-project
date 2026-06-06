<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::controller(AdminController::class)->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('company-requests','getCompanyRequests');
    Route::get('event-requests','getEventRequests');
    Route::post('approve-event-requests','approveEventRequest');
});
