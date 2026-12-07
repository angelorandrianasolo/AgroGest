@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Référentiel</div>
        <h1>Cultures</h1>
        <p class="muted">Gérez le référentiel des cultures utilisées dans les campagnes.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header"><div><h3>Nouvelle culture</h3><p class="card-sub">Référentiel partagé.</p></div></div>
        <form method="POST" action="{{ route('cultures.store') }}">@csrf
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ old('nom') }}" required></div>
            <div class="form-row"><label>Description</label><textarea name="description">{{ old('description') }}</textarea></div>
            <label class="field-check"><input type="checkbox" name="actif" value="1" checked> <span>Active</span></label>
            <div class="form-actions"><button class="btn" type="submit">Ajouter</button></div>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><div><h3>Recherche / tri</h3><p class="card-sub">Filtrez rapidement le référentiel.</p></div></div>
        <form method="GET" class="grid" style="align-items:end;">
            <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Nom ou description"></div>
            <div class="form-row"><label>Statut</label><select name="actif"><option value="">Tous</option><option value="1" @selected(request('actif')==='1')>Actives</option><option value="0" @selected(request('actif')==='0')>Inactives</option></select></div>
            <div class="form-row"><label>Tri</label><select name="sort"><option value="nom" @selected(request('sort','nom')==='nom')>Nom</option><option value="actif" @selected(request('sort')==='actif')>Statut</option><option value="created_at" @selected(request('sort')==='created_at')>Récent</option></select></div>
            <div class="form-row"><label>Ordre</label><select name="dir"><option value="asc" @selected(request('dir','asc')==='asc')>Asc</option><option value="desc" @selected(request('dir')==='desc')>Desc</option></select></div>
            <div class="form-actions"><button class="btn secondary" type="submit">Filtrer</button><a class="btn secondary" href="{{ route('cultures.index') }}">Réinitialiser</a></div>
        </form>
    </div>
</div>

<div class="card flush reveal delay-2">
    <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Description</th><th>Statut</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($cultures as $culture)
            <tr>
                <td><strong>{{ $culture->nom }}</strong></td>
                <td class="muted">{{ $culture->description ?: '—' }}</td>
                <td><span class="badge {{ $culture->actif ? 'ok' : 'danger' }}">{{ $culture->actif ? 'active' : 'inactive' }}</span></td>
                <td>
                    <details><summary>Modifier</summary>
                        <form method="POST" action="{{ route('cultures.update', $culture) }}">@csrf
                            <div class="form-row"><label>Nom</label><input name="nom" value="{{ $culture->nom }}" required></div>
                            <div class="form-row"><label>Description</label><textarea name="description">{{ $culture->description }}</textarea></div>
                            <label class="field-check"><input type="checkbox" name="actif" value="1" @checked($culture->actif)> <span>Active</span></label>
                            <div class="form-actions"><button class="btn sm" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="table-empty">Aucune culture.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $cultures->links() }}</div>
</div>
@endsection
