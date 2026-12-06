<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\ExploitationUser;
use App\Models\User;
use App\Services\ExploitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MembreController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $membres = $exploitation->membres()->withPivot(['role','statut','date_adhesion'])->orderBy('name')->get();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        return view('membres.index', compact('exploitation','membres','campagnes'));
    }

    public function store(Request $request, Exploitation $exploitation, ExploitationService $service)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'name' => ['required','string','max:255'],
            'email' => ['required','email','max:255'],
            'password' => ['nullable','string','min:6'],
            'role' => ['required', Rule::in(['gestionnaire','agent'])],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password'] ?: 'password'),
                'is_platform_admin' => false,
                'statut' => 'actif',
            ]);
        }

        $exists = ExploitationUser::where('exploitation_id', $exploitation->id)->where('user_id', $user->id)->exists();
        if (!$exists) {
            $service->ajouterMembre($exploitation, $user, $data['role']);
        }

        return back()->with('success', 'Membre ajouté à l\'exploitation.');
    }

    public function affecterCampagne(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'user_id' => ['required','integer','exists:users,id'],
            'campagne_id' => ['required','integer','exists:campagnes,id'],
        ]);
        $membre = ExploitationUser::where('exploitation_id', $exploitation->id)->where('user_id', $data['user_id'])->firstOrFail();
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        $membreUser = User::findOrFail($data['user_id']);
        $membreUser->campagnesAffectees()->syncWithoutDetaching([
            $campagne->id => [
                'affecte_par' => $request->user()->id,
                'affecte_le' => now()->toDateString(),
                'actif' => true,
                'peut_enregistrer_activites' => true,
                'peut_enregistrer_traitements' => true,
                'peut_declarer_recoltes' => true,
            ]
        ]);
        return back()->with('success', 'Agent affecté à la campagne.');
    }
}
