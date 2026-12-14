<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fournisseur;
use App\Models\Exploitation;
use App\Services\AuditService;
use Illuminate\Http\Request;

class FournisseurController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $fournisseurs = Fournisseur::where('exploitation_id',$exploitation->id)->orderBy('nom')->paginate(20)->withQueryString();
        return view('fournisseurs.index', compact('exploitation','fournisseurs'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403);
        $data = $request->validate(['nom'=>['required','string','max:150'],'type'=>['nullable','string','max:60'],'telephone'=>['nullable','string','max:40'],'email'=>['nullable','email','max:150'],'adresse'=>['nullable','string','max:255'],'notes'=>['nullable','string'],'actif'=>['nullable','boolean']]);
        $data['exploitation_id']=$exploitation->id; $data['actif']=$request->boolean('actif',true);
        $f=Fournisseur::create($data); AuditService::log('fournisseur.creation',$f,null,$f->toArray(),$exploitation->id);
        return back()->with('success','Fournisseur enregistré.');
    }

    public function update(Request $request, Exploitation $exploitation, Fournisseur $fournisseur)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($fournisseur->exploitation_id===$exploitation->id,404);
        $data = $request->validate(['nom'=>['required','string','max:150'],'type'=>['nullable','string','max:60'],'telephone'=>['nullable','string','max:40'],'email'=>['nullable','email','max:150'],'adresse'=>['nullable','string','max:255'],'notes'=>['nullable','string'],'actif'=>['nullable','boolean']]);
        $before=$fournisseur->toArray(); $data['actif']=$request->boolean('actif'); $fournisseur->update($data);
        AuditService::log('fournisseur.modification',$fournisseur,$before,$fournisseur->toArray(),$exploitation->id);
        return back()->with('success','Fournisseur mis à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Fournisseur $fournisseur)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($fournisseur->exploitation_id===$exploitation->id,404);
        $before=$fournisseur->toArray();
        $fournisseur->update(['actif' => false]);
        $fournisseur->delete();
        AuditService::log('fournisseur.archivage',$fournisseur,$before,$fournisseur->toArray(),$exploitation->id);
        return back()->with('success','Fournisseur archivé.');
    }
}
