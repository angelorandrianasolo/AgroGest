<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\User;
use App\Services\ExploitationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\AuditService;

class MembreController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $mq = $exploitation->membres()->withPivot(['role','statut','date_adhesion'])->orderBy('nom');
        if ($request->filled('q')) { $term=$request->string('q'); $mq->where(function($qq) use ($term){ $qq->where('nom','like',"%$term%")->orWhere('email','like',"%$term%"); }); }
        $membres = $mq->paginate(20)->withQueryString();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        return view('membres.index', compact('exploitation','membres','campagnes'));
    }

    public function store(Request $request, Exploitation $exploitation, ExploitationService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'email' => ['required','email','max:255','exists:users,email'],
            'role' => ['required', Rule::in(['gestionnaire','agent'])],
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        if ($user->statut !== 'actif') {
            return back()->withErrors(['email' => "L'utilisateur n'est pas actif."]);
        }

        $exists = ExploitationUser::where('exploitation_id', $exploitation->id)->where('user_id', $user->id)->exists();
        if ($exists) {
            return back()->withErrors(['email' => 'Cet utilisateur est déjà membre de cette exploitation.']);
        }

        $service->ajouterMembre($exploitation, $user, $data['role']);
        AuditService::log('membre.ajout', $user, null, ['user_id'=>$user->id,'role'=>$data['role']], $exploitation->id);

        return back()->with('success', "Membre ajouté à l'exploitation.");
    }

    public function update(Request $request, Exploitation $exploitation, User $user, ExploitationService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'role' => ['required', Rule::in(['gestionnaire','agent'])],
            'statut' => ['required', Rule::in(['actif','inactif'])],
        ]);
        // s'assurer que la cible appartient à l'exploitation
        ExploitationUser::where('exploitation_id', $exploitation->id)->where('user_id', $user->id)->firstOrFail();
        $avant = $exploitation->membres()->where('users.id',$user->id)->first()?->pivot?->toArray();
        $service->changerRole($exploitation, $user, $data['role'], $data['statut']);
        AuditService::log('membre.mise_a_jour', $user, $avant, ['role'=>$data['role'],'statut'=>$data['statut']], $exploitation->id);
        return back()->with('success', 'Membre mis à jour.');
    }

    public function affecterCampagne(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'user_id' => ['required','integer','exists:users,id'],
            'campagne_id' => ['required','integer','exists:campagnes,id'],
            'peut_enregistrer_activites' => ['nullable','boolean'],
            'peut_enregistrer_traitements' => ['nullable','boolean'],
            'peut_declarer_recoltes' => ['nullable','boolean'],
        ]);
        ExploitationUser::where('exploitation_id', $exploitation->id)->where('user_id', $data['user_id'])->firstOrFail();
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $membreUser = User::findOrFail($data['user_id']);
        $pivot = [
                'affecte_par' => $request->user()->id,
                'affecte_le' => now(),
                'actif' => true,
                'peut_enregistrer_activites' => (bool)($data['peut_enregistrer_activites'] ?? false),
                'peut_enregistrer_traitements' => (bool)($data['peut_enregistrer_traitements'] ?? false),
                'peut_declarer_recoltes' => (bool)($data['peut_declarer_recoltes'] ?? false),
            ];
        $membreUser->campagnesAffectees()->syncWithoutDetaching([$campagne->id => $pivot]);
        AuditService::log('membre.affectation_campagne', $membreUser, null, ['campagne_id'=>$campagne->id] + $pivot, $exploitation->id);
        return back()->with('success', 'Agent affecté à la campagne avec ses permissions.');
    }
}
