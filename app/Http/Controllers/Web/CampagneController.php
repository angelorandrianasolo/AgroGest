<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Models\Parcelle;
use App\Services\CampagneService;
use Illuminate\Http\Request;

class CampagneController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->with(['parcelle','culture'])->latest()->get();
        $parcelles = Parcelle::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $cultures = Culture::where('actif', true)->orderBy('nom')->get();
        return view('campagnes.index', compact('exploitation', 'campagnes', 'parcelles', 'cultures'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'parcelle_id' => ['required', 'integer', 'exists:parcelles,id'],
            'culture_id' => ['required', 'integer', 'exists:cultures,id'],
            'nom' => ['required', 'string', 'max:150'],
            'variete' => ['nullable', 'string', 'max:120'],
            'date_debut_prevue' => ['required', 'date'],
            'date_fin_prevue' => ['nullable', 'date', 'after_or_equal:date_debut_prevue'],
            'superficie_cultivee' => ['nullable', 'numeric', 'min:0'],
        ]);

        $parcelle = Parcelle::where('id', $data['parcelle_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = 'planifiee';
        Campagne::create($data);

        return back()->with('success', 'Campagne créée.');
    }

    public function demarrer(Request $request, Exploitation $exploitation, Campagne $campagne, CampagneService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($campagne->exploitation_id === $exploitation->id, 403);
        $service->demarrer($campagne);
        return back()->with('success', 'Campagne démarrée.');
    }
}
