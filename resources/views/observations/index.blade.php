@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Observations — {{ $exploitation->nom }}</h1>
        <p class="muted">Notez l'état sanitaire et le stade de croissance des cultures.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle observation</h3><p class="card-sub">Suivi terrain : croissance, maladies, ravageurs, météo.</p></div></div>
    <form method="POST" action="{{ route('observations.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Date d'observation</label><input type="date" name="date_observation" value="{{ old('date_observation', date('Y-m-d')) }}" required></div>
            <div class="form-row"><label>Stade de croissance</label><input name="stade_croissance" value="{{ old('stade_croissance') }}" placeholder="Ex. floraison"></div>
            <div class="form-row"><label>État sanitaire</label><input name="etat_sanitaire" value="{{ old('etat_sanitaire') }}" placeholder="Ex. sain, mildiou suspecté"></div>
        </div>
        <div class="form-row"><label>Note</label><textarea name="note" placeholder="Observation détaillée (optionnel)">{{ old('note') }}</textarea></div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer l'observation</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Observations récentes</h3></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Stade, état sanitaire, note..."></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Plus récent</option><option value="asc" @selected(request('dir')==='asc')>Plus ancien</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('observations.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Stade</th><th>État sanitaire</th><th>Auteur</th></tr></thead>
        <tbody>
        @forelse($observations as $o)
            <tr>
                <td>{{ $o->date_observation?->format('d/m/Y') }}</td>
                <td>{{ $o->campagne?->nom }}</td>
                <td>{{ $o->stade_croissance ?: '—' }}</td>
                <td>{{ $o->etat_sanitaire ?: '—' }}</td>
                <td>{{ $o->user?->nom }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="table-empty">Aucune observation enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
