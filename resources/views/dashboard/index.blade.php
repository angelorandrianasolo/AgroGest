@extends('layouts.app')
@section('content')
<div class="hero-banner reveal">
    <img src="https://images.unsplash.com/photo-1501004318641-b39e6451bec6?auto=format&fit=crop&w=1600&q=80" alt="Serre maraîchère avec plants verts" loading="eager">
    <div class="hero-content">
        <div class="page-kicker">Vue d'ensemble</div>
        <h1>Tableau de bord AgroGest</h1>
        <p>Suivez vos parcelles, campagnes, stocks et récoltes dans un espace clair, conçu pour la décision terrain.</p>
        <div class="hero-meta">
            <span class="hero-pill">Traçabilité DAR</span>
            <span class="hero-pill">Stocks & mouvements</span>
            <span class="hero-pill">Validation des récoltes</span>
        </div>
    </div>
</div>

<div class="stats-grid reveal delay-1">
    <div class="stat-card accent">
        <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 9l1-5h16l1 5"/><path d="M3 9v10h18V9"/><path d="M9 19v-6h6v6"/></svg></span>
        <span class="stat-label">Exploitations</span>
        <div class="stat-value">{{ $stats['exploitations'] ?? 0 }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 6h18M3 12h18M3 18h18"/><path d="M8 3v18"/></svg></span>
        <span class="stat-label">Unités de production (parcelles)</span>
        <div class="stat-value">{{ $stats['unites_production'] ?? ($stats['parcelles'] ?? 0) }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon gold" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v6"/><path d="M12 22v-6"/><path d="M4.93 4.93l4.24 4.24"/><path d="M14.83 14.83l4.24 4.24"/><path d="M2 12h6"/><path d="M16 12h6"/><path d="M4.93 19.07l4.24-4.24"/><path d="M14.83 9.17l4.24-4.24"/></svg></span>
        <span class="stat-label">Campagnes actives</span>
        <div class="stat-value">{{ $stats['campagnes_actives'] ?? 0 }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-icon clay" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 8v5l3 2"/><circle cx="12" cy="12" r="9"/></svg></span>
        <span class="stat-label">Récoltes en attente</span>
        <div class="stat-value">{{ $stats['recoltes_en_attente'] ?? 0 }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">État des stocks</span>
        <div class="stat-value">{{ $stats['stocks_total'] ?? 0 }} <span class="unit">réf.</span></div>
        <div class="muted" style="margin-top:6px;font-size:.82rem;">{{ $stats['stocks_critiques'] ?? 0 }} en alerte / seuil</div>
    </div>

    @if($peutVoirFinances ?? false)
        <div class="stat-card">
            <span class="stat-label">Recettes</span>
            <div class="stat-value">{{ number_format($stats['recettes'] ?? 0, 0, ',', ' ') }} <span class="unit">Ar</span></div>
        </div>
        <div class="stat-card">
            <span class="stat-label">Dépenses</span>
            <div class="stat-value">{{ number_format($stats['depenses'] ?? 0, 0, ',', ' ') }} <span class="unit">Ar</span></div>
        </div>
        <div class="stat-card accent">
            <span class="stat-label">Marge</span>
            <div class="stat-value">{{ number_format($stats['marge'] ?? 0, 0, ',', ' ') }} <span class="unit">Ar</span></div>
        </div>
    @else
        <div class="stat-card" style="grid-column: span 2;">
            <span class="stat-label">Finances</span>
            <div class="muted" style="margin-top:6px">Les indicateurs financiers sont réservés aux gestionnaires.</div>
        </div>
    @endif

    <div class="stat-card">
        <span class="stat-icon {{ ($stats['alertes_stock'] ?? 0) > 0 ? 'clay' : '' }}" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10.3 3.9l-8 14A2 2 0 004 21h16a2 2 0 001.7-3.1l-8-14a2 2 0 00-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></span>
        <span class="stat-label">Alertes stock</span>
        <div class="stat-value">{{ $stats['alertes_stock'] ?? 0 }}</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Qté récoltée validée (indicateur)</span>
        <div class="stat-value">{{ rtrim(rtrim(number_format((float)($stats['quantite_recoltee_validee'] ?? 0), 2, ',', ' '), '0'), ',') }}</div>
        <div class="muted" style="margin-top:6px;font-size:.82rem;">Total des récoltes validées</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Taux validation récoltes (indicateur)</span>
        <div class="stat-value">{{ number_format((float)($stats['taux_validation_recoltes'] ?? 0), 1, ',', ' ') }} <span class="unit">%</span></div>
        <div class="muted" style="margin-top:6px;font-size:.82rem;">Part des récoltes validées</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Taux conformité rotation</span>
        <div class="stat-value">{{ $stats['taux_conformite_rotation'] !== null ? number_format((float)($stats['taux_conformite_rotation']), 1, ',', ' ') : '—' }} <span class="unit">%</span></div>
        <div class="muted" style="margin-top:6px;font-size:.82rem;">Rotations respectant la règle précédente≠suivante</div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Cultures uniques en cours</span>
        <div class="stat-value">{{ $stats['cultures_uniques_en_cours'] ?? 0 }}</div>
        <div class="muted" style="margin-top:6px;font-size:.82rem;">Nombre de cultures différentes en production</div>
    </div>
</div>

<div class="grid-2 reveal delay-2">
    <div class="card flush">
        <div class="card-header">
            <div>
                <h3>Activités récentes</h3>
                <p class="card-sub">Dernières opérations enregistrées sur le terrain.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Campagne</th><th>Utilisateur</th></tr></thead>
                <tbody>
                @forelse($activitesRecentes ?? [] as $a)
                    <tr>
                        <td>{{ $a->date_activite?->format('d/m/Y') }}</td>
                        <td>{{ $a->type }}</td>
                        <td>{{ $a->campagne?->nom }}</td>
                        <td>{{ $a->user?->nom }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Aucune activité enregistrée pour le moment.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card flush">
        <div class="card-header">
            <div>
                <h3>Récoltes à surveiller</h3>
                <p class="card-sub">Déclarations récentes, contrôle DAR et validation.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Campagne</th><th>Quantité</th><th>Statut</th></tr></thead>
                <tbody>
                @forelse($recoltesRecentes ?? [] as $r)
                    @php $statut = $r->statut?->value ?? $r->statut; @endphp
                    <tr>
                        <td>{{ $r->date_recolte?->format('d/m/Y') }}</td>
                        <td>{{ $r->campagne?->nom }}</td>
                        <td>{{ rtrim(rtrim(number_format((float)$r->quantite, 2, ',', ' '), '0'), ',') }}</td>
                        <td><span class="badge {{ $statut }}">{{ str_replace('_', ' ', $statut) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Aucune récolte à afficher.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
