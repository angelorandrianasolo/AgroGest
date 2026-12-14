<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SimpleResource;
use App\Models\AlimentationAnimal;
use App\Models\Exploitation;
use App\Models\ProductionAnimale;
use App\Models\SoinAnimal;
use App\Models\Troupeau;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ElevageController extends Controller
{
    public function troupeaux(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        return SimpleResource::collection(Troupeau::where('exploitation_id',$exploitation->id)->latest()->get());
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
            'statut'=>['nullable','in:actif,vendu,reforme,archive'],
            'notes'=>['nullable','string'],
        ]);
        $data['exploitation_id']=$exploitation->id; $data['statut']=$data['statut'] ?? 'actif';
        $t = Troupeau::create($data);
        AuditService::log('troupeau.creation',$t,null,$t->toArray(),$exploitation->id);
        return (new SimpleResource($t))->response()->setStatusCode(201);
    }

    public function storeSoin(Request $request, Exploitation $exploitation)
    {
        $user=$request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'troupeau_id'=>['required','integer','exists:troupeaux,id'],
            'type_soin'=>['required','string','max:40'],
            'produit'=>['nullable','string','max:150'],
            'date_soin'=>['required','date'],
            'veterinaire'=>['nullable','string','max:150'],
            'cout'=>['nullable','numeric','min:0'],
            'delai_retrait_jours'=>['nullable','integer','min:0'],
            'notes'=>['nullable','string'],
        ]);
        Troupeau::where('exploitation_id',$exploitation->id)->findOrFail($data['troupeau_id']);
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$user->id;
        $data['delai_retrait_jours']=(int)($data['delai_retrait_jours'] ?? 0);
        $data['date_fin_retrait']=$data['delai_retrait_jours']>0 ? date('Y-m-d', strtotime($data['date_soin'].' +'.$data['delai_retrait_jours'].' days')) : null;
        $s=SoinAnimal::create($data);
        AuditService::log('soin_animal.creation',$s,null,$s->toArray(),$exploitation->id);
        return (new SimpleResource($s))->response()->setStatusCode(201);
    }

    public function storeProduction(Request $request, Exploitation $exploitation)
    {
        $user=$request->user();
        abort_unless($user->is_platform_admin || $user->estMembreActif($exploitation->id), 403);
        $data = $request->validate([
            'troupeau_id'=>['required','integer','exists:troupeaux,id'],
            'type_produit'=>['required','string','max:60'],
            'date_production'=>['required','date'],
            'quantite'=>['required','numeric','min:0.001'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'prix_unitaire'=>['nullable','numeric','min:0'],
            'montant_total'=>['nullable','numeric','min:0'],
            'notes'=>['nullable','string'],
        ]);
        Troupeau::where('exploitation_id',$exploitation->id)->findOrFail($data['troupeau_id']);
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$user->id;
        $data['montant_total']=$data['montant_total'] ?? ((float)$data['quantite'] * (float)($data['prix_unitaire'] ?? 0));
        $p=ProductionAnimale::create($data);
        AuditService::log('production_animale.creation',$p,null,$p->toArray(),$exploitation->id);
        return (new SimpleResource($p))->response()->setStatusCode(201);
    }
}
