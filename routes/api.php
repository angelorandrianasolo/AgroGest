<?php

use App\Http\Controllers\Api\RecolteController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\ParcelleController;
use App\Http\Controllers\Api\CampagneController;
use App\Http\Controllers\Api\MaraichageController;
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

    Route::get('/exploitations/{exploitation}/taches', [MaraichageController::class, 'taches']);
    Route::post('/exploitations/{exploitation}/taches', [MaraichageController::class, 'storeTache']);
    Route::put('/exploitations/{exploitation}/taches/{tache}', [MaraichageController::class, 'updateTache']);

    Route::get('/exploitations/{exploitation}/irrigations', [MaraichageController::class, 'irrigations']);
    Route::post('/exploitations/{exploitation}/irrigations', [MaraichageController::class, 'storeIrrigation']);
    Route::put('/exploitations/{exploitation}/irrigations/{irrigation}', [MaraichageController::class, 'updateIrrigation']);

    Route::get('/exploitations/{exploitation}/fertilisations', [MaraichageController::class, 'fertilisations']);
    Route::post('/exploitations/{exploitation}/fertilisations', [MaraichageController::class, 'storeFertilisation']);
    Route::put('/exploitations/{exploitation}/fertilisations/{fertilisation}', [MaraichageController::class, 'updateFertilisation']);

    Route::get('/exploitations/{exploitation}/surveillances-sanitaires', [MaraichageController::class, 'sanitaires']);
    Route::post('/exploitations/{exploitation}/surveillances-sanitaires', [MaraichageController::class, 'storeSanitaire']);
    Route::put('/exploitations/{exploitation}/surveillances-sanitaires/{sanitaire}', [MaraichageController::class, 'updateSanitaire']);

    Route::get('/exploitations/{exploitation}/ventes', [MaraichageController::class, 'ventes']);
    Route::post('/exploitations/{exploitation}/ventes', [MaraichageController::class, 'storeVente']);
    Route::put('/exploitations/{exploitation}/ventes/{vente}', [MaraichageController::class, 'updateVente']);

    Route::get('/exploitations/{exploitation}/lots-recoltes', [MaraichageController::class, 'lots']);
    Route::post('/exploitations/{exploitation}/lots-recoltes', [MaraichageController::class, 'storeLot']);
    Route::put('/exploitations/{exploitation}/lots-recoltes/{lot}', [MaraichageController::class, 'updateLot']);

    Route::get('/exploitations/{exploitation}/clients', [MaraichageController::class, 'clients']);
    Route::get('/exploitations/{exploitation}/fournisseurs', [MaraichageController::class, 'fournisseurs']);
    Route::get('/exploitations/{exploitation}/assolements', [MaraichageController::class, 'assolements']);

    Route::get('/exploitations/{exploitation}/varietes', [MaraichageController::class, 'varietes']);
    Route::post('/exploitations/{exploitation}/varietes', [MaraichageController::class, 'storeVariete']);
    Route::get('/exploitations/{exploitation}/materiels', [MaraichageController::class, 'materiels']);
    Route::post('/exploitations/{exploitation}/materiels', [MaraichageController::class, 'storeMateriel']);

    // Élevage (thème complémentaire)
    Route::get('/exploitations/{exploitation}/troupeaux', [\App\Http\Controllers\Api\ElevageController::class, 'troupeaux']);
    Route::post('/exploitations/{exploitation}/troupeaux', [\App\Http\Controllers\Api\ElevageController::class, 'storeTroupeau']);
    Route::post('/exploitations/{exploitation}/soins-animaux', [\App\Http\Controllers\Api\ElevageController::class, 'storeSoin']);
    Route::post('/exploitations/{exploitation}/productions-animales', [\App\Http\Controllers\Api\ElevageController::class, 'storeProduction']);
});
