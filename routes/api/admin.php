<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::controller(AdminController::class)->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('company-requests','getCompanyRequests');
    Route::get('company-requests/{id}','getCompanyDetails');
    Route::get('event-requests','getEventRequests');
    Route::get('event-requests/{id}','getEventRequestDetails');

    Route::post('approve-event-requests','approveEventRequest');

    Route::get('sectors','getSectors');
    Route::post('sectors/add','addSector');
    Route::get('sectors/{id}','deleteSector');

    Route::get('halls','getHalls');
    Route::get('halls/{id}','getHallDetails');
    Route::post('halls/add','addHall');
    Route::post('halls/update','updateHall');
    Route::get('halls/delete/{id}','deleteHall');

    Route::post('halls/assignSector','attachSector');
    Route::post('halls/detach-sector','detachSector');
    Route::post('halls/createBooth','addBooth');
    Route::get('halls/booth/{id}','deleteBooth');
});
