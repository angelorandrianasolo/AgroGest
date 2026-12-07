@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Activités — {{ $exploitation->nom }}</h1>
        <p class="muted">Enregistrez les travaux réalisés sur vos campagnes (semis, irrigation, entretien...).</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle activité</h3><p class="card-sub">L'activité est liée à une campagne de l'exploitation.</p></div></div>
    <form method="POST" action="{{ route('activites.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Type</label><input name="type" value="{{ old('type') }}" required placeholder="Semis, irrigation, désherbage..."></div>
            <div class="form-row"><label>Date</label><input type="date" name="date_activite" value="{{ old('date_activite', date('Y-m-d')) }}" required></div>
            <div class="form-row"><label>Coût estimé (Ar)</label><input type="number" step="0.01" min="0" name="cout_estime" value="{{ old('cout_estime') }}"></div>
        </div>
        <div class="form-row"><label>Commentaire</label><textarea name="commentaire" placeholder="Détails utiles (optionnel)">{{ old('commentaire') }}</textarea></div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer l'activité</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Historique des activités</h3></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Type, commentaire..."></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="date_activite" @selected(request('sort','date_activite')==='date_activite')>Date</option><option value="type" @selected(request('sort')==='type')>Type</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('activites.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Type</th><th>Campagne</th><th>Utilisateur</th><th>Commentaire</th></tr></thead>
        <tbody>
        @forelse($activites as $a)
            <tr>
                <td>{{ $a->date_activite?->format('d/m/Y') }}</td>
                <td><strong>{{ $a->type }}</strong></td>
                <td>{{ $a->campagne?->nom }}</td>
                <td>{{ $a->user?->nom }}</td>
                <td class="muted">{{ $a->commentaire ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="table-empty">Aucune activité enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
