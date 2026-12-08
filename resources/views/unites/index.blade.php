@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Référentiel</div>
        <h1>Unités de mesure</h1>
        <p class="muted">Référentiel des unités utilisées pour les stocks, traitements et récoltes.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header"><div><h3>Nouvelle unité</h3></div></div>
        <form method="POST" action="{{ route('unites.store') }}">@csrf
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ old('nom') }}" required></div>
            <div class="grid">
                <div class="form-row"><label>Symbole</label><input name="symbole" value="{{ old('symbole') }}" required placeholder="kg, g, L..."></div>
                <div class="form-row"><label>Catégorie</label><input name="categorie" value="{{ old('categorie') }}" required placeholder="masse / volume / nombre"></div>
            </div>
            <div class="grid">
                <div class="form-row"><label>Unité de référence</label><select name="unite_reference_id"><option value="">— Aucune —</option>@foreach($references as $r)<option value="{{ $r->id }}">{{ $r->nom }} ({{ $r->symbole }})</option>@endforeach</select></div>
                <div class="form-row"><label>Facteur conversion</label><input type="number" step="0.000001" min="0.000001" name="facteur_conversion" value="{{ old('facteur_conversion',1) }}" required></div>
            </div>
            <div class="form-actions"><button class="btn" type="submit">Ajouter</button></div>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><div><h3>Recherche</h3></div></div>
        <form method="GET" class="grid" style="align-items:end;">
            <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Nom, symbole, catégorie"></div>
            <div class="form-row"><label>Tri</label><select name="sort"><option value="categorie" @selected(request('sort','categorie')==='categorie')>Catégorie</option><option value="nom" @selected(request('sort')==='nom')>Nom</option><option value="symbole" @selected(request('sort')==='symbole')>Symbole</option></select></div>
            <div class="form-row"><label>Ordre</label><select name="dir"><option value="asc" @selected(request('dir','asc')==='asc')>Asc</option><option value="desc" @selected(request('dir')==='desc')>Desc</option></select></div>
            <div class="form-actions"><button class="btn secondary" type="submit">Filtrer</button><a class="btn secondary" href="{{ route('unites.index') }}">Réinitialiser</a></div>
        </form>
    </div>
</div>

<div class="card flush reveal delay-2">
    <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Symbole</th><th>Catégorie</th><th>Référence</th><th>Facteur</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($unites as $u)
            <tr>
                <td><strong>{{ $u->nom }}</strong></td>
                <td>{{ $u->symbole }}</td>
                <td><span class="badge info">{{ $u->categorie }}</span></td>
                <td>{{ $u->reference?->symbole ?: '—' }}</td>
                <td>{{ rtrim(rtrim(number_format((float)$u->facteur_conversion,6,',',' '),'0'),',') }}</td>
                <td>@if(auth()->user()->is_platform_admin || auth()->user()->exploitationMembres()->where('role','gestionnaire')->where('statut','actif')->exists())<details><summary>Modifier</summary><form method="POST" action="{{ route('unites.update',$u) }}">@csrf
                    <div class="form-row"><label>Nom</label><input name="nom" value="{{ $u->nom }}" required></div>
                    <div class="form-row"><label>Symbole</label><input name="symbole" value="{{ $u->symbole }}" required></div>
                    <div class="form-row"><label>Catégorie</label><input name="categorie" value="{{ $u->categorie }}" required></div>
                    <div class="form-row"><label>Référence</label><select name="unite_reference_id"><option value="">—</option>@foreach($references as $r)<option value="{{ $r->id }}" @selected($u->unite_reference_id==$r->id)>{{ $r->nom }} ({{ $r->symbole }})</option>@endforeach</select></div>
                    <div class="form-row"><label>Facteur</label><input type="number" step="0.000001" min="0.000001" name="facteur_conversion" value="{{ $u->facteur_conversion }}" required></div>
                    <div class="form-actions"><button class="btn sm secondary" type="submit">Enregistrer</button></div>
                </form></details>@else <span class="muted">—</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="table-empty">Aucune unité.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $unites->links() }}</div>
</div>
@endsection
