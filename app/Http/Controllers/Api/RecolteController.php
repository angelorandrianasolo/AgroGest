<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecolteRequest;
use App\Http\Resources\RecolteResource;
use App\Models\Exploitation;
use App\Models\Recolte;
use App\Services\RecolteService;
use Illuminate\Http\Request;

class RecolteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estMembreActif($exploitation->id) || $request->user()->is_platform_admin, 403);

        $recoltes = Recolte::query()
            ->where('exploitation_id', $exploitation->id)
            ->with(['campagne', 'auteur'])
            ->latest('date_recolte')
            ->get();

        return RecolteResource::collection($recoltes);
    }

    public function store(StoreRecolteRequest $request, Exploitation $exploitation, RecolteService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);

        $data = $request->validated();
        $data['exploitation_id'] = $exploitation->id;

        $recolte = $service->declarer($data, $user);

        return (new RecolteResource($recolte->load(['campagne', 'auteur'])))
            ->response()
            ->setStatusCode(201);
    }
}
