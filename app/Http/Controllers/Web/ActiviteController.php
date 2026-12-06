<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Campagne;
use App\Models\Exploitation;
use Illuminate\Http\Request;

class ActiviteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $activites = Activite::where('exploitation_id', $exploitation->id)->with(['campagne', 'user'])->latest('date_activite')->get();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        return view('activites.index', compact('exploitation', 'activites', 'campagnes'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);

        $data = $request->validate([
            'campagne_id' => ['required', 'integer', 'exists:campagnes,id'],
            'type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'date_activite' => ['required', 'date'],
            'cout' => ['nullable', 'numeric', 'min:0'],
        ]);

        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            $affecte = $user->campagnesAffectees()->where('campagnes.id', $campagne->id)->wherePivot('actif', true)->exists();
            abort_unless($affecte, 403);
        }

        Activite::create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'user_id' => $user->id,
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'date_activite' => $data['date_activite'],
            'cout' => $data['cout'] ?? null,
        ]);

        return back()->with('success', 'Activité enregistrée.');
    }
}
