@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Finances — {{ $exploitation->nom }}</h1>
        <p class="muted">Suivez les dépenses et recettes liées aux campagnes. Accès réservé aux gestionnaires.</p>
    </div>
</div>

<div class="stats-grid reveal delay-1" style="grid-template-columns:repeat(3,minmax(0,1fr));">
    <div class="stat-card"><span class="stat-label">Total recettes</span><div class="stat-value">{{ number_format($recettes, 0, ',', ' ') }} <span class="unit">Ar</span></div></div>
    <div class="stat-card"><span class="stat-label">Total dépenses</span><div class="stat-value">{{ number_format($depenses, 0, ',', ' ') }} <span class="unit">Ar</span></div></div>
    <div class="stat-card accent"><span class="stat-label">Marge</span><div class="stat-value">{{ number_format($recettes - $depenses, 0, ',', ' ') }} <span class="unit">Ar</span></div></div>
</div>

<div class="card reveal delay-2">
    <div class="card-header"><div><h3>Nouvelle opération</h3><p class="card-sub">Recette ou dépense rattachée à une campagne (les consommations de stock sont suivies séparément).</p></div></div>
    <form method="POST" action="{{ route('finances.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Type</label><select name="type" required><option value="recette">Recette</option><option value="depense">Dépense</option></select></div>
            <div class="form-row"><label>Catégorie</label><input name="categorie" value="{{ old('categorie') }}" placeholder="Vente, transport, main d'œuvre..."></div>
            <div class="form-row"><label>Montant (Ar)</label><input type="number" step="0.01" min="0.01" name="montant" required></div>
            <div class="form-row"><label>Date</label><input type="date" name="date_operation" value="{{ old('date_operation', date('Y-m-d')) }}" required></div>
        </div>
        <div class="form-row"><label>Description</label><input name="description" value="{{ old('description') }}" placeholder="Optionnel"></div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer l'opération</button></div>
    </form>
</div>

<div class="card flush reveal delay-3">
    <div class="card-header"><div><h3>Opérations</h3></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Catégorie, description..."></div>
        <div class="form-row"><label>Type</label><select name="type"><option value="">Tous</option><option value="recette" @selected(request('type')==='recette')>Recette</option><option value="depense" @selected(request('type')==='depense')>Dépense</option></select></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="date_operation" @selected(request('sort','date_operation')==='date_operation')>Date</option><option value="montant" @selected(request('sort')==='montant')>Montant</option><option value="type" @selected(request('sort')==='type')>Type</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('finances.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Type</th><th>Catégorie</th><th>Montant</th><th>Description</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($operations as $o)
            <tr>
                <td>{{ $o->date_operation?->format('d/m/Y') }}</td>
                <td>{{ $o->campagne?->nom }}</td>
                <td><span class="badge {{ $o->type === 'recette' ? 'ok' : 'warn' }}">{{ $o->type }}</span></td>
                <td>{{ $o->categorie ?: '—' }}</td>
                <td><strong>{{ number_format((float)$o->montant, 0, ',', ' ') }} Ar</strong></td>
                <td class="muted">{{ $o->description ?: '—' }}</td>
                <td>
                    @if(auth()->user()->estGestionnaire($exploitation->id) || auth()->user()->is_platform_admin)
                    <details><summary>Modifier</summary>
                        <form method="POST" action="{{ route('finances.update', [$exploitation,$o]) }}">@csrf
                            <div class="grid">
                                <div class="form-row"><label>Type</label><select name="type"><option value="recette" @selected(($o->type?->value ?? $o->type)==='recette')>Recette</option><option value="depense" @selected(($o->type?->value ?? $o->type)==='depense')>Dépense</option></select></div>
                                <div class="form-row"><label>Montant (Ar)</label><input type="number" step="0.01" min="0.01" name="montant" value="{{ $o->montant }}" required></div>
                                <div class="form-row"><label>Date</label><input type="date" name="date_operation" value="{{ optional($o->date_operation)->format('Y-m-d') }}" required></div>
                                <div class="form-row"><label>Catégorie</label><input name="categorie" value="{{ $o->categorie }}"></div>
                                <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">—</option>@foreach($campagnes as $c)<option value="{{ $c->id }}" @selected($o->campagne_id==$c->id)>{{ $c->nom }}</option>@endforeach</select></div>
                            </div>
                            <div class="form-row"><label>Description</label><input name="description" value="{{ $o->description }}"></div>
                            <div class="form-actions"><button class="btn sm secondary" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                    @else <span class="muted">—</span> @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="table-empty">Aucune opération financière enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
