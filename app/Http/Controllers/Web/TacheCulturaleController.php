<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\TacheCulturale;
use App\Services\AuditService;
use Illuminate\Http\Request;

class TacheCulturaleController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $q = TacheCulturale::where('exploitation_id',$exploitation->id)->with(['campagne','parcelle','responsable']);
        if ($request->filled('statut')) $q->where('statut',$request->string('statut'));
        if ($request->filled('type')) $q->where('type',$request->string('type'));
        if ($request->filled('campagne_id')) $q->where('campagne_id',$request->integer('campagne_id'));
        $taches = $q->orderByRaw("CASE WHEN statut='planifiee' THEN 0 WHEN statut='en_cours' THEN 1 ELSE 2 END")->orderBy('date_prevue')->paginate(20)->withQueryString();
        $campagnes = $exploitation->campagnes()->orderBy('nom')->get();
        $parcelles = $exploitation->parcelles()->orderBy('nom')->get();
        $membres = $exploitation->membres()->orderBy('nom')->get();
        $rappels = TacheCulturale::where('exploitation_id',$exploitation->id)->where('statut','planifiee')->whereNotNull('rappel_le')->whereDate('rappel_le','<=',now()->toDateString())->count();
        return view('taches.index', compact('exploitation','taches','campagnes','parcelles','membres','rappels'));
    }

    public function calendrier(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $debut = now()->startOfDay();
        $fin = now()->addDays(30)->endOfDay();
        $items = TacheCulturale::where('exploitation_id',$exploitation->id)
            ->whereBetween('date_prevue', [$debut->toDateString(), $fin->toDateString()])
            ->whereIn('statut',['planifiee','en_cours'])
            ->with(['campagne','parcelle','responsable'])
            ->orderBy('date_prevue')->get();
        $groupes = $items->groupBy(fn($t)=>$t->date_prevue?->format('Y-m-d'));
        return view('taches.calendrier', compact('exploitation','groupes'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $this->authorizeMember($request,$exploitation);
        $data = $request->validate([
            'campagne_id'=>['nullable','integer','exists:campagnes,id'],
            'parcelle_id'=>['nullable','integer','exists:parcelles,id'],
            'responsable_id'=>['nullable','integer','exists:users,id'],
            'titre'=>['required','string','max:180'],
            'type'=>['required','string','max:60'],
            'date_prevue'=>['required','date'],
            'date_realisation'=>['nullable','date'],
            'statut'=>['required','in:planifiee,en_cours,faite,annulee'],
            'priorite'=>['required','in:basse,moyenne,haute'],
            'rappel_le'=>['nullable','date'],
            'notes'=>['nullable','string'],
        ]);
        $this->assertTenant($exploitation,$data);
        $data['exploitation_id']=$exploitation->id;
        $data['cree_par']=$request->user()->id;
        $t = TacheCulturale::create($data);
        AuditService::log('tache.creation',$t,null,$t->toArray(),$exploitation->id);
        return back()->with('success','Tâche planifiée.');
    }

    public function update(Request $request, Exploitation $exploitation, TacheCulturale $tache)
    {
        $this->authorizeMember($request,$exploitation);
        abort_unless($tache->exploitation_id===$exploitation->id,404);
        $data = $request->validate([
            'campagne_id'=>['nullable','integer','exists:campagnes,id'],
            'parcelle_id'=>['nullable','integer','exists:parcelles,id'],
            'responsable_id'=>['nullable','integer','exists:users,id'],
            'titre'=>['required','string','max:180'],
            'type'=>['required','string','max:60'],
            'date_prevue'=>['required','date'],
            'date_realisation'=>['nullable','date'],
            'statut'=>['required','in:planifiee,en_cours,faite,annulee'],
            'priorite'=>['required','in:basse,moyenne,haute'],
            'rappel_le'=>['nullable','date'],
            'notes'=>['nullable','string'],
        ]);
        $this->assertTenant($exploitation,$data);
        $before=$tache->toArray();
        $tache->update($data);
        AuditService::log('tache.modification',$tache,$before,$tache->toArray(),$exploitation->id);
        return back()->with('success','Tâche mise à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, TacheCulturale $tache)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403);
        abort_unless($tache->exploitation_id===$exploitation->id,404);
        $before=$tache->toArray(); $tache->delete();
        AuditService::log('tache.suppression',$tache,$before,null,$exploitation->id);
        return back()->with('success','Tâche supprimée.');
    }

    private function authorizeMember(Request $request, Exploitation $exploitation): void
    {
        $user=$request->user();
        abort_unless($user->estGestionnaire($exploitation->id) || ($user->roleDansExploitation($exploitation->id)==='agent' && $user->peut('peut_enregistrer_activites',$exploitation->id)), 403);
    }

    private function assertTenant(Exploitation $exploitation, array $data): void
    {
        if (!empty($data['campagne_id'])) abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(), 422, 'Campagne invalide.');
        if (!empty($data['parcelle_id'])) abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(), 422, 'Parcelle invalide.');
        if (!empty($data['responsable_id'])) abort_unless($exploitation->membres()->where('users.id',$data['responsable_id'])->exists(), 422, 'Responsable invalide.');
    }
}
