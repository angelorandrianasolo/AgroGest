<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Campagne;
use App\Models\Exploitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditService;
use App\Services\CacheService;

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

        $activite = Activite::create([
            'exploitation_id' => $exploitation->id,
            'campagne_id' => $campagne->id,
            'user_id' => $user->id,
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'date_activite' => $data['date_activite'],
            'cout' => $data['cout'] ?? null,
        ]);
        AuditService::log('activite.creation', $activite, null, $activite->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Activité enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, Activite $activite)
    {
        abort_unless($activite->exploitation_id === $exploitation->id, 404);
        $user = $request->user();
        if (!($user->is_platform_admin || $user->estGestionnaire($exploitation->id))) {
            abort_unless($activite->user_id === $user->id && $user->peutSurCampagne($activite->campagne_id, 'peut_enregistrer_activites'), 403);
        }
        $data = $request->validate([
            'type' => ['required','string','max:50'],
            'description' => ['nullable','string'],
            'date_activite' => ['required','date'],
            'cout' => ['nullable','numeric','min:0'],
        ]);
        if ($request->hasFile('photo')) {
            if ($activite->photo) Storage::disk('public')->delete($activite->photo);
            $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/activites", 'public');
        }
        $before = $activite->toArray();
        $activite->update($data);
        AuditService::log('activite.modification', $activite, $before, $activite->toArray(), $exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success', 'Activité mise à jour.');
    }
}
