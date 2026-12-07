@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Global</div>
        <h1>Recherche</h1>
        <p class="muted">Recherchez dans vos exploitations, parcelles, campagnes, intrants et récoltes.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <form method="GET" action="{{ route('recherche.index') }}" class="filters-bar">
        <div class="form-row" style="flex:1;"><label>Terme de recherche</label><input name="q" value="{{ $q }}" placeholder="Nom, code, variété, statut, quantité..." autofocus></div>
        <div class="form-actions"><button class="btn" type="submit">Rechercher</button></div>
    </form>
</div>

@if($q !== '')
<div class="grid-2 reveal delay-2">
    <div class="card">
        <div class="card-header"><h3>Exploitations</h3></div>
        @forelse($results['exploitations'] as $e)
            <div class="note" style="margin-bottom:8px;"><a href="{{ route('exploitations.show',$e) }}"><strong>{{ $e->nom }}</strong></a><div class="muted">{{ $e->localisation }}</div></div>
        @empty <p class="muted">Aucun résultat.</p> @endforelse
    </div>
    <div class="card">
        <div class="card-header"><h3>Parcelles</h3></div>
        @forelse($results['parcelles'] as $p)
            <div class="note" style="margin-bottom:8px;"><a href="{{ route('parcelles.index',$p->exploitation_id) }}"><strong>{{ $p->nom }}</strong> ({{ $p->code }})</a><div class="muted">{{ $p->exploitation?->nom }}</div></div>
        @empty <p class="muted">Aucun résultat.</p> @endforelse
    </div>
    <div class="card">
        <div class="card-header"><h3>Campagnes</h3></div>
        @forelse($results['campagnes'] as $c)
            <div class="note" style="margin-bottom:8px;"><a href="{{ route('campagnes.index',$c->exploitation_id) }}"><strong>{{ $c->nom }}</strong></a><div class="muted">{{ $c->exploitation?->nom }} — {{ $c->statut?->value ?? $c->statut }}</div></div>
        @empty <p class="muted">Aucun résultat.</p> @endforelse
    </div>
    <div class="card">
        <div class="card-header"><h3>Intrants</h3></div>
        @forelse($results['intrants'] as $i)
            <div class="note" style="margin-bottom:8px;"><a href="{{ route('stocks.index',$i->exploitation_id) }}"><strong>{{ $i->nom }}</strong></a><div class="muted">{{ $i->exploitation?->nom }} {{ $i->is_phytosanitaire ? '· Phyto' : '' }}</div></div>
        @empty <p class="muted">Aucun résultat.</p> @endforelse
    </div>
</div>
<div class="card reveal delay-3">
    <div class="card-header"><h3>Récoltes</h3></div>
    @forelse($results['recoltes'] as $r)
        <div class="note" style="margin-bottom:8px;"><a href="{{ route('recoltes.index',$r->exploitation_id) }}"><strong>{{ $r->campagne?->nom }}</strong> — {{ $r->quantite }}</a><div class="muted">{{ $r->exploitation?->nom }} · {{ $r->date_recolte?->format('d/m/Y') }} · <span class="badge {{ $r->statut?->value ?? $r->statut }}">{{ $r->statut?->value ?? $r->statut }}</span></div></div>
    @empty <p class="muted">Aucun résultat.</p> @endforelse
</div>
@endif
@endsection
