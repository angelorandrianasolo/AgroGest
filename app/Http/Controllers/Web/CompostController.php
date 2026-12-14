<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Compost;
use App\Models\Exploitation;
use App\Models\SuiviCompost;
use App\Models\UniteMesure;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompostController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $composts = Compost::where('exploitation_id', $exploitation->id)->with('unite')->withCount('suivis')->latest()->paginate(15)->withQueryString();
        $suivis = SuiviCompost::where('exploitation_id', $exploitation->id)->with(['compost','user'])->latest('date_releve')->limit(20)->get();
        $unites = UniteMesure::orderBy('nom')->get();
        $stats = [
            'total' => Compost::where('exploitation_id', $exploitation->id)->count(),
            'en_cours' => Compost::where('exploitation_id', $exploitation->id)->where('statut','en_cours')->count(),
            'murs' => Compost::where('exploitation_id', $exploitation->id)->where('statut','mur')->count(),
            'suivis' => SuiviCompost::where('exploitation_id', $exploitation->id)->count(),
        ];
        return view('composts.index', compact('exploitation','composts','suivis','unites','stats'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'nom'=>['required','string','max:150'],
            'type_dechet'=>['nullable','string','max:120'],
            'methode'=>['nullable','string','max:80'],
            'date_debut'=>['required','date'],
            'date_maturite_prevue'=>['nullable','date'],
            'statut'=>['required','in:en_cours,mur,utilise,archive'],
            'volume'=>['nullable','numeric','min:0'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'localisation'=>['nullable','string','max:150'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'notes'=>['nullable','string'],
        ]);
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/composts", 'public');
        $data['exploitation_id'] = $exploitation->id;
        $c = Compost::create($data);
        AuditService::log('compost.creation',$c,null,$c->toArray(),$exploitation->id);
        return back()->with('success','Compost enregistré.');
    }

    public function update(Request $request, Exploitation $exploitation, Compost $compost)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($compost->exploitation_id === $exploitation->id, 404);
        $data = $request->validate([
            'nom'=>['required','string','max:150'],
            'type_dechet'=>['nullable','string','max:120'],
            'methode'=>['nullable','string','max:80'],
            'date_debut'=>['required','date'],
            'date_maturite_prevue'=>['nullable','date'],
            'statut'=>['required','in:en_cours,mur,utilise,archive'],
            'volume'=>['nullable','numeric','min:0'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'localisation'=>['nullable','string','max:150'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'notes'=>['nullable','string'],
        ]);
        if ($request->hasFile('photo')) {
            if ($compost->photo) Storage::disk('public')->delete($compost->photo);
            $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/composts", 'public');
        }
        $before=$compost->toArray(); $compost->update($data);
        AuditService::log('compost.modification',$compost,$before,$compost->toArray(),$exploitation->id);
        return back()->with('success','Compost mis à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Compost $compost)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($compost->exploitation_id === $exploitation->id, 404);
        $before=$compost->toArray(); $compost->update(['statut'=>'archive']); $compost->delete();
        AuditService::log('compost.archivage',$compost,$before,$compost->toArray(),$exploitation->id);
        return back()->with('success','Compost archivé.');
    }

    public function storeSuivi(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'compost_id'=>['required','integer','exists:composts,id'],
            'date_releve'=>['required','date'],
            'temperature'=>['nullable','numeric','min:-20','max:120'],
            'humidite'=>['nullable','numeric','min:0','max:100'],
            'action'=>['required','in:controle,retournement,arrosage,ajout_matiere'],
            'photo'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'notes'=>['nullable','string'],
        ]);
        Compost::where('exploitation_id',$exploitation->id)->findOrFail($data['compost_id']);
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$user->id;
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/composts/suivis", 'public');
        $s = SuiviCompost::create($data);
        AuditService::log('suivi_compost.creation',$s,null,$s->toArray(),$exploitation->id);
        return back()->with('success','Suivi compost enregistré.');
    }
}
