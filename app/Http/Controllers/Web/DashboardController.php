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
        ];

        $version = \App\Services\CacheService::dashboardVersion();
        $cacheKey = 'dashboard:recent:v'.$version.':'.($user->is_platform_admin ? 'admin' : $user->id).':'.($exploitationIds->implode('-') ?: 'none');
        $recent = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60, function () use ($exploitationIds) {
            $activitesRecentes = Activite::whereIn('exploitation_id', $exploitationIds)->with(['campagne','user'])->latest('date_activite')->limit(8)->get();
            $recoltesRecentes = Recolte::whereIn('exploitation_id', $exploitationIds)->with('campagne')->latest('date_recolte')->limit(8)->get();
            return compact('activitesRecentes', 'recoltesRecentes');
        });

        return view('dashboard.index', array_merge(compact('stats', 'peutVoirFinances'), $recent));
    }
}
