@extends('layouts.app')
@section('content')
<h1>Tableau de bord</h1>
<div class="grid">
    <div class="card"><strong>Exploitations</strong><div style="font-size:28px">{{ $stats['exploitations'] ?? 0 }}</div></div>
    <div class="card"><strong>Parcelles</strong><div style="font-size:28px">{{ $stats['parcelles'] ?? 0 }}</div></div>
    <div class="card"><strong>Campagnes actives</strong><div style="font-size:28px">{{ $stats['campagnes_actives'] ?? 0 }}</div></div>
    <div class="card"><strong>Récoltes en attente</strong><div style="font-size:28px">{{ $stats['recoltes_en_attente'] ?? 0 }}</div></div>
    <div class="card"><strong>Recettes</strong><div style="font-size:24px">{{ number_format($stats['recettes'] ?? 0, 0, ',', ' ') }} Ar</div></div>
    <div class="card"><strong>Dépenses</strong><div style="font-size:24px">{{ number_format($stats['depenses'] ?? 0, 0, ',', ' ') }} Ar</div></div>
    <div class="card"><strong>Marge</strong><div style="font-size:24px">{{ number_format($stats['marge'] ?? 0, 0, ',', ' ') }} Ar</div></div>
    <div class="card"><strong>Alertes stock</strong><div style="font-size:28px">{{ $stats['alertes_stock'] ?? 0 }}</div></div>
</div>
<div class="card">
    <h3>Activités récentes</h3>
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Campagne</th><th>Utilisateur</th></tr></thead>
        <tbody>
        @forelse($activitesRecentes ?? [] as $a)
            <tr><td>{{ $a->date_activite?->format('d/m/Y') }}</td><td>{{ $a->type }}</td><td>{{ $a->campagne?->nom }}</td><td>{{ $a->user?->nom }}</td></tr>
        @empty
            <tr><td colspan="4">Aucune activité.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="card">
    <h3>Récoltes à surveiller (DAR / validation)</h3>
    <table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Quantité</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse($recoltesRecentes ?? [] as $r)
            <tr><td>{{ $r->date_recolte?->format('d/m/Y') }}</td><td>{{ $r->campagne?->nom }}</td><td>{{ $r->quantite }}</td><td>{{ $r->statut?->value ?? $r->statut }}</td></tr>
        @empty
            <tr><td colspan="4">Aucune récolte.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
