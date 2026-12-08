<?php

namespace App\Http\Controllers\Web;

use App\Enums\TypeMouvementStock;
use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\MouvementStock;
use App\Models\Stock;
use App\Models\UniteMesure;
use App\Services\StockService;
use Illuminate\Http\Request;
use App\Services\AuditService;
use App\Services\CacheService;

class StockController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $stocks = Stock::where('exploitation_id', $exploitation->id)->with('intrant.unite')->get();
        $intrants = Intrant::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        $campagnes = \App\Models\Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $mq = MouvementStock::where('exploitation_id', $exploitation->id)->with(['stock.intrant','user']);
        if ($request->filled('type_mouvement')) $mq->where('type_mouvement', $request->string('type_mouvement'));
        if ($request->filled('stock_id')) $mq->where('stock_id', $request->integer('stock_id'));
        $sort = in_array($request->string('sort')->toString(), ['date_mouvement','type_mouvement','quantite','created_at']) ? $request->string('sort')->toString() : 'date_mouvement';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $mouvements = $mq->orderBy($sort,$dir)->paginate(20)->withQueryString();
        $types = array_column(TypeMouvementStock::cases(), 'value');
        return view('stocks.index', compact('exploitation','stocks','intrants','unites','campagnes','mouvements','types'));
    }

    public function storeIntrant(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'nom' => ['required','string','max:150'],
            'categorie' => ['nullable','string','max:50'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'is_phytosanitaire' => ['nullable','boolean'],
            'substance_active' => ['nullable','string','max:150'],
            'delai_avant_recolte_jours' => ['nullable','integer','min:0'],
            'seuil_alerte' => ['nullable','numeric','min:0'],
            'photo_etiquette' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
        ]);
        $data['exploitation_id'] = $exploitation->id;
        $data['is_phytosanitaire'] = (bool)($data['is_phytosanitaire'] ?? false);
        if ($data['is_phytosanitaire']) {
            if (!isset($data['delai_avant_recolte_jours']) || $data['delai_avant_recolte_jours'] === '' || $data['delai_avant_recolte_jours'] === null) {
                return back()->withErrors(['delai_avant_recolte_jours' => 'Le DAR (jours) est obligatoire pour un intrant phytosanitaire.'])->withInput();
            }
        } else {
            $data['delai_avant_recolte_jours'] = null;
            $data['substance_active'] = $data['substance_active'] ?? null;
        }
        if ($request->hasFile('photo_etiquette')) {
            $data['photo_etiquette_path'] = $request->file('photo_etiquette')->store('etiquettes', 'public');
        }
        unset($data['photo_etiquette']);
        $intrant = Intrant::create($data);
        Stock::create([
            'exploitation_id' => $exploitation->id,
            'intrant_id' => $intrant->id,
            'quantite_disponible' => 0,
            'seuil_alerte' => $data['seuil_alerte'] ?? null,
        ]);
        AuditService::log('intrant.creation', $intrant, null, ['nom'=>$intrant->nom,'is_phytosanitaire'=>$intrant->is_phytosanitaire], $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Intrant et stock créés.');
    }

    public function storeMouvement(Request $request, Exploitation $exploitation, StockService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'stock_id' => ['required','integer','exists:stocks,id'],
            'campagne_id' => ['nullable','integer','exists:campagnes,id'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'type_mouvement' => ['required','string'],
            'quantite' => ['required','numeric','gt:0'],
            'motif' => ['nullable','string','max:255'],
        ]);

        $type = $data['type_mouvement'];
        $gestionnaireSeulement = in_array($type, ['stock_initial','entree','ajustement_positif','ajustement_negatif','sortie'], true);
        if ($gestionnaireSeulement) {
            abort_unless($user->estGestionnaire($exploitation->id), 403);
        }
        if ($type === 'consommation' && $user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            abort_unless(!empty($data['campagne_id']) && $user->peutSurCampagne((int)$data['campagne_id'], 'peut_enregistrer_traitements'), 403, 'Affectation ou permission manquante sur cette campagne.');
        }
        $service->enregistrerMouvement($data, $user, $exploitation);
        return back()->with('success', 'Mouvement enregistré.');
    }

    public function annulerMouvement(Request $request, Exploitation $exploitation, MouvementStock $mouvement, StockService $service)
    {
        $user = $request->user();
        abort_unless($user->estGestionnaire($exploitation->id), 403);
        abort_unless($mouvement->exploitation_id === $exploitation->id, 403);
        $data = $request->validate(['motif' => ['nullable','string','max:255']]);
        $service->annulerMouvement($mouvement, $user, $exploitation, $data['motif'] ?? null);
        return back()->with('success', 'Contre-mouvement créé (annulation).');
    }

    public function updateIntrant(Request $request, Exploitation $exploitation, Intrant $intrant)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($intrant->exploitation_id === $exploitation->id, 404);
        $data = $request->validate([
            'nom' => ['required','string','max:150'],
            'categorie' => ['nullable','string','max:50'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'is_phytosanitaire' => ['nullable','boolean'],
            'actif' => ['nullable','boolean'],
            'substance_active' => ['nullable','string','max:150'],
            'delai_avant_recolte_jours' => ['nullable','integer','min:0'],
            'seuil_alerte' => ['nullable','numeric','min:0'],
        ]);
        $data['is_phytosanitaire'] = (bool)($data['is_phytosanitaire'] ?? false);
        $data['actif'] = (bool)($data['actif'] ?? false);
        if ($data['is_phytosanitaire']) {
            if ($data['delai_avant_recolte_jours'] === null || $data['delai_avant_recolte_jours'] === '') {
                return back()->withErrors(['delai_avant_recolte_jours' => 'Le DAR (jours) est obligatoire pour un intrant phytosanitaire.']);
            }
        } else {
            $data['delai_avant_recolte_jours'] = null;
        }
        $before = $intrant->toArray();
        $intrant->update($data);
        if (array_key_exists('seuil_alerte', $data)) {
            \App\Models\Stock::where('intrant_id',$intrant->id)->where('exploitation_id',$exploitation->id)->update(['seuil_alerte'=>$data['seuil_alerte']]);
        }
        AuditService::log('intrant.modification', $intrant, $before, $intrant->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Intrant mis à jour.');
    }
}
