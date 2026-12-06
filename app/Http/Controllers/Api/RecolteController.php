<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecolteRequest;
use App\Http\Resources\RecolteResource;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Services\RecolteService;
use Illuminate\Http\Request;

class RecolteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id) || $user->is_platform_admin, 403);

        $q = Recolte::query()
            ->where('exploitation_id', $exploitation->id)
            ->with(['campagne', 'auteur'])
            ->latest('date_recolte');
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && ! $user->is_platform_admin) {
            $ids = $user->campagnesAffectees()->wherePivot('actif', true)->pluck('campagnes.id');
            $q->whereIn('campagne_id', $ids);
        }

        return RecolteResource::collection($q->get());
    }

    public function store(StoreRecolteRequest $request, Exploitation $exploitation, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);

        $data = $request->validated();
        $campagne = Campagne::where('id', $data['campagne_id'])->where('exploitation_id', $exploitation->id)->firstOrFail();
        if ($user->roleDansExploitation($exploitation->id) === 'agent' && ! $user->is_platform_admin) {
            abort_unless($user->peutSurCampagne($campagne->id, 'peut_declarer_recoltes'), 403);
        }
        $data['exploitation_id'] = $exploitation->id;

        $recolte = $service->declarer($data, $user);

        return (new RecolteResource($recolte->load(['campagne', 'auteur'])))
            ->response()
            ->setStatusCode(201);
    }
}
