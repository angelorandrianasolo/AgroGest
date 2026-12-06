<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Parcelle;
use Illuminate\Http\Request;

class ParcelleController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $parcelles = Parcelle::where('exploitation_id', $exploitation->id)->latest()->get();
        return view('parcelles.index', compact('exploitation', 'parcelles'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'nom' => ['required', 'string', 'max:150'],
            'superficie' => ['required', 'numeric', 'min:0.01'],
            'localisation' => ['nullable', 'string', 'max:255'],
            'statut' => ['nullable', 'string', 'max:20'],
        ]);
        $data['exploitation_id'] = $exploitation->id;
        $data['statut'] = $data['statut'] ?? 'active';
        Parcelle::create($data);
        return back()->with('success', 'Parcelle créée.');
    }
}
