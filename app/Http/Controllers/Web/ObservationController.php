<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\ObservationCampagne;
use Illuminate\Http\Request;

class ObservationController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $observations = ObservationCampagne::where('exploitation_id', $exploitation->id)->with(['campagne', 'user'])->latest('date_observation')->get();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        return view('observations.index', compact('exploitation', 'observations', 'campagnes'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required', 'integer', 'exists:campagnes,id'],
            'date_observation' => ['required', 'date'],
            'gravite' => ['nullable', 'string', 'max:20'],
            'description' => ['required', 'string'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            $affecte = $user->campagnesAffectees()->where('campagnes.id', $campagne->id)->wherePivot('actif', true)->exists();
            abort_unless($affecte, 403);
        }
        ObservationCampagne::create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'user_id' => $user->id,
            'date_observation' => $data['date_observation'],
            'gravite' => $data['gravite'] ?? null,
            'description' => $data['description'],
        ]);
        return back()->with('success', 'Observation enregistrée.');
    }
}
