<?php

namespace App\Http\Controllers\Web;

use App\Enums\StatutRecolte;
use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\UniteMesure;
use App\Services\RecolteService;
use Illuminate\Http\Request;

class RecolteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $recoltes = Recolte::where('exploitation_id', $exploitation->id)->with(['campagne','auteur','validateur','unite'])->latest('date_recolte')->get();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('recoltes.index', compact('exploitation','recoltes','campagnes','unites'));
    }

    public function store(Request $request, Exploitation $exploitation, RecolteService $service)
    {
        abort_unless($request->user()->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required','integer','exists:campagnes,id'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'quantite' => ['required','numeric','gt:0'],
            'date_recolte' => ['required','date'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $data['exploitation_id'] = $exploitation->id;
        $service->declarer($data, $request->user());
        return back()->with('success', 'Récolte déclarée (en attente de validation).');
    }

    public function valider(Request $request, Exploitation $exploitation, Recolte $recolte, RecolteService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($recolte->exploitation_id === $exploitation->id, 403);
        $service->valider($recolte, $request->user());
        return back()->with('success', 'Récolte validée.');
    }

    public function rejeter(Request $request, Exploitation $exploitation, Recolte $recolte, RecolteService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($recolte->exploitation_id === $exploitation->id, 403);
        $data = $request->validate(['motif_rejet' => ['required','string','max:255']]);
        $service->rejeter($recolte, $request->user(), $data['motif_rejet']);
        return back()->with('success', 'Récolte rejetée.');
    }
}
