<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Fertilisation;
use App\Models\UniteMesure;
use App\Models\Intrant;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FertilisationController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $fertilisations = Fertilisation::where('exploitation_id',$exploitation->id)->with(['campagne','parcelle','auteur','unite','intrant'])->latest('date_fertilisation')->paginate(20)->withQueryString();
        $campagnes = $exploitation->campagnes()->orderBy('nom')->get();
        $parcelles = $exploitation->parcelles()->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        $intrants = Intrant::where('exploitation_id',$exploitation->id)->orderBy('nom')->get();
        return view('fertilisations.index', compact('exploitation','fertilisations','campagnes','parcelles','unites','intrants'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        $this->authMember($request,$exploitation);
        $data = $this->validated($request);
        $this->assertTenant($exploitation,$data);
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/fertilisations", 'public');
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $f=Fertilisation::create($data);
        AuditService::log('fertilisation.creation',$f,null,$f->toArray(),$exploitation->id);
        return back()->with('success','Fertilisation enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, Fertilisation $fertilisation)
    {
        $this->authMember($request,$exploitation); abort_unless($fertilisation->exploitation_id===$exploitation->id,404);
        $data=$this->validated($request); $this->assertTenant($exploitation,$data);
        if ($request->hasFile('photo')) { if ($fertilisation->photo) Storage::disk('public')->delete($fertilisation->photo); $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/fertilisations", 'public'); }
        $before=$fertilisation->toArray(); $fertilisation->update($data);
        AuditService::log('fertilisation.modification',$fertilisation,$before,$fertilisation->toArray(),$exploitation->id);
        return back()->with('success','Fertilisation mise à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Fertilisation $fertilisation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($fertilisation->exploitation_id===$exploitation->id,404);
        $before=$fertilisation->toArray(); $fertilisation->delete();
        AuditService::log('fertilisation.archivage',$fertilisation,$before,null,$exploitation->id);
        return back()->with('success','Fertilisation archivée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campagne_id'=>['required','integer','exists:campagnes,id'],
            'parcelle_id'=>['nullable','integer','exists:parcelles,id'],
            'intrant_id'=>['nullable','integer','exists:intrants,id'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'date_fertilisation'=>['required','date'],
            'type_fertilisation'=>['required','in:sol,foliaire,fertigation,amendement'],
            'produit'=>['nullable','string','max:150'],
            'dose'=>['nullable','numeric','min:0'],
            'methode'=>['nullable','string','max:120'],
            'cout'=>['nullable','numeric','min:0'],
            'remarque'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
    }
    private function authMember(Request $request, Exploitation $exploitation): void
    { $u=$request->user(); abort_unless($u->estGestionnaire($exploitation->id) || ($u->roleDansExploitation($exploitation->id)==='agent' && $u->peut('peut_enregistrer_activites',$exploitation->id)),403); }
    private function assertTenant(Exploitation $exploitation, array $data): void
    {
        abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(),422);
        if(!empty($data['parcelle_id'])) abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(),422);
        if(!empty($data['intrant_id'])) abort_unless($exploitation->intrants()->where('id',$data['intrant_id'])->exists(),422);
    }
}
