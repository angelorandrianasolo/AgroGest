<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\LotRecolte;
use App\Models\Recolte;
use App\Models\UniteMesure;
use App\Http\Requests\StoreLotRecolteRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LotRecolteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $lots = LotRecolte::where('exploitation_id',$exploitation->id)->with(['recolte.campagne','campagne','unite'])->latest('created_at')->paginate(20)->withQueryString();
        $recoltes = Recolte::where('exploitation_id',$exploitation->id)->where('statut','validee')->with('campagne')->latest('date_recolte')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('lots.index', compact('exploitation','lots','recoltes','unites'));
    }

    public function store(StoreLotRecolteRequest $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403);
        $data=$request->validated();
        $recolte = Recolte::where('id',$data['recolte_id'])->where('exploitation_id',$exploitation->id)->firstOrFail();
        $data['exploitation_id']=$exploitation->id;
        $data['campagne_id']=$recolte->campagne_id;
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/lots", 'public');
        if (empty($data['code_lot'])) $data['code_lot'] = 'LOT-'.$recolte->id.'-'.now()->format('YmdHis');
        $lot=LotRecolte::create($data);
        AuditService::log('lot_recolte.creation',$lot,null,$lot->toArray(),$exploitation->id);
        return back()->with('success','Lot de récolte créé.');
    }

    public function update(StoreLotRecolteRequest $request, Exploitation $exploitation, LotRecolte $lot)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($lot->exploitation_id===$exploitation->id,404);
        $data=$request->validated();
        $recolte = Recolte::where('id',$data['recolte_id'])->where('exploitation_id',$exploitation->id)->firstOrFail();
        $data['campagne_id']=$recolte->campagne_id;
        if ($request->hasFile('photo')) { if ($lot->photo) Storage::disk('public')->delete($lot->photo); $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/lots", 'public'); }
        $before=$lot->toArray(); $lot->update($data);
        AuditService::log('lot_recolte.modification',$lot,$before,$lot->toArray(),$exploitation->id);
        return back()->with('success','Lot mis à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, LotRecolte $lot)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($lot->exploitation_id===$exploitation->id,404);
        $before=$lot->toArray(); $lot->delete(); AuditService::log('lot_recolte.archivage',$lot,$before,null,$exploitation->id);
        return back()->with('success','Lot archivé.');
    }

    public function print(Request $request, Exploitation $exploitation, LotRecolte $lot)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        abort_unless($lot->exploitation_id === $exploitation->id, 404);
        $lot->load(['recolte.campagne.culture','recolte.campagne.parcelle','unite','exploitation']);
        return view('lots.print', compact('exploitation','lot'));
    }
}
