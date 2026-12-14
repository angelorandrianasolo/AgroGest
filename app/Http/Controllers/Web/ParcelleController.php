<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Parcelle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditService;

class ParcelleController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $q = Parcelle::where('exploitation_id', $exploitation->id);
        if ($request->filled('q')) {
            $term = $request->string('q');
            $q->where(function($qq) use ($term){ $qq->where('nom','like',"%$term%")->orWhere('code','like',"%$term%")->orWhere('localisation','like',"%$term%"); });
        }
        $sort = in_array($request->string('sort')->toString(), ['nom','code','superficie','statut','created_at']) ? $request->string('sort')->toString() : 'created_at';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $parcelles = $q->orderBy($sort, $dir)->paginate(15)->withQueryString();
        return view('parcelles.index', compact('exploitation', 'parcelles'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:parcelles,code,NULL,id,exploitation_id,'.$exploitation->id],
            'nom' => ['required', 'string', 'max:150'],
            'type_unite' => ['nullable', 'string', 'max:40'],
            'superficie' => ['required', 'numeric', 'min:0.01'],
            'localisation' => ['nullable', 'string', 'max:255'],
            'statut' => ['nullable', 'string', 'max:20'],
            'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        if ($request->hasFile('photo')) $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/parcelles", 'public');
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = $data['statut'] ?? 'active';
        $data['type_unite'] = $data['type_unite'] ?? 'parcelle';
        $parcelle = Parcelle::create($data);
        AuditService::log('parcelle.creation', $parcelle, null, $parcelle->toArray(), $exploitation->id);
        \App\Services\CacheService::forgetDashboard();
        return back()->with('success', 'Parcelle créée.');
    }


    public function update(Request $request, Exploitation $exploitation, Parcelle $parcelle)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        abort_unless($parcelle->exploitation_id === $exploitation->id, 404);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:parcelles,code,'.$parcelle->id.',id,exploitation_id,'.$exploitation->id],
            'nom' => ['required', 'string', 'max:150'],
            'type_unite' => ['required', 'string', 'max:40'],
            'superficie' => ['required', 'numeric', 'min:0.01'],
            'localisation' => ['nullable', 'string', 'max:255'],
            'statut' => ['required', 'string', 'max:20'],
            'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        ]);
        if ($request->hasFile('photo')) {
            if ($parcelle->photo) Storage::disk('public')->delete($parcelle->photo);
            $data['photo'] = $request->file('photo')->store("exploitations/{$exploitation->id}/parcelles", 'public');
        }
        $before = $parcelle->toArray();
        $parcelle->update($data);
        AuditService::log('parcelle.modification', $parcelle, $before, $parcelle->toArray(), $exploitation->id);
        \App\Services\CacheService::forgetDashboard();
        return back()->with('success', 'Parcelle mise à jour.');
    }

}
