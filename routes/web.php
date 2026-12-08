<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CampagneController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExploitationController;
use App\Http\Controllers\Web\ParcelleController;
use App\Http\Controllers\Web\RecolteController;
use App\Http\Controllers\Web\StockController;
use App\Http\Controllers\Web\ActiviteController;
use App\Http\Controllers\Web\ObservationController;
use App\Http\Controllers\Web\TraitementController;
use App\Http\Controllers\Web\FinanceController;
use App\Http\Controllers\Web\PrevisionController;
use App\Http\Controllers\Web\MembreController;
use App\Http\Controllers\Web\CultureController;
use App\Http\Controllers\Web\UniteMesureController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ProfilController;
use App\Http\Controllers\Web\AdminUserController;
use App\Http\Controllers\Web\RechercheController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/recherche', [RechercheController::class, 'index'])->name('recherche.index');
    Route::get('/cultures', [CultureController::class, 'index'])->name('cultures.index');
    Route::post('/cultures', [CultureController::class, 'store'])->name('cultures.store');
    Route::post('/cultures/{culture}', [CultureController::class, 'update'])->name('cultures.update');
    Route::get('/unites', [UniteMesureController::class, 'index'])->name('unites.index');
    Route::post('/unites', [UniteMesureController::class, 'store'])->name('unites.store');
    Route::post('/unites/{unite}', [UniteMesureController::class, 'update'])->name('unites.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/lire-tout', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/lire', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/mot-de-passe', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::get('/admin/utilisateurs', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/utilisateurs', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::post('/admin/utilisateurs/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');

    Route::get('/exploitations', [ExploitationController::class, 'index'])->name('exploitations.index');
    Route::get('/exploitations/create', [ExploitationController::class, 'create'])->name('exploitations.create');
    Route::post('/exploitations', [ExploitationController::class, 'store'])->name('exploitations.store');

    Route::middleware('exploitation.access')->group(function () {
    Route::get('/exploitations/{exploitation}', [ExploitationController::class, 'show'])->name('exploitations.show');
    Route::get('/exploitations/{exploitation}/modifier', [ExploitationController::class, 'edit'])->name('exploitations.edit');
    Route::post('/exploitations/{exploitation}/modifier', [ExploitationController::class, 'update'])->name('exploitations.update');

    Route::get('/exploitations/{exploitation}/parcelles', [ParcelleController::class, 'index'])->name('parcelles.index');
    Route::post('/exploitations/{exploitation}/parcelles', [ParcelleController::class, 'store'])->name('parcelles.store');
    Route::post('/exploitations/{exploitation}/parcelles/{parcelle}', [ParcelleController::class, 'update'])->name('parcelles.update');

    Route::get('/exploitations/{exploitation}/campagnes', [CampagneController::class, 'index'])->name('campagnes.index');
    Route::post('/exploitations/{exploitation}/campagnes', [CampagneController::class, 'store'])->name('campagnes.store');
    Route::post('/exploitations/{exploitation}/campagnes/{campagne}/demarrer', [CampagneController::class, 'demarrer'])->name('campagnes.demarrer');
    Route::post('/exploitations/{exploitation}/campagnes/{campagne}/terminer', [CampagneController::class, 'terminer'])->name('campagnes.terminer');
    Route::post('/exploitations/{exploitation}/campagnes/{campagne}/modifier', [CampagneController::class, 'update'])->name('campagnes.update');

    Route::get('/exploitations/{exploitation}/stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::post('/exploitations/{exploitation}/stocks', [StockController::class, 'storeIntrant'])->name('stocks.storeIntrant');
    Route::post('/exploitations/{exploitation}/stocks/intrants/{intrant}', [StockController::class, 'updateIntrant'])->name('stocks.updateIntrant');
    Route::post('/exploitations/{exploitation}/mouvements-stock', [StockController::class, 'storeMouvement'])->name('stocks.mouvements.store');
    Route::post('/exploitations/{exploitation}/mouvements-stock/{mouvement}/annuler', [StockController::class, 'annulerMouvement'])->name('stocks.mouvements.annuler');

    Route::get('/exploitations/{exploitation}/audit', [\App\Http\Controllers\Web\AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/exploitations/{exploitation}/rapports', [\App\Http\Controllers\Web\RapportController::class, 'index'])->name('rapports.index');
    Route::get('/exploitations/{exploitation}/rapports/export', [\App\Http\Controllers\Web\RapportController::class, 'export'])->name('rapports.export');
    Route::post('/exploitations/{exploitation}/rapports/generer', [\App\Http\Controllers\Web\RapportController::class, 'genererAsync'])->name('rapports.generer');

    Route::get('/exploitations/{exploitation}/recoltes', [RecolteController::class, 'index'])->name('recoltes.index');
    Route::post('/exploitations/{exploitation}/recoltes', [RecolteController::class, 'store'])->name('recoltes.store');
    Route::post('/exploitations/{exploitation}/recoltes/{recolte}/valider', [RecolteController::class, 'valider'])->name('recoltes.valider');
    Route::post('/exploitations/{exploitation}/recoltes/{recolte}/rejeter', [RecolteController::class, 'rejeter'])->name('recoltes.rejeter');
    Route::post('/exploitations/{exploitation}/recoltes/{recolte}/modifier', [RecolteController::class, 'update'])->name('recoltes.update');
    Route::post('/exploitations/{exploitation}/recoltes/{recolte}/resoumettre', [RecolteController::class, 'resoumettre'])->name('recoltes.resoumettre');
    Route::post('/exploitations/{exploitation}/recoltes/{recolte}/annuler', [RecolteController::class, 'annuler'])->name('recoltes.annuler');
    Route::post('/exploitations/{exploitation}/recoltes/{recolte}/corriger', [RecolteController::class, 'corriger'])->name('recoltes.corriger');

    Route::get('/exploitations/{exploitation}/activites', [ActiviteController::class, 'index'])->name('activites.index');
    Route::post('/exploitations/{exploitation}/activites', [ActiviteController::class, 'store'])->name('activites.store');
    Route::post('/exploitations/{exploitation}/activites/{activite}', [ActiviteController::class, 'update'])->name('activites.update');

    Route::get('/exploitations/{exploitation}/observations', [ObservationController::class, 'index'])->name('observations.index');
    Route::post('/exploitations/{exploitation}/observations', [ObservationController::class, 'store'])->name('observations.store');
    Route::post('/exploitations/{exploitation}/observations/{observation}', [ObservationController::class, 'update'])->name('observations.update');

    Route::get('/exploitations/{exploitation}/traitements', [TraitementController::class, 'index'])->name('traitements.index');
    Route::post('/exploitations/{exploitation}/traitements', [TraitementController::class, 'store'])->name('traitements.store');
    Route::post('/exploitations/{exploitation}/traitements/{traitement}', [TraitementController::class, 'update'])->name('traitements.update');

    Route::get('/exploitations/{exploitation}/finances', [FinanceController::class, 'index'])->name('finances.index');
    Route::post('/exploitations/{exploitation}/finances', [FinanceController::class, 'store'])->name('finances.store');
    Route::post('/exploitations/{exploitation}/finances/{operation}', [FinanceController::class, 'update'])->name('finances.update');

    Route::get('/exploitations/{exploitation}/previsions', [PrevisionController::class, 'index'])->name('previsions.index');
    Route::post('/exploitations/{exploitation}/previsions', [PrevisionController::class, 'store'])->name('previsions.store');

    Route::get('/exploitations/{exploitation}/membres', [MembreController::class, 'index'])->name('membres.index');
    Route::post('/exploitations/{exploitation}/membres', [MembreController::class, 'store'])->name('membres.store');
    Route::post('/exploitations/{exploitation}/membres/{user}', [MembreController::class, 'update'])->name('membres.update');
    Route::post('/exploitations/{exploitation}/membres/affecter-campagne', [MembreController::class, 'affecterCampagne'])->name('membres.affecter');
    });
});
