<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\PrevisionRecolte;
use App\Models\UniteMesure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrevisionController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $previsions = PrevisionRecolte::where('exploitation_id', $exploitation->id)->with(['campagne','unite','user'])->latest('cree_le')->get();
        $campagnes = Campagne::where('exploitation_id', $exploitation->id)->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('previsions.index', compact('exploitation','previsions','campagnes','unites'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'campagne_id' => ['required','integer','exists:campagnes,id'],
            'unite_id' => ['required','integer','exists:unites_mesure,id'],
            'quantite_prevue' => ['required','numeric','gt:0'],
            'date_recolte_prevue' => ['required','date'],
        ]);
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        DB::transaction(function () use ($campagne, $data, $request, $exploitation) {
            $version = (int) PrevisionRecolte::where('campagne_id', $campagne->id)->lockForUpdate()->max('numero_version');
            PrevisionRecolte::create([
                'exploitation_id' => $exploitation->id,
                'campagne_id' => $campagne->id,
                'unite_id' => $data['unite_id'],
                'user_id' => $request->user()->id,
                'quantite_prevue' => $data['quantite_prevue'],
                'date_recolte_prevue' => $data['date_recolte_prevue'],
                'numero_version' => $version + 1,
                'cree_le' => now(),
            ]);
        });
        return back()->with('success', 'Prévision enregistrée (nouvelle version immuable).');
    }
}
