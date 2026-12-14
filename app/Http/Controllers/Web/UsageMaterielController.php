<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\UsageMateriel;
use App\Models\UniteMesure;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UsageMaterielController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $usages = UsageMateriel::where('exploitation_id',$exploitation->id)->with(['campagne','activite','auteur','carburantUnite'])->latest('date_utilisation')->paginate(20)->withQueryString();
        $campagnes = $exploitation->campagnes()->orderBy('nom')->get();
        $activites = $exploitation->activites()->latest('date_activite')->limit(100)->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('materiel.index', compact('exploitation','usages','campagnes','activites','unites'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $this->authMember($request,$exploitation);
        $data=$this->validated($request); $this->assertTenant($exploitation,$data);
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/materiel", 'public');
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $m=UsageMateriel::create($data);
        AuditService::log('materiel_usage.creation',$m,null,$m->toArray(),$exploitation->id);
        return back()->with('success','Usage matériel enregistré.');
    }

    public function update(Request $request, Exploitation $exploitation, UsageMateriel $materiel)
    {
        $this->authMember($request,$exploitation); abort_unless($materiel->exploitation_id===$exploitation->id,404);
        $data=$this->validated($request); $this->assertTenant($exploitation,$data);
        if ($request->hasFile('photo')) { if ($materiel->photo) Storage::disk('public')->delete($materiel->photo); $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/materiel", 'public'); }
        $before=$materiel->toArray(); $materiel->update($data);
        AuditService::log('materiel_usage.modification',$materiel,$before,$materiel->toArray(),$exploitation->id);
        return back()->with('success','Usage matériel mis à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, UsageMateriel $materiel)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($materiel->exploitation_id===$exploitation->id,404);
        $before=$materiel->toArray(); $materiel->delete();
        AuditService::log('materiel_usage.archivage',$materiel,$before,null,$exploitation->id);
        return back()->with('success','Usage matériel archivé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campagne_id'=>['nullable','integer','exists:campagnes,id'],
            'activite_id'=>['nullable','integer','exists:activites,id'],
            'materiel_nom'=>['required','string','max:150'],
            'date_utilisation'=>['required','date'],
            'duree_heures'=>['nullable','numeric','min:0'],
            'carburant_quantite'=>['nullable','numeric','min:0'],
            'carburant_unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'cout'=>['nullable','numeric','min:0'],
            'remarque'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
    }
    private function authMember(Request $request, Exploitation $exploitation): void { $u=$request->user(); abort_unless($u->estGestionnaire($exploitation->id) || ($u->roleDansExploitation($exploitation->id)==='agent' && $u->peut('peut_enregistrer_activites',$exploitation->id)),403); }
    private function assertTenant(Exploitation $exploitation, array $data): void
    { if(!empty($data['campagne_id'])) abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(),422); if(!empty($data['activite_id'])) abort_unless($exploitation->activites()->where('id',$data['activite_id'])->exists(),422); }
}
