@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module personnel</div>
        <h1>Rapport de campagne — {{ $exploitation->nom }}</h1>
        <p class="muted">Synthèse opérationnelle et financière par campagne, avec export CSV (module personnel : aide à la décision).</p>
    </div>
</div>

<div class="card reveal delay-1">
    <form method="GET" class="grid" style="align-items:end;">
        <div class="form-row">
            <label>Campagne</label>
            <select name="campagne_id" required>
                <option value="">Choisir une campagne...</option>
                @foreach($campagnes as $c)
                    <option value="{{ $c->id }}" @selected(request('campagne_id')==$c->id)>{{ $c->nom }} — {{ $c->parcelle?->nom }} ({{ $c->culture?->nom }})</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Afficher le rapport</button>
            @if($selected)
                <a class="btn secondary" href="{{ route('rapports.export', [$exploitation, 'campagne_id' => $selected->id]) }}">Exporter CSV</a>
            @endif
        </div>
    </form>
    @if($selected)
    <form method="POST" action="{{ route('rapports.generer', $exploitation) }}" style="margin-top:10px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        @csrf
        <input type="hidden" name="campagne_id" value="{{ $selected->id }}">
        <button class="btn ghost" type="submit">Générer le résumé (queue)</button>
        <span class="muted" style="font-size:.82rem;">Produit un CSV dans le stockage et envoie une notification quand c’est prêt.</span>
    </form>
    @endif
</div>

@if($selected && $stats)
<div class="stats-grid reveal delay-2">
    <div class="stat-card"><span class="stat-label">Activités</span><div class="stat-value">{{ $stats['activites'] }}</div></div>
    <div class="stat-card"><span class="stat-label">Traitements</span><div class="stat-value">{{ $stats['traitements'] }}</div></div>
    <div class="stat-card"><span class="stat-label">Récoltes validées</span><div class="stat-value">{{ rtrim(rtrim(number_format($stats['recoltes_validees'],2,',',' '),'0'),',') }}</div></div>
    <div class="stat-card"><span class="stat-label">Récoltes en attente</span><div class="stat-value">{{ rtrim(rtrim(number_format($stats['recoltes_en_attente'],2,',',' '),'0'),',') }}</div></div>
    <div class="stat-card"><span class="stat-label">Recettes</span><div class="stat-value">{{ number_format($stats['recettes'],0,',',' ') }} <span class="unit">Ar</span></div></div>
    <div class="stat-card"><span class="stat-label">Dépenses</span><div class="stat-value">{{ number_format($stats['depenses'],0,',',' ') }} <span class="unit">Ar</span></div></div>
    <div class="stat-card accent"><span class="stat-label">Marge</span><div class="stat-value">{{ number_format($stats['marge'],0,',',' ') }} <span class="unit">Ar</span></div></div>
    <div class="stat-card"><span class="stat-label">Mouvements stock liés</span><div class="stat-value">{{ $stats['mouvements_stock'] }}</div></div>
</div>
<div class="card reveal delay-3">
    <h3>Campagne sélectionnée</h3>
    <div class="meta-list">
        <div class="meta-item"><span class="k">Nom</span><span class="v">{{ $selected->nom }}</span></div>
        <div class="meta-item"><span class="k">Parcelle</span><span class="v">{{ $selected->parcelle?->nom }}</span></div>
        <div class="meta-item"><span class="k">Culture</span><span class="v">{{ $selected->culture?->nom }}</span></div>
        <div class="meta-item"><span class="k">Statut</span><span class="v"><span class="badge {{ $selected->statut?->value ?? $selected->statut }}">{{ $selected->statut?->value ?? $selected->statut }}</span></span></div>
    </div>
</div>
@endif
@endsection
