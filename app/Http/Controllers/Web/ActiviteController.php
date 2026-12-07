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
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $q = Activite::where('exploitation_id', $exploitation->id)->with(['campagne', 'user']);
        $campagnesQ = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom');
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            $ids = $user->campagnesAffectees()->wherePivot('actif', true)->pluck('campagnes.id');
            $q->whereIn('campagne_id', $ids);
            $campagnesQ->whereIn('id', $ids);
        }
        if ($request->filled('q')) { $term=$request->string('q'); $q->where(function($qq) use ($term){ $qq->where('type','like',"%$term%")->orWhere('description','like',"%$term%"); }); }
        $sort = in_array($request->string('sort')->toString(), ['date_activite','type','created_at']) ? $request->string('sort')->toString() : 'date_activite';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $activites = $q->orderBy($sort,$dir)->paginate(15)->withQueryString();
        $campagnes = $campagnesQ->get();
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
            abort_unless($user->peutSurCampagne($campagne->id, 'peut_enregistrer_activites'), 403, 'Affectation ou permission manquante sur cette campagne.');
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
