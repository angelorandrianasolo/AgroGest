@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Prévisions de récolte — {{ $exploitation->nom }}</h1>
        <p class="muted">Planifiez les volumes attendus. Chaque enregistrement crée une nouvelle version (historique immuable).</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle version de prévision</h3><p class="card-sub">Les prévisions ne sont jamais écrasées : une nouvelle version est ajoutée pour la campagne.</p></div></div>
    <form method="POST" action="{{ route('previsions.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Quantité prévue</label><input type="number" step="0.001" min="0.001" name="quantite_prevue" required></div>
            <div class="form-row"><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
            <div class="form-row"><label>Date de récolte prévue</label><input type="date" name="date_recolte_prevue" required></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer la prévision</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Historique des prévisions</h3></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">Toutes</option>@foreach($campagnes as $c)<option value="{{ $c->id }}" @selected((string)request('campagne_id')===(string)$c->id)>{{ $c->nom }}</option>@endforeach</select></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="cree_le" @selected(request('sort','cree_le')==='cree_le')>Date création</option><option value="date_recolte_prevue" @selected(request('sort')==='date_recolte_prevue')>Date prévue</option><option value="quantite_prevue" @selected(request('sort')==='quantite_prevue')>Quantité</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('previsions.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Campagne</th><th>Version</th><th>Quantité prévue</th><th>Date prévue</th><th>Créée par</th><th>Créée le</th></tr></thead>
        <tbody>
        @forelse($previsions as $p)
            <tr>
                <td>{{ $p->campagne?->nom }}</td>
                <td><span class="badge info">v{{ $p->numero_version }}</span></td>
                <td><strong>{{ rtrim(rtrim(number_format((float)$p->quantite_prevue,3,',',' '),'0'),',') }}</strong> {{ $p->unite?->symbole }}</td>
                <td>{{ $p->date_recolte_prevue?->format('d/m/Y') }}</td>
                <td>{{ $p->user?->nom }}</td>
                <td class="muted">{{ $p->cree_le?->format('d/m/Y H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="table-empty">Aucune prévision enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
