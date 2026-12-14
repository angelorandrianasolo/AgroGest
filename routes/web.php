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
use App\Http\Controllers\Web\VarieteController;
use App\Http\Controllers\Web\TacheCulturaleController;
use App\Http\Controllers\Web\SurveillanceSanitaireController;
use App\Http\Controllers\Web\IrrigationController;
use App\Http\Controllers\Web\FertilisationController;
use App\Http\Controllers\Web\UsageMaterielController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\FournisseurController;
use App\Http\Controllers\Web\VenteController;
use App\Http\Controllers\Web\LotRecolteController;
use App\Http\Controllers\Web\AssolementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/inscription', [AuthController::class, 'showSignup'])->name('signup');
Route::post('/inscription', [AuthController::class, 'storeSignup'])->name('signup.store');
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
    Route::get('/exploitations/{exploitation}/varietes', [VarieteController::class, 'index'])->name('varietes.index');
    Route::post('/exploitations/{exploitation}/varietes', [VarieteController::class, 'store'])->name('varietes.store');
    Route::post('/exploitations/{exploitation}/varietes/{variete}', [VarieteController::class, 'update'])->name('varietes.update');
    Route::post('/exploitations/{exploitation}/varietes/{variete}/supprimer', [VarieteController::class, 'destroy'])->name('varietes.destroy');

    Route::get('/exploitations/{exploitation}/taches', [TacheCulturaleController::class, 'index'])->name('taches.index');
    Route::get('/exploitations/{exploitation}/taches/calendrier', [TacheCulturaleController::class, 'calendrier'])->name('taches.calendrier');
    Route::post('/exploitations/{exploitation}/taches', [TacheCulturaleController::class, 'store'])->name('taches.store');
    Route::post('/exploitations/{exploitation}/taches/{tache}', [TacheCulturaleController::class, 'update'])->name('taches.update');
    Route::post('/exploitations/{exploitation}/taches/{tache}/supprimer', [TacheCulturaleController::class, 'destroy'])->name('taches.destroy');

    Route::get('/exploitations/{exploitation}/sanitaire', [SurveillanceSanitaireController::class, 'index'])->name('sanitaire.index');
    Route::post('/exploitations/{exploitation}/sanitaire', [SurveillanceSanitaireController::class, 'store'])->name('sanitaire.store');
    Route::post('/exploitations/{exploitation}/sanitaire/{sanitaire}', [SurveillanceSanitaireController::class, 'update'])->name('sanitaire.update');
    Route::post('/exploitations/{exploitation}/sanitaire/{sanitaire}/supprimer', [SurveillanceSanitaireController::class, 'destroy'])->name('sanitaire.destroy');

    Route::get('/exploitations/{exploitation}/irrigations', [IrrigationController::class, 'index'])->name('irrigations.index');
    Route::post('/exploitations/{exploitation}/irrigations', [IrrigationController::class, 'store'])->name('irrigations.store');
    Route::post('/exploitations/{exploitation}/irrigations/{irrigation}', [IrrigationController::class, 'update'])->name('irrigations.update');
    Route::post('/exploitations/{exploitation}/irrigations/{irrigation}/supprimer', [IrrigationController::class, 'destroy'])->name('irrigations.destroy');

    Route::get('/exploitations/{exploitation}/fertilisations', [FertilisationController::class, 'index'])->name('fertilisations.index');
    Route::post('/exploitations/{exploitation}/fertilisations', [FertilisationController::class, 'store'])->name('fertilisations.store');
    Route::post('/exploitations/{exploitation}/fertilisations/{fertilisation}', [FertilisationController::class, 'update'])->name('fertilisations.update');
    Route::post('/exploitations/{exploitation}/fertilisations/{fertilisation}/supprimer', [FertilisationController::class, 'destroy'])->name('fertilisations.destroy');

    Route::get('/exploitations/{exploitation}/materiel', [UsageMaterielController::class, 'index'])->name('materiel.index');
    Route::post('/exploitations/{exploitation}/materiel', [UsageMaterielController::class, 'store'])->name('materiel.store');
    Route::post('/exploitations/{exploitation}/materiel/{materiel}', [UsageMaterielController::class, 'update'])->name('materiel.update');
    Route::post('/exploitations/{exploitation}/materiel/{materiel}/supprimer', [UsageMaterielController::class, 'destroy'])->name('materiel.destroy');

    Route::get('/exploitations/{exploitation}/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('/exploitations/{exploitation}/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::post('/exploitations/{exploitation}/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::post('/exploitations/{exploitation}/clients/{client}/supprimer', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('/exploitations/{exploitation}/fournisseurs', [FournisseurController::class, 'index'])->name('fournisseurs.index');
    Route::post('/exploitations/{exploitation}/fournisseurs', [FournisseurController::class, 'store'])->name('fournisseurs.store');
    Route::post('/exploitations/{exploitation}/fournisseurs/{fournisseur}', [FournisseurController::class, 'update'])->name('fournisseurs.update');
    Route::post('/exploitations/{exploitation}/fournisseurs/{fournisseur}/supprimer', [FournisseurController::class, 'destroy'])->name('fournisseurs.destroy');

    Route::get('/exploitations/{exploitation}/ventes', [VenteController::class, 'index'])->name('ventes.index');
    Route::get('/exploitations/{exploitation}/ventes/export-csv', [VenteController::class, 'exportCsv'])->name('ventes.export');
    Route::get('/exploitations/{exploitation}/ventes/{vente}/print', [VenteController::class, 'print'])->name('ventes.print');
    Route::post('/exploitations/{exploitation}/ventes', [VenteController::class, 'store'])->name('ventes.store');
    Route::post('/exploitations/{exploitation}/ventes/{vente}', [VenteController::class, 'update'])->name('ventes.update');
    Route::post('/exploitations/{exploitation}/ventes/{vente}/supprimer', [VenteController::class, 'destroy'])->name('ventes.destroy');

    Route::get('/exploitations/{exploitation}/lots-recoltes', [LotRecolteController::class, 'index'])->name('lots.index');
    Route::get('/exploitations/{exploitation}/lots-recoltes/{lot}/print', [LotRecolteController::class, 'print'])->name('lots.print');
    Route::post('/exploitations/{exploitation}/lots-recoltes', [LotRecolteController::class, 'store'])->name('lots.store');
    Route::post('/exploitations/{exploitation}/lots-recoltes/{lot}', [LotRecolteController::class, 'update'])->name('lots.update');
    Route::post('/exploitations/{exploitation}/lots-recoltes/{lot}/supprimer', [LotRecolteController::class, 'destroy'])->name('lots.destroy');

    Route::get('/exploitations/{exploitation}/assolements', [AssolementController::class, 'index'])->name('assolements.index');
    Route::post('/exploitations/{exploitation}/assolements', [AssolementController::class, 'store'])->name('assolements.store');
    Route::post('/exploitations/{exploitation}/assolements/{assolement}', [AssolementController::class, 'update'])->name('assolements.update');
    Route::post('/exploitations/{exploitation}/assolements/{assolement}/supprimer', [AssolementController::class, 'destroy'])->name('assolements.destroy');

    // Élevage (thème complémentaire : gestion animale)
    Route::get('/exploitations/{exploitation}/elevage', [\App\Http\Controllers\Web\ElevageController::class, 'index'])->name('elevage.index');
    Route::post('/exploitations/{exploitation}/elevage/troupeaux', [\App\Http\Controllers\Web\ElevageController::class, 'storeTroupeau'])->name('elevage.troupeaux.store');
    Route::post('/exploitations/{exploitation}/elevage/troupeaux/{troupeau}', [\App\Http\Controllers\Web\ElevageController::class, 'updateTroupeau'])->name('elevage.troupeaux.update');
    Route::post('/exploitations/{exploitation}/elevage/troupeaux/{troupeau}/supprimer', [\App\Http\Controllers\Web\ElevageController::class, 'destroyTroupeau'])->name('elevage.troupeaux.destroy');
    Route::post('/exploitations/{exploitation}/elevage/soins', [\App\Http\Controllers\Web\ElevageController::class, 'storeSoin'])->name('elevage.soins.store');
    Route::post('/exploitations/{exploitation}/elevage/alimentations', [\App\Http\Controllers\Web\ElevageController::class, 'storeAlimentation'])->name('elevage.alimentations.store');
    Route::post('/exploitations/{exploitation}/elevage/productions', [\App\Http\Controllers\Web\ElevageController::class, 'storeProduction'])->name('elevage.productions.store');

    // Compostage / recyclage (thème complémentaire)
    Route::get('/exploitations/{exploitation}/composts', [\App\Http\Controllers\Web\CompostController::class, 'index'])->name('composts.index');
    Route::post('/exploitations/{exploitation}/composts', [\App\Http\Controllers\Web\CompostController::class, 'store'])->name('composts.store');
    Route::post('/exploitations/{exploitation}/composts/{compost}', [\App\Http\Controllers\Web\CompostController::class, 'update'])->name('composts.update');
    Route::post('/exploitations/{exploitation}/composts/{compost}/supprimer', [\App\Http\Controllers\Web\CompostController::class, 'destroy'])->name('composts.destroy');
    Route::post('/exploitations/{exploitation}/composts-suivis', [\App\Http\Controllers\Web\CompostController::class, 'storeSuivi'])->name('composts.suivis.store');

    Route::post('/exploitations/{exploitation}/previsions', [PrevisionController::class, 'store'])->name('previsions.store');

    Route::get('/exploitations/{exploitation}/membres', [MembreController::class, 'index'])->name('membres.index');
    Route::post('/exploitations/{exploitation}/membres', [MembreController::class, 'store'])->name('membres.store');
    Route::post('/exploitations/{exploitation}/membres/{user}', [MembreController::class, 'update'])->name('membres.update');
    Route::post('/exploitations/{exploitation}/membres/affecter-campagne', [MembreController::class, 'affecterCampagne'])->name('membres.affecter');
    });
});
