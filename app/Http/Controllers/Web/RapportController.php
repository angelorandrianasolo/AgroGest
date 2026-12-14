<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\MouvementStock;
use App\Models\OperationFinanciere;
use App\Models\Recolte;
use App\Models\Traitement;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Jobs\GenererRapportCampagne;
use App\Services\AuditService;

class RapportController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estGestionnaire($exploitation->id), 403);

        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->with('parcelle','culture')->orderByDesc('id')->get();
        $selected = null;
        $stats = null;
        if ($request->filled('campagne_id')) {
            $selected = Campagne::where('exploitation_id', $exploitation->id)->with('parcelle','culture')->findOrFail($request->integer('campagne_id'));
            $recolteValidee = (float) Recolte::where('campagne_id', $selected->id)->where('statut','validee')->sum('quantite');
            $recolteAttente = (float) Recolte::where('campagne_id', $selected->id)->where('statut','en_attente')->sum('quantite');
            $depenses = (float) OperationFinanciere::where('campagne_id', $selected->id)->where('type','depense')->sum('montant');
            $recettes = (float) OperationFinanciere::where('campagne_id', $selected->id)->where('type','recette')->sum('montant');
            $coutMouvements = (float) 0; // mouvements de stock n'ont pas de prix unitaire dans le modèle actuel
            $stats = [
                'activites' => Activite::where('campagne_id', $selected->id)->count(),
                'traitements' => Traitement::where('campagne_id', $selected->id)->count(),
                'recoltes_validees' => $recolteValidee,
                'recoltes_en_attente' => $recolteAttente,
                'depenses' => $depenses,
                'recettes' => $recettes,
                'marge' => $recettes - $depenses,
                'mouvements_stock' => MouvementStock::where('campagne_id', $selected->id)->count(),
                'cout_mouvements' => $coutMouvements,
            ];
        }

        return view('rapports.index', compact('exploitation','campagnes','selected','stats'));
    }

    public function genererAsync(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estGestionnaire($exploitation->id), 403);
        $campagne = Campagne::where('exploitation_id', $exploitation->id)->findOrFail($request->integer('campagne_id'));
        GenererRapportCampagne::dispatch($campagne->id, $user->id);
        AuditService::log('rapport.async_demande', $campagne, null, ['campagne_id'=>$campagne->id], $exploitation->id);
        return back()->with('success', 'Rapport mis en file d’attente. Vous recevrez une notification quand il sera prêt.');
    }

    public function export(Request $request, Exploitation $exploitation): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estGestionnaire($exploitation->id), 403);
        $campagne = Campagne::where('exploitation_id', $exploitation->id)->findOrFail($request->integer('campagne_id'));

        $filename = 'rapport-campagne-'.$campagne->id.'.csv';
        $headers = ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"$filename\""];

        return response()->streamDownload(function () use ($campagne) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Section','Indicateur','Valeur']);
            $rows = [
                ['Campagne','Nom',$campagne->nom],
                ['Campagne','Statut',$campagne->statut?->value ?? $campagne->statut],
                ['Campagne','Parcelle',$campagne->parcelle?->nom],
                ['Campagne','Culture',$campagne->culture?->nom],
                ['Activités','Nombre',Activite::where('campagne_id',$campagne->id)->count()],
                ['Traitements','Nombre',Traitement::where('campagne_id',$campagne->id)->count()],
                ['Récoltes','Quantité validée',Recolte::where('campagne_id',$campagne->id)->where('statut','validee')->sum('quantite')],
                ['Récoltes','Quantité en attente',Recolte::where('campagne_id',$campagne->id)->where('statut','en_attente')->sum('quantite')],
                ['Finances','Recettes',OperationFinanciere::where('campagne_id',$campagne->id)->where('type','recette')->sum('montant')],
                ['Finances','Dépenses',OperationFinanciere::where('campagne_id',$campagne->id)->where('type','depense')->sum('montant')],
                ['Stocks','Mouvements liés',MouvementStock::where('campagne_id',$campagne->id)->count()],
            ];
            foreach ($rows as $r) fputcsv($out, $r);
            fclose($out);
        }, $filename, $headers);
    }
}
