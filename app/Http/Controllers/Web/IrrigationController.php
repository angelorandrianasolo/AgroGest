<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Irrigation;
use App\Models\UniteMesure;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IrrigationController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $irrigations = Irrigation::where('exploitation_id',$exploitation->id)->with(['campagne','parcelle','auteur','unite'])->latest('date_irrigation')->paginate(20)->withQueryString();
        $campagnes = $exploitation->campagnes()->orderBy('nom')->get();
        $parcelles = $exploitation->parcelles()->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('irrigations.index', compact('exploitation','irrigations','campagnes','parcelles','unites'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $this->authMember($request,$exploitation);
        $data = $request->validate([
            'campagne_id'=>['required','integer','exists:campagnes,id'],
            'parcelle_id'=>['nullable','integer','exists:parcelles,id'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'date_irrigation'=>['required','date'],
            'volume_eau'=>['nullable','numeric','min:0'],
            'duree_minutes'=>['nullable','integer','min:0'],
            'source_eau'=>['nullable','string','max:120'],
            'materiel'=>['nullable','string','max:150'],
            'cout'=>['nullable','numeric','min:0'],
            'remarque'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(),422);
        if(!empty($data['parcelle_id'])) abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(),422);
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/irrigations", 'public');
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $i=Irrigation::create($data);
        AuditService::log('irrigation.creation',$i,null,$i->toArray(),$exploitation->id);
        return back()->with('success','Irrigation enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, Irrigation $irrigation)
    {
        $this->authMember($request,$exploitation); abort_unless($irrigation->exploitation_id===$exploitation->id,404);
        $data = $request->validate([
            'campagne_id'=>['required','integer','exists:campagnes,id'],
            'parcelle_id'=>['nullable','integer','exists:parcelles,id'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'date_irrigation'=>['required','date'],
            'volume_eau'=>['nullable','numeric','min:0'],
            'duree_minutes'=>['nullable','integer','min:0'],
            'source_eau'=>['nullable','string','max:120'],
            'materiel'=>['nullable','string','max:150'],
            'cout'=>['nullable','numeric','min:0'],
            'remarque'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(),422);
        if(!empty($data['parcelle_id'])) abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(),422);
        if ($request->hasFile('photo')) { if ($irrigation->photo) Storage::disk('public')->delete($irrigation->photo); $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/irrigations", 'public'); }
        $before=$irrigation->toArray(); $irrigation->update($data);
        AuditService::log('irrigation.modification',$irrigation,$before,$irrigation->toArray(),$exploitation->id);
        return back()->with('success','Irrigation mise à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Irrigation $irrigation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($irrigation->exploitation_id===$exploitation->id,404);
        $before=$irrigation->toArray(); $irrigation->delete();
        AuditService::log('irrigation.archivage',$irrigation,$before,null,$exploitation->id);
        return back()->with('success','Irrigation archivée.');
    }

    private function authMember(Request $request, Exploitation $exploitation): void
    {
        $u=$request->user(); abort_unless($u->estGestionnaire($exploitation->id) || ($u->roleDansExploitation($exploitation->id)==='agent' && $u->peut('peut_enregistrer_activites',$exploitation->id)),403);
    }
}
