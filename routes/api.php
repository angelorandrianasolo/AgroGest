<?php

use App\Http\Controllers\Api\RecolteController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\ParcelleController;
use App\Http\Controllers\Api\CampagneController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'exploitation.access'])->group(function () {
    Route::get('/exploitations/{exploitation}/stocks', [StockController::class, 'index']);
    Route::post('/exploitations/{exploitation}/mouvements-stock', [StockController::class, 'storeMouvement']);

    Route::get('/exploitations/{exploitation}/recoltes', [RecolteController::class, 'index']);
    Route::post('/exploitations/{exploitation}/recoltes', [RecolteController::class, 'store']);

    Route::get('/exploitations/{exploitation}/parcelles', [ParcelleController::class, 'index']);
    Route::post('/exploitations/{exploitation}/parcelles', [ParcelleController::class, 'store']);
    Route::put('/exploitations/{exploitation}/parcelles/{parcelle}', [ParcelleController::class, 'update']);

    Route::get('/exploitations/{exploitation}/campagnes', [CampagneController::class, 'index']);
    Route::post('/exploitations/{exploitation}/campagnes', [CampagneController::class, 'store']);
    Route::put('/exploitations/{exploitation}/campagnes/{campagne}', [CampagneController::class, 'update']);
});
