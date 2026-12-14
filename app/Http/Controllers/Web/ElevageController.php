<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AlimentationAnimal;
use App\Models\Exploitation;
use App\Models\ProductionAnimale;
use App\Models\SoinAnimal;
use App\Models\Troupeau;
use App\Models\UniteMesure;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ElevageController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $troupeaux = Troupeau::where('exploitation_id', $exploitation->id)->withCount(['soins','productions'])->latest()->paginate(15)->withQueryString();
        $soins = SoinAnimal::where('exploitation_id', $exploitation->id)->with(['troupeau','user'])->latest('date_soin')->limit(20)->get();
        $productions = ProductionAnimale::where('exploitation_id', $exploitation->id)->with(['troupeau','unite'])->latest('date_production')->limit(20)->get();
        $alimentations = AlimentationAnimal::where('exploitation_id', $exploitation->id)->with(['troupeau','unite'])->latest('date_alimentation')->limit(20)->get();
        $unites = UniteMesure::orderBy('nom')->get();
        $stats = [
            'troupeaux' => Troupeau::where('exploitation_id', $exploitation->id)->count(),
            'effectif' => (int) Troupeau::where('exploitation_id', $exploitation->id)->sum('effectif'),
            'soins' => SoinAnimal::where('exploitation_id', $exploitation->id)->count(),
            'production' => (float) ProductionAnimale::where('exploitation_id', $exploitation->id)->sum('quantite'),
        ];
        return view('elevage.index', compact('exploitation','troupeaux','soins','productions','alimentations','unites','stats'));
    }

    public function storeTroupeau(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'nom'=>['required','string','max:150'],
            'espece'=>['required','string','max:60'],
            'race'=>['nullable','string','max:120'],
            'effectif'=>['required','integer','min:0'],
            'date_entree'=>['nullable','date'],
            'statut'=>['required','in:actif,vendu,reforme,archive'],
            'notes'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/elevage", 'public');
        $data['exploitation_id'] = $exploitation->id;
        $t = Troupeau::create($data);
        AuditService::log('troupeau.creation',$t,null,$t->toArray(),$exploitation->id);
        return back()->with('success','Troupeau/lot animal enregistré.');
    }

    public function updateTroupeau(Request $request, Exploitation $exploitation, Troupeau $troupeau)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($troupeau->exploitation_id === $exploitation->id, 404);
        $data = $request->validate([
            'nom'=>['required','string','max:150'],
            'espece'=>['required','string','max:60'],
            'race'=>['nullable','string','max:120'],
            'effectif'=>['required','integer','min:0'],
            'date_entree'=>['nullable','date'],
            'statut'=>['required','in:actif,vendu,reforme,archive'],
            'notes'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        if ($request->hasFile('photo')) {
            if ($troupeau->photo) Storage::disk('public')->delete($troupeau->photo);
            $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/elevage", 'public');
        }
        $before=$troupeau->toArray(); $troupeau->update($data);
        AuditService::log('troupeau.modification',$troupeau,$before,$troupeau->toArray(),$exploitation->id);
        return back()->with('success','Troupeau mis à jour.');
    }

    public function destroyTroupeau(Request $request, Exploitation $exploitation, Troupeau $troupeau)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($troupeau->exploitation_id === $exploitation->id, 404);
        $before=$troupeau->toArray(); $troupeau->update(['statut'=>'archive']); $troupeau->delete();
        AuditService::log('troupeau.archivage',$troupeau,$before,$troupeau->toArray(),$exploitation->id);
        return back()->with('success','Troupeau archivé.');
    }

    public function storeSoin(Request $request, Exploitation $exploitation)
    {
        $this->authorizeMember($request, $exploitation);
        $data = $request->validate([
            'troupeau_id'=>['required','integer','exists:troupeaux,id'],
            'type_soin'=>['required','string','max:40'],
            'produit'=>['nullable','string','max:150'],
            'date_soin'=>['required','date'],
            'veterinaire'=>['nullable','string','max:150'],
            'cout'=>['nullable','numeric','min:0'],
            'delai_retrait_jours'=>['nullable','integer','min:0'],
            'notes'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        $troupeau = Troupeau::where('exploitation_id',$exploitation->id)->findOrFail($data['troupeau_id']);
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $data['delai_retrait_jours'] = (int)($data['delai_retrait_jours'] ?? 0);
        $data['date_fin_retrait'] = $data['delai_retrait_jours'] > 0 ? date('Y-m-d', strtotime($data['date_soin'].' +'.$data['delai_retrait_jours'].' days')) : null;
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/elevage/soins", 'public');
        $s = SoinAnimal::create($data);
        AuditService::log('soin_animal.creation',$s,null,$s->toArray(),$exploitation->id);
        return back()->with('success','Soin animal enregistré.');
    }

    public function storeAlimentation(Request $request, Exploitation $exploitation)
    {
        $this->authorizeMember($request, $exploitation);
        $data = $request->validate([
            'troupeau_id'=>['required','integer','exists:troupeaux,id'],
            'date_alimentation'=>['required','date'],
            'quantite'=>['required','numeric','min:0.001'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'cout'=>['nullable','numeric','min:0'],
            'notes'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        Troupeau::where('exploitation_id',$exploitation->id)->findOrFail($data['troupeau_id']);
        if($request->hasFile('photo')) $data['photo']=$request->file('photo')->store("exploitations/{$exploitation->id}/elevage",'public');
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $a = AlimentationAnimal::create($data);
        AuditService::log('alimentation_animal.creation',$a,null,$a->toArray(),$exploitation->id);
        return back()->with('success','Alimentation enregistrée.');
    }

    public function storeProduction(Request $request, Exploitation $exploitation)
    {
        $this->authorizeMember($request, $exploitation);
        $data = $request->validate([
            'troupeau_id'=>['required','integer','exists:troupeaux,id'],
            'type_produit'=>['required','string','max:60'],
            'date_production'=>['required','date'],
            'quantite'=>['required','numeric','min:0.001'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'prix_unitaire'=>['nullable','numeric','min:0'],
            'montant_total'=>['nullable','numeric','min:0'],
            'notes'=>['nullable','string'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        Troupeau::where('exploitation_id',$exploitation->id)->findOrFail($data['troupeau_id']);
        if($request->hasFile('photo')) $data['photo']=$request->file('photo')->store("exploitations/{$exploitation->id}/elevage",'public');
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $data['montant_total'] = $data['montant_total'] ?? ((float)$data['quantite'] * (float)($data['prix_unitaire'] ?? 0));
        $p = ProductionAnimale::create($data);
        AuditService::log('production_animale.creation',$p,null,$p->toArray(),$exploitation->id);
        return back()->with('success','Production animale enregistrée.');
    }

    private function authorizeMember(Request $request, Exploitation $exploitation): void
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estGestionnaire($exploitation->id) || $user->estMembreActif($exploitation->id), 403);
    }
}
