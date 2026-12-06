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

        $stats = [
            'exploitations' => $exploitationIds->count(),
            'parcelles' => Parcelle::whereIn('exploitation_id', $exploitationIds)->count(),
            'campagnes_actives' => Campagne::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutCampagne::EnCours->value)->count(),
            'recoltes_en_attente' => Recolte::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutRecolte::EnAttente->value)->count(),
            'recettes' => $recettes,
            'depenses' => $depenses,
            'marge' => $peutVoirFinances ? ($recettes - $depenses) : null,
            'alertes_stock' => Stock::whereIn('exploitation_id', $exploitationIds)
                ->whereNotNull('seuil_alerte')
                ->whereColumn('quantite_disponible', '<=', 'seuil_alerte')
                ->count(),
        ];

        $activitesRecentes = Activite::whereIn('exploitation_id', $exploitationIds)->with(['campagne','user'])->latest('date_activite')->limit(8)->get();
        $recoltesRecentes = Recolte::whereIn('exploitation_id', $exploitationIds)->with('campagne')->latest('date_recolte')->limit(8)->get();

        return view('dashboard.index', compact('stats', 'activitesRecentes', 'recoltesRecentes', 'peutVoirFinances'));
    }
}
