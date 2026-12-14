<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Exploitation;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $clients = Client::where('exploitation_id',$exploitation->id)->orderBy('nom')->paginate(20)->withQueryString();
        return view('clients.index', compact('exploitation','clients'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403);
        $data = $request->validate(['nom'=>['required','string','max:150'],'type'=>['required','string','max:30'],'telephone'=>['nullable','string','max:40'],'email'=>['nullable','email','max:150'],'adresse'=>['nullable','string','max:255'],'notes'=>['nullable','string'],'actif'=>['nullable','boolean']]);
        $data['exploitation_id']=$exploitation->id; $data['actif']=$request->boolean('actif',true);
        $c=Client::create($data); AuditService::log('client.creation',$c,null,$c->toArray(),$exploitation->id);
        return back()->with('success','Client enregistré.');
    }

    public function update(Request $request, Exploitation $exploitation, Client $client)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($client->exploitation_id===$exploitation->id,404);
        $data = $request->validate(['nom'=>['required','string','max:150'],'type'=>['required','string','max:30'],'telephone'=>['nullable','string','max:40'],'email'=>['nullable','email','max:150'],'adresse'=>['nullable','string','max:255'],'notes'=>['nullable','string'],'actif'=>['nullable','boolean']]);
        $before=$client->toArray(); $data['actif']=$request->boolean('actif'); $client->update($data);
        AuditService::log('client.modification',$client,$before,$client->toArray(),$exploitation->id);
        return back()->with('success','Client mis à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Client $client)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($client->exploitation_id===$exploitation->id,404);
        $before=$client->toArray();
        $client->update(['actif' => false]);
        $client->delete();
        AuditService::log('client.archivage',$client,$before,$client->toArray(),$exploitation->id);
        return back()->with('success','Client archivé.');
    }
}
