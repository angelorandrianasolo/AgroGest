@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Campagnes — {{ $exploitation->nom }}</h1>
        <p class="muted">Planifiez les cycles de culture et suivez leur statut en temps réel.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle campagne</h3><p class="card-sub">Une seule campagne <strong>en cours</strong> est autorisée par parcelle.</p></div></div>
    <form method="POST" action="{{ route('campagnes.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Parcelle</label><select name="parcelle_id" required>@foreach($parcelles as $p)<option value="{{ $p->id }}" @selected(old('parcelle_id')==$p->id)>{{ $p->nom }} ({{ $p->code }})</option>@endforeach</select></div>
            <div class="form-row"><label>Culture</label><select name="culture_id" required>@foreach($cultures as $c)<option value="{{ $c->id }}" @selected(old('culture_id')==$c->id)>{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Variété (catalogue)</label><select name="variete_id"><option value="">— Saisie libre —</option>@foreach(($varietes ?? collect()) as $v)<option value="{{ $v->id }}" @selected((string)old('variete_id')===(string)$v->id)>{{ $v->nom }} ({{ $v->culture?->nom }})</option>@endforeach</select></div>
            <div class="form-row"><label>Nom de la campagne</label><input name="nom" value="{{ old('nom') }}" required placeholder="Ex. Tomate saison 2026"></div>
            <div class="form-row"><label>Variété (libre / précision)</label><input name="variete" value="{{ old('variete') }}" placeholder="Optionnel"></div>
            <div class="form-row"><label>Date début prévue</label><input type="date" name="date_debut_prevue" value="{{ old('date_debut_prevue') }}" required></div>
            <div class="form-row"><label>Date fin prévue</label><input type="date" name="date_fin_prevue" value="{{ old('date_fin_prevue') }}"></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Créer la campagne</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Campagnes</h3><p class="card-sub">Démarrez ou terminez une campagne en respectant les règles métier.</p></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Nom campagne..."></div>
        <div class="form-row"><label>Statut</label><select name="statut"><option value="">Tous</option>@foreach(['planifiee','en_cours','terminee','archivee'] as $st)<option value="{{ $st }}" @selected(request('statut')===$st)>{{ str_replace('_',' ',$st) }}</option>@endforeach</select></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="created_at" @selected(request('sort')==='created_at')>Récent</option><option value="nom" @selected(request('sort')==='nom')>Nom</option><option value="date_debut_prevue" @selected(request('sort')==='date_debut_prevue')>Date début</option><option value="statut" @selected(request('sort')==='statut')>Statut</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('campagnes.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Parcelle</th><th>Culture</th><th>Début prévu</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($campagnes as $c)
            @php $statut = $c->statut?->value ?? $c->statut; @endphp
            <tr>
                <td><strong>{{ $c->nom }}</strong>@if($c->variete)<div class="muted" style="font-size:.8rem">{{ $c->variete }}</div>@endif</td>
                <td>{{ $c->parcelle?->nom }}</td>
                <td>{{ $c->culture?->nom }}</td>
                <td>{{ $c->date_debut_prevue?->format('d/m/Y') }}</td>
                <td><span class="badge {{ $statut }}">{{ str_replace('_',' ', $statut) }}</span></td>
                <td class="actions-cell" style="flex-direction:column;align-items:flex-start;">
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    @if($statut === 'planifiee')
                        <form method="POST" action="{{ route('campagnes.demarrer', [$exploitation, $c]) }}" class="inline-form">@csrf <button class="btn sm" type="submit">Démarrer</button></form>
                    @elseif($statut === 'en_cours')
                        <form method="POST" action="{{ route('campagnes.terminer', [$exploitation, $c]) }}" class="inline-form">@csrf <button class="btn secondary sm" type="submit">Terminer</button></form>
                    @endif
                    </div>
                    @if(auth()->user()->estGestionnaire($exploitation->id) || auth()->user()->is_platform_admin)
                    <details style="margin-top:6px;"><summary>Modifier</summary>
                        <form method="POST" action="{{ route('campagnes.update', [$exploitation,$c]) }}">@csrf
                            <div class="form-row"><label>Nom</label><input name="nom" value="{{ $c->nom }}" required></div>
                            <div class="form-row"><label>Variété (catalogue)</label><select name="variete_id"><option value="">—</option>@foreach(($varietes ?? collect()) as $v)<option value="{{ $v->id }}" @selected((string)$c->variete_id===(string)$v->id)>{{ $v->nom }}</option>@endforeach</select></div>
                            <div class="form-row"><label>Variété (libre)</label><input name="variete" value="{{ $c->variete }}"></div>
                            <div class="form-row"><label>Début prévu</label><input type="date" name="date_debut_prevue" value="{{ optional($c->date_debut_prevue)->format('Y-m-d') }}" required></div>
                            <div class="form-row"><label>Fin prévue</label><input type="date" name="date_fin_prevue" value="{{ optional($c->date_fin_prevue)->format('Y-m-d') }}"></div>
                            <div class="form-row"><label>Superficie (ha)</label><input type="number" step="0.01" min="0" name="superficie_cultivee" value="{{ $c->superficie_cultivee }}"></div>
                            <div class="form-actions"><button class="btn sm secondary" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="table-empty">Aucune campagne. Créez une campagne pour une parcelle active.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
