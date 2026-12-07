<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Culture;
use Illuminate\Http\Request;

class CultureController extends Controller
{
    public function index(Request $request)
    {
        $q = Culture::query()->orderBy('nom');
        if ($request->filled('q')) {
            $term = $request->string('q');
            $q->where(fn($qq) => $qq->where('nom','like',"%$term%")->orWhere('description','like',"%$term%"));
        }
        if ($request->filled('actif')) $q->where('actif', $request->string('actif') === '1');
        $sort = in_array($request->string('sort')->toString(), ['nom','actif','created_at']) ? $request->string('sort')->toString() : 'nom';
        $dir = $request->string('dir')->toString() === 'desc' ? 'desc' : 'asc';
        $cultures = $q->orderBy($sort,$dir)->paginate(15)->withQueryString();
        return view('cultures.index', compact('cultures'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->exploitationMembres()->where('role','gestionnaire')->where('statut','actif')->exists(), 403);
        $data = $request->validate([
            'nom' => ['required','string','max:120','unique:cultures,nom'],
            'description' => ['nullable','string'],
            'actif' => ['nullable','boolean'],
        ]);
        $data['actif'] = (bool)($data['actif'] ?? true);
        Culture::create($data);
        return back()->with('success', 'Culture créée.');
    }

    public function update(Request $request, Culture $culture)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->exploitationMembres()->where('role','gestionnaire')->where('statut','actif')->exists(), 403);
        $data = $request->validate([
            'nom' => ['required','string','max:120','unique:cultures,nom,'.$culture->id],
            'description' => ['nullable','string'],
            'actif' => ['nullable','boolean'],
        ]);
        $data['actif'] = (bool)($data['actif'] ?? false);
        $culture->update($data);
        return back()->with('success', 'Culture mise à jour.');
    }
}
