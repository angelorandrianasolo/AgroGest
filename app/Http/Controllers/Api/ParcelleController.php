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
            'code' => ['required','string','max:50','unique:parcelles,code,NULL,id,exploitation_id,'.$exploitation->id],
            'nom' => ['required','string','max:150'],
            'type_unite' => ['nullable','string','max:40'],
            'superficie' => ['required','numeric','min:0.01'],
            'localisation' => ['nullable','string','max:255'],
            'statut' => ['nullable','string','max:20'],
        ]);
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = $data['statut'] ?? 'active';
        $data['type_unite'] = $data['type_unite'] ?? 'parcelle';
        $parcelle = Parcelle::create($data);
        \App\Services\AuditService::log('parcelle.creation', $parcelle, null, $parcelle->toArray(), $exploitation->id);
        return (new ParcelleResource($parcelle))->response()->setStatusCode(201);
    }

    public function update(Request $request, Exploitation $exploitation, Parcelle $parcelle)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id) || $request->user()->is_platform_admin, 403);
        abort_unless($parcelle->exploitation_id === $exploitation->id, 404);
        $data = $request->validate([
            'code' => ['required','string','max:50','unique:parcelles,code,'.$parcelle->id.',id,exploitation_id,'.$exploitation->id],
            'nom' => ['required','string','max:150'],
            'type_unite' => ['required','string','max:40'],
            'superficie' => ['required','numeric','min:0.01'],
            'localisation' => ['nullable','string','max:255'],
            'statut' => ['required','string','max:20'],
        ]);
        $before = $parcelle->toArray();
        $parcelle->update($data);
        \App\Services\AuditService::log('parcelle.modification', $parcelle, $before, $parcelle->toArray(), $exploitation->id);
        return (new ParcelleResource($parcelle))->response();
    }
}
