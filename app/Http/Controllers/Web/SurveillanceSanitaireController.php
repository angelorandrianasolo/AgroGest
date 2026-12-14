<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\SurveillanceSanitaire;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SurveillanceSanitaireController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $q = SurveillanceSanitaire::where('exploitation_id',$exploitation->id)->with(['campagne','parcelle','auteur']);
        if ($request->filled('statut')) $q->where('statut',$request->string('statut'));
        if ($request->filled('type_probleme')) $q->where('type_probleme',$request->string('type_probleme'));
        if ($request->filled('niveau_gravite')) $q->where('niveau_gravite',$request->string('niveau_gravite'));
        $surveillances = $q->latest('date_observation')->paginate(20)->withQueryString();
        $campagnes = $exploitation->campagnes()->orderBy('nom')->get();
        $parcelles = $exploitation->parcelles()->orderBy('nom')->get();
        return view('sanitaire.index', compact('exploitation','surveillances','campagnes','parcelles'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $this->authorizeMember($request,$exploitation);
        $data = $this->validated($request);
        $this->assertTenant($exploitation,$data);
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id; $data['seuil_depasse']=$request->boolean('seuil_depasse');
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/sanitaire", 'public');
        }
        $s = SurveillanceSanitaire::create($data);
        AuditService::log('surveillance.creation',$s,null,$s->toArray(),$exploitation->id);
        return back()->with('success','Surveillance sanitaire enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, SurveillanceSanitaire $sanitaire)
    {
        $this->authorizeMember($request,$exploitation); abort_unless($sanitaire->exploitation_id===$exploitation->id,404);
        $data=$this->validated($request); $this->assertTenant($exploitation,$data); $data['seuil_depasse']=$request->boolean('seuil_depasse');
        if ($request->hasFile('photo')) {
            if ($sanitaire->photo) Storage::disk('public')->delete($sanitaire->photo);
            $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/sanitaire", 'public');
        }
        $before=$sanitaire->toArray(); $sanitaire->update($data);
        AuditService::log('surveillance.modification',$sanitaire,$before,$sanitaire->toArray(),$exploitation->id);
        return back()->with('success','Surveillance mise à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, SurveillanceSanitaire $sanitaire)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($sanitaire->exploitation_id===$exploitation->id,404);
        $before=$sanitaire->toArray(); $sanitaire->delete();
        AuditService::log('surveillance.archivage',$sanitaire,$before,null,$exploitation->id);
        return back()->with('success','Surveillance archivée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campagne_id'=>['required','integer','exists:campagnes,id'],
            'parcelle_id'=>['nullable','integer','exists:parcelles,id'],
            'date_observation'=>['required','date'],
            'type_probleme'=>['required','in:maladie,ravageur,carence,adventice,autre'],
            'organisme_nuisible'=>['nullable','string','max:150'],
            'niveau_gravite'=>['required','in:faible,moyen,eleve,critique'],
            'seuil_depasse'=>['nullable','boolean'],
            'stade_culture'=>['nullable','string','max:120'],
            'symptomes'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'protocole_recommande'=>['nullable','string'],
            'action_menee'=>['nullable','string'],
            'statut'=>['required','in:ouvert,sous_surveillance,resolu'],
        ]);
    }
    private function authorizeMember(Request $request, Exploitation $exploitation): void
    {
        $user=$request->user();
        abort_unless($user->estGestionnaire($exploitation->id) || ($user->roleDansExploitation($exploitation->id)==='agent' && $user->peut('peut_enregistrer_activites',$exploitation->id)),403);
    }
    private function assertTenant(Exploitation $exploitation, array $data): void
    {
        abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(),422,'Campagne invalide.');
        if(!empty($data['parcelle_id'])) abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(),422,'Parcelle invalide.');
    }
}
