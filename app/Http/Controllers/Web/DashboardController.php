<?php

namespace App\Http\Controllers\Web;

use App\Enums\StatutCampagne;
use App\Enums\StatutRecolte;
use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\OperationFinanciere;
use App\Models\Parcelle;
use App\Models\Recolte;
use App\Models\Stock;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $exploitationIds = $user->is_platform_admin
            ? Exploitation::query()->pluck('id')
            : $user->exploitations()->pluck('exploitations.id');

        $peutVoirFinances = $user->is_platform_admin;
        if (! $peutVoirFinances) {
            $peutVoirFinances = \App\Models\ExploitationUser::whereIn('exploitation_id', $exploitationIds)
                ->where('user_id', $user->id)
                ->where('role', 'gestionnaire')
                ->where('statut', 'actif')
                ->exists();
        }

        $recettes = $peutVoirFinances ? (float) OperationFinanciere::whereIn('exploitation_id', $exploitationIds)->where('type', 'recette')->sum('montant') : null;
        $depenses = $peutVoirFinances ? (float) OperationFinanciere::whereIn('exploitation_id', $exploitationIds)->where('type', 'depense')->sum('montant') : null;

        $stocks = Stock::whereIn('exploitation_id', $exploitationIds);
        $stocksTotal = (clone $stocks)->count();
        $stocksCritiques = (clone $stocks)->whereNotNull('seuil_alerte')->whereColumn('quantite_disponible', '<=', 'seuil_alerte')->count();
        $recoltesValidees = Recolte::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutRecolte::Validee->value);
        $quantiteValidee = (float) (clone $recoltesValidees)->sum('quantite');
        $recoltesTotal = Recolte::whereIn('exploitation_id', $exploitationIds)->count();
        $tauxValidation = $recoltesTotal > 0 ? round(((clone $recoltesValidees)->count() / $recoltesTotal) * 100, 1) : 0.0;

        // Calcul du taux de conformité des rotations (basé sur la règle d'assolement vérifiée dans AssolementController)
$nbExploitationIds = $exploitationIds->count();
$totalRotationsVerifiees = 0;
$rotationsConformes = 0;
$tauxConformiteRotation = null;

// Tous les utilisateurs peuvent voir le taux de conformité des cultures
$exploitations = $user->is_platform_admin
    ? Exploitation::all()
    : $user->exploitations()->get();

foreach ($exploitations as $exploitation) {
    $assolements = $exploitation->assolements()
        ->whereNotNull('culture_precedente_id')
        ->whereNotNull('culture_suivante_id')
        ->get();

    foreach ($assolements as $assolement) {
        $totalRotationsVerifiees++;
        // Vérification simple: culture suivante ≠ culture précédente
        if ((int)$assolement->culture_suivante_id !== (int)$assolement->culture_precedente_id) {
            $rotationsConformes++;
        }
    }
}

$tauxConformiteRotation = $totalRotationsVerifiees > 0
    ? round(($rotationsConformes / $totalRotationsVerifiees) * 100, 1)
    : null;

// Nombre de cultures uniques en production (campagnes en cours sur les parcelles)
$culturesUniquesEnCours = Campagne::whereIn('exploitation_id', $exploitationIds)
    ->where('statut', StatutCampagne::EnCours->value)
    ->pluck('culture_id')
    ->filter()
    ->unique()
    ->count();

$stats = [
            'exploitations' => $exploitationIds->count(),
            'unites_production' => Parcelle::whereIn('exploitation_id', $exploitationIds)->count(),
            'parcelles' => Parcelle::whereIn('exploitation_id', $exploitationIds)->count(),
            'campagnes_actives' => Campagne::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutCampagne::EnCours->value)->count(),
            'recoltes_en_attente' => Recolte::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutRecolte::EnAttente->value)->count(),
            'recettes' => $recettes,
            'depenses' => $depenses,
            'marge' => $peutVoirFinances ? ($recettes - $depenses) : null,
            'stocks_total' => $stocksTotal,
            'stocks_critiques' => $stocksCritiques,
            'alertes_stock' => $stocksCritiques,
            'quantite_recoltee_validee' => $quantiteValidee,
            'taux_validation_recoltes' => $tauxValidation,
            'taux_conformite_rotation' => $tauxConformiteRotation,
            'cultures_uniques_en_cours' => $culturesUniquesEnCours,
        ];

        $version = \App\Services\CacheService::dashboardVersion();
        $cacheKey = 'dashboard:recent:v'.$version.':'.($user->is_platform_admin ? 'admin' : $user->id).':'.($exploitationIds->implode('-') ?: 'none');
        $buildRecent = function () use ($exploitationIds) {
            $activitesRecentes = Activite::whereIn('exploitation_id', $exploitationIds)->with(['campagne', 'user'])->latest('date_activite')->limit(8)->get()
                ->map(fn ($a) => [
                    'date' => $a->date_activite?->format('d/m/Y'),
                    'type' => $a->type,
                    'campagne' => $a->campagne?->nom,
                    'user' => $a->user?->name ?? $a->user?->nom,
                ])->values()->all();
            $recoltesRecentes = Recolte::whereIn('exploitation_id', $exploitationIds)->with(['campagne.culture', 'campagne.parcelle'])->latest('date_recolte')->limit(8)->get()
                ->map(fn ($r) => [
                    'date' => $r->date_recolte?->format('d/m/Y'),
                    'culture' => $r->campagne?->culture?->nom ?? '—',
                    'parcelle' => $r->campagne?->parcelle?->nom,
                    'statut' => $r->statut?->value ?? (string) $r->statut,
                    'quantite' => $r->quantite,
                ])->values()->all();
            return compact('activitesRecentes', 'recoltesRecentes');
        };

        $recent = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, $buildRecent);

        // Garde-fou: invalide un ancien cache incompatible (modèles sérialisés) puis reconstruit.
        $isLegacy = !is_array($recent)
            || !array_key_exists('activitesRecentes', $recent)
            || !array_key_exists('recoltesRecentes', $recent)
            || (!empty($recent['activitesRecentes']) && !is_array($recent['activitesRecentes'][0] ?? null));
        if ($isLegacy) {
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            $recent = $buildRecent();
            \Illuminate\Support\Facades\Cache::put($cacheKey, $recent, 60);
        }

        // --- Analytics légers, compatibles SQLite/MySQL (agrégation PHP) ---
        $debutFenetre = now()->subMonths(5)->startOfMonth();
        $recoltesFenetre = Recolte::whereIn('exploitation_id', $exploitationIds)
            ->where('statut', StatutRecolte::Validee->value)
            ->whereDate('date_recolte', '>=', $debutFenetre->toDateString())
            ->get(['date_recolte', 'quantite']);

        $parMois = $recoltesFenetre->groupBy(fn ($r) => $r->date_recolte?->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('quantite'));

        $recoltesParMois = collect(range(5, 0))->map(function ($offset) use ($parMois) {
            $mois = now()->subMonths($offset)->startOfMonth();

            return [
                'label' => mb_convert_case($mois->translatedFormat('M'), MB_CASE_TITLE, 'UTF-8'),
                'valeur' => (float) ($parMois[$mois->format('Y-m')] ?? 0),
            ];
        })->values();

        $topCultures = Campagne::whereIn('exploitation_id', $exploitationIds)
            ->where('statut', StatutCampagne::EnCours->value)
            ->with('culture')
            ->get()
            ->groupBy(fn ($c) => $c->culture?->nom ?? 'Non renseignée')
            ->map(fn ($g, $nom) => ['nom' => $nom, 'total' => $g->count()])
            ->sortByDesc('total')
            ->take(5)
            ->values();

        $tachesUrgentes = \App\Models\TacheCulturale::whereIn('exploitation_id', $exploitationIds)
            ->whereIn('statut', ['planifiee', 'en_cours'])
            ->whereDate('date_prevue', '>=', now()->toDateString())
            ->whereDate('date_prevue', '<=', now()->addDays(7)->toDateString())
            ->with(['campagne', 'parcelle', 'responsable'])
            ->orderBy('date_prevue')
            ->limit(5)
            ->get();

        $stocksCritiquesListe = Stock::whereIn('exploitation_id', $exploitationIds)
            ->whereNotNull('seuil_alerte')
            ->whereColumn('quantite_disponible', '<=', 'seuil_alerte')
            ->with(['intrant', 'exploitation'])
            ->orderBy('quantite_disponible')
            ->limit(5)
            ->get();

        $exploitationsResume = $exploitations->map(function ($exploitation) {
            return [
                'modele' => $exploitation,
                'parcelles' => $exploitation->parcelles()->count(),
                'campagnes' => $exploitation->campagnes()->where('statut', StatutCampagne::EnCours->value)->count(),
                'recoltes' => $exploitation->recoltes()->count(),
                'alertes' => $exploitation->stocks()->whereNotNull('seuil_alerte')->whereColumn('quantite_disponible', '<=', 'seuil_alerte')->count(),
            ];
        })->sortByDesc('campagnes')->values();

        return view('dashboard.index', array_merge(
            compact('stats', 'peutVoirFinances', 'recent', 'recoltesParMois', 'topCultures', 'tachesUrgentes', 'stocksCritiquesListe', 'exploitationsResume'),
            $recent
        ));
    }
}
