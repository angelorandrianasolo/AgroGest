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

        $recettes = (float) OperationFinanciere::whereIn('exploitation_id', $exploitationIds)->where('type', 'recette')->sum('montant');
        $depenses = (float) OperationFinanciere::whereIn('exploitation_id', $exploitationIds)->where('type', 'depense')->sum('montant');

        $stats = [
            'exploitations' => $exploitationIds->count(),
            'parcelles' => Parcelle::whereIn('exploitation_id', $exploitationIds)->count(),
            'campagnes_actives' => Campagne::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutCampagne::EnCours->value)->count(),
            'recoltes_en_attente' => Recolte::whereIn('exploitation_id', $exploitationIds)->where('statut', StatutRecolte::EnAttente->value)->count(),
            'recettes' => $recettes,
            'depenses' => $depenses,
            'marge' => $recettes - $depenses,
            'alertes_stock' => Stock::whereIn('exploitation_id', $exploitationIds)
                ->whereNotNull('seuil_alerte')
                ->whereColumn('quantite_disponible', '<=', 'seuil_alerte')
                ->count(),
        ];

        $activitesRecentes = Activite::whereIn('exploitation_id', $exploitationIds)->with(['campagne','user'])->latest('date_activite')->limit(8)->get();
        $recoltesRecentes = Recolte::whereIn('exploitation_id', $exploitationIds)->with('campagne')->latest('date_recolte')->limit(8)->get();

        return view('dashboard.index', compact('stats', 'activitesRecentes', 'recoltesRecentes'));
    }
}
