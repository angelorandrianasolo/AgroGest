<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Culture;
use App\Models\Variete;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VarieteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $varietes = Variete::with('culture')->where(function($q) use ($exploitation){
            $q->whereNull('exploitation_id')->orWhere('exploitation_id',$exploitation->id);
        })->orderBy('nom')->get();
        $cultures = Culture::orderBy('nom')->get();
        return view('varietes.index', compact('exploitation','varietes','cultures'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'culture_id'=>['required','integer','exists:cultures,id'],
            'nom'=>['required','string','max:150'],
            'cycle_jours'=>['nullable','string','max:50'],
            'description'=>['nullable','string'],
            'actif'=>['nullable','boolean'],
        ]);
        $data['exploitation_id'] = $exploitation->id;
        $data['actif'] = $request->boolean('actif', true);
        $v = Variete::create($data);
        AuditService::log('variete.creation',$v,null,$v->toArray(),$exploitation->id);
        return back()->with('success','Variété enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, Variete $variete)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($variete->exploitation_id === $exploitation->id, 403);
        $data = $request->validate([
            'culture_id'=>['required','integer','exists:cultures,id'],
            'nom'=>['required','string','max:150'],
            'cycle_jours'=>['nullable','string','max:50'],
            'description'=>['nullable','string'],
            'actif'=>['nullable','boolean'],
        ]);
        $before=$variete->toArray();
        $data['actif']=$request->boolean('actif');
        $variete->update($data);
        AuditService::log('variete.modification',$variete,$before,$variete->toArray(),$exploitation->id);
        return back()->with('success','Variété mise à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Variete $variete)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($variete->exploitation_id === $exploitation->id, 403);
        $before = $variete->toArray();
        $variete->update(['actif' => false]);
        AuditService::log('variete.desactivation', $variete, $before, $variete->fresh()->toArray(), $exploitation->id);
        return back()->with('success', 'Variété désactivée.');
    }
}
