<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Models\UniteMesure;
use App\Services\RecolteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RecolteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $q = Recolte::where('exploitation_id', $exploitation->id)->with(['campagne','auteur','validateur','unite'])->latest('date_recolte');
        $campagnesQ = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom');
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            $ids = $user->campagnesAffectees()->wherePivot('actif', true)->pluck('campagnes.id');
            $q->whereIn('campagne_id', $ids);
            $campagnesQ->whereIn('id', $ids);
        }
        if ($request->filled('statut')) $q->where('statut', $request->string('statut'));
        if ($request->filled('campagne_id')) $q->where('campagne_id', $request->integer('campagne_id'));
        if ($request->filled('du')) $q->whereDate('date_recolte', '>=', $request->date('du'));
        if ($request->filled('au')) $q->whereDate('date_recolte', '<=', $request->date('au'));
        $recoltes = $q->paginate(15)->withQueryString();
        $campagnes = $campagnesQ->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('recoltes.index', compact('exploitation','recoltes','campagnes','unites'));
    }

    public function store(Request $request, Exploitation $exploitation, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required','integer','exists:campagnes,id'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'quantite' => ['required','numeric','gt:0'],
            'date_recolte' => ['required','date'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            abort_unless($user->peutSurCampagne($campagne->id, 'peut_declarer_recoltes'), 403, 'Affectation ou permission manquante sur cette campagne.');
        }
        $data['exploitation_id'] = $exploitation->id;
        $service->declarer($data, $user);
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

    public function resoumettre(Request $request, Exploitation $exploitation, Recolte $recolte, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        abort_unless($recolte->exploitation_id === $exploitation->id, 403);
        $data = $request->validate([
            'quantite' => ['required','numeric','gt:0'],
            'date_recolte' => ['required','date'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'motif' => ['nullable','string','max:255'],
        ]);
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            abort_unless($user->peutSurCampagne($recolte->campagne_id, 'peut_declarer_recoltes'), 403);
        }
        $service->resoumettre($recolte, $user, $data);
        return back()->with('success', 'Récolte corrigée et resoumise.');
    }

    public function update(Request $request, Exploitation $exploitation, Recolte $recolte, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        abort_unless($recolte->exploitation_id === $exploitation->id, 403);
        $data = $request->validate([
            'quantite' => ['required','numeric','gt:0'],
            'date_recolte' => ['required','date'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'motif' => ['nullable','string','max:255'],
        ]);
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && !$user->is_platform_admin) {
            abort_unless($user->peutSurCampagne($recolte->campagne_id, 'peut_declarer_recoltes'), 403);
        }
        $service->modifierEnAttente($recolte, $user, $data);
        return back()->with('success', 'Récolte en attente modifiée.');
    }

    public function annuler(Request $request, Exploitation $exploitation, Recolte $recolte, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);
        abort_unless($recolte->exploitation_id === $exploitation->id, 403);
        $data = $request->validate(['motif' => ['nullable','string','max:255']]);
        $service->annuler($recolte, $user, $data['motif'] ?? null);
        return back()->with('success', 'Récolte annulée.');
    }

    public function corriger(Request $request, Exploitation $exploitation, Recolte $recolte, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estGestionnaire($exploitation->id), 403);
        abort_unless($recolte->exploitation_id === $exploitation->id, 403);
        $data = $request->validate([
            'quantite' => ['required','numeric','gt:0'],
            'date_recolte' => ['required','date'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'motif' => ['required','string','max:255'],
        ]);
        $service->corrigerValidee($recolte, $user, $data, $data['motif']);
        return back()->with('success', 'Récolte validée corrigée (historisée).');
    }
}
