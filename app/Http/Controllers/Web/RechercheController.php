<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Parcelle;
use App\Models\Recolte;
use Illuminate\Http\Request;

class RechercheController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $results = ['exploitations'=>collect(),'parcelles'=>collect(),'campagnes'=>collect(),'recoltes'=>collect(),'intrants'=>collect()];
        if ($q !== '') {
            $user = $request->user();
            $exploitationIds = $user->is_platform_admin
                ? Exploitation::query()->pluck('id')
                : $user->exploitations()->wherePivot('statut','actif')->pluck('exploitations.id');

            $results['exploitations'] = Exploitation::whereIn('id', $exploitationIds)
                ->where(fn($qq)=>$qq->where('nom','like',"%$q%")->orWhere('localisation','like',"%$q%"))
                ->limit(8)->get();

            $results['parcelles'] = Parcelle::whereIn('exploitation_id', $exploitationIds)
                ->where(fn($qq)=>$qq->where('nom','like',"%$q%")->orWhere('code','like',"%$q%")->orWhere('localisation','like',"%$q%"))
                ->with('exploitation')->limit(8)->get();

            $results['campagnes'] = Campagne::whereIn('exploitation_id', $exploitationIds)
                ->where(fn($qq)=>$qq->where('nom','like',"%$q%")->orWhere('variete','like',"%$q%"))
                ->with('exploitation')->limit(8)->get();

            $results['intrants'] = Intrant::whereIn('exploitation_id', $exploitationIds)
                ->where(fn($qq)=>$qq->where('nom','like',"%$q%")->orWhere('categorie','like',"%$q%")->orWhere('substance_active','like',"%$q%"))
                ->with('exploitation')->limit(8)->get();

            $results['recoltes'] = Recolte::whereIn('exploitation_id', $exploitationIds)
                ->where(function($qq) use ($q) {
                    $qq->where('statut','like',"%$q%")->orWhere('motif_rejet','like',"%$q%");
                    if (is_numeric($q)) $qq->orWhere('quantite', $q);
                })
                ->with(['exploitation','campagne'])->latest('date_recolte')->limit(8)->get();
        }
        return view('recherche.index', compact('q','results'));
    }
}
