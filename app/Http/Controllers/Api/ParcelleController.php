<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ParcelleResource;
use App\Models\Exploitation;
use App\Models\Parcelle;
use Illuminate\Http\Request;

class ParcelleController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estMembreActif($exploitation->id) || $request->user()->is_platform_admin, 403);
        $q = Parcelle::where('exploitation_id', $exploitation->id);
        if ($request->filled('q')) {
            $term = $request->string('q');
            $q->where(fn($qq) => $qq->where('nom','like',"%$term%")->orWhere('code','like',"%$term%"));
        }
        return ParcelleResource::collection($q->orderBy('code')->paginate(20));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'code' => ['required','string','max:50'],
            'nom' => ['required','string','max:150'],
            'superficie' => ['required','numeric','min:0.01'],
            'localisation' => ['nullable','string','max:255'],
            'statut' => ['nullable','string','max:20'],
        ]);
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = $data['statut'] ?? 'active';
        $parcelle = Parcelle::create($data);
        return (new ParcelleResource($parcelle))->response()->setStatusCode(201);
    }
}
