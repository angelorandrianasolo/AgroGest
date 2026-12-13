@extends('layouts.app')
@section('title', 'Tableau de bord — AgroGest')
@push('head')
<style>
    .dash-hero{
        position:relative; overflow:hidden; border-radius:20px; padding:26px 28px; margin-bottom:22px;
        color:#f4f6ee; border:1px solid rgba(255,255,255,.08);
        background:
            radial-gradient(700px 320px at 88% -20%, rgba(215,160,58,.38), transparent 60%),
            radial-gradient(600px 340px at 4% 120%, rgba(46,119,87,.55), transparent 62%),
            linear-gradient(135deg,#173f2e 0%, #123124 58%, #0d271c 100%);
        box-shadow:var(--shadow-lg);
    }
    .dash-hero::after{
        content:""; position:absolute; inset:0; pointer-events:none; opacity:.5;
        background-image:radial-gradient(rgba(255,255,255,.12) .6px, transparent .6px);
        background-size:20px 20px; mask-image:linear-gradient(90deg, transparent, rgba(0,0,0,.6));
    }
    .dash-hero > *{position:relative; z-index:1}
    .dash-hero .dash-date{display:inline-flex; align-items:center; gap:7px; font-size:.7rem; font-weight:700; letter-spacing:.13em; text-transform:uppercase; color:rgba(244,246,238,.62); margin-bottom:9px}
    .dash-hero h1{color:#fbfaf4; font-size:clamp(1.75rem,3vw,2.5rem); margin-bottom:6px}
    .dash-hero p{color:rgba(244,246,238,.78); margin:0; max-width:620px; font-size:.9rem}
    .dash-hero-actions{display:flex; gap:9px; flex-wrap:wrap; margin-top:18px}
    .dash-hero .btn.secondary{background:rgba(255,255,255,.1); border-color:rgba(255,255,255,.2); color:#fff}
    .dash-hero .btn.secondary:hover{background:rgba(255,255,255,.18); color:#fff}
    .dash-hero .btn.gold{color:#2a2410}
    .dash-hero-badge{position:absolute; right:26px; top:24px; z-index:1; display:flex; align-items:center; gap:8px; font-size:.7rem; font-weight:600; color:rgba(255,255,255,.8); border:1px solid rgba(255,255,255,.16); background:rgba(255,255,255,.08); border-radius:999px; padding:6px 11px; backdrop-filter:blur(6px)}
    .dash-hero-badge .live-dot{width:7px; height:7px; border-radius:50%; background:#7bd6a6; animation:pulseDot 2.2s infinite}

    .dash-grid{display:grid; grid-template-columns:minmax(0,1.55fr) minmax(280px,.85fr); gap:20px; align-items:start}
    .dash-col{display:flex; flex-direction:column; gap:20px; min-width:0}
    .dash-col .card{margin-bottom:0}

    .chart{display:flex; align-items:flex-end; gap:12px; height:190px; padding:10px 4px 0}
    .chart-col{flex:1; display:flex; flex-direction:column; align-items:center; gap:7px; height:100%; min-width:0}
    .chart-track{position:relative; flex:1; width:100%; display:flex; align-items:flex-end; border-radius:8px; background:linear-gradient(180deg,var(--paper-2),transparent); border:1px solid var(--line-2); overflow:hidden}
    .chart-fill{width:100%; border-radius:7px 7px 0 0; background:linear-gradient(180deg, #3f8a67, #1f513c); box-shadow:inset 0 1px 0 rgba(255,255,255,.2); transition:height .8s var(--ease); min-height:0}
    .chart-fill.gold{background:linear-gradient(180deg,#e8bb62,#c98f2a)}
    .chart-label{font-size:.68rem; font-weight:600; color:var(--muted); white-space:nowrap}
    .chart-value{font-size:.68rem; font-weight:700; color:var(--ink-2)}
    .chart-legend{display:flex; gap:16px; flex-wrap:wrap; margin-top:14px; font-size:.72rem; color:var(--muted)}
    .chart-legend span{display:inline-flex; align-items:center; gap:6px}
    .chart-legend i{width:8px; height:8px; border-radius:2px; display:inline-block; background:var(--forest-3)}
    .chart-legend i.gold{background:var(--gold)}

    .progress{height:8px; border-radius:99px; background:var(--paper-3); overflow:hidden; border:1px solid var(--line-2)}
    .progress > span{display:block; height:100%; border-radius:99px; background:linear-gradient(90deg,var(--forest-3),#57a37c); transition:width .8s var(--ease)}
    .progress.gold > span{background:linear-gradient(90deg,var(--gold-2),var(--gold))}
    .progress.danger > span{background:linear-gradient(90deg,var(--danger),#d77a73)}

    .mini-list{display:flex; flex-direction:column; gap:2px}
    .mini-row{display:flex; align-items:center; gap:11px; padding:9px 8px; border-radius:9px; color:inherit; text-decoration:none; transition:background .15s}
    .mini-row:hover{background:var(--paper-3); text-decoration:none}
    .mini-row + .mini-row{border-top:1px solid var(--line-2)}
    .mini-icon{width:32px; height:32px; flex:0 0 auto; border-radius:9px; display:grid; place-items:center; background:var(--forest-soft); color:var(--forest-3)}
    .mini-icon.gold{background:var(--gold-soft); color:var(--gold-2)}
    .mini-icon.clay{background:var(--clay-soft); color:var(--clay)}
    .mini-icon svg{width:16px; height:16px}
    .mini-main{min-width:0; flex:1}
    .mini-main strong{display:block; font-size:.81rem; font-weight:600; color:var(--ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
    .mini-main span{display:block; font-size:.69rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
    .mini-tail{font-size:.7rem; font-weight:700; color:var(--muted); white-space:nowrap}
    .mini-tail.bad{color:var(--danger)}

    .explo-grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(235px,1fr)); gap:14px}
    .explo-card{display:block; border:1px solid var(--line); border-radius:13px; padding:15px 16px; background:var(--paper-2); color:inherit; text-decoration:none; transition:.2s var(--ease)}
    .explo-card:hover{border-color:color-mix(in srgb,var(--forest-3) 30%,var(--line)); background:var(--paper); transform:translateY(-2px); box-shadow:var(--shadow); text-decoration:none}
    .explo-card-head{display:flex; align-items:flex-start; justify-content:space-between; gap:8px; margin-bottom:10px}
    .explo-card h4{font-family:var(--font-body); font-size:.86rem; font-weight:700; margin:0; color:var(--ink)}
    .explo-card .loc{font-size:.7rem; color:var(--muted); margin-top:2px}
    .explo-metrics{display:grid; grid-template-columns:repeat(3,1fr); gap:6px; margin-top:10px; padding-top:10px; border-top:1px solid var(--line-2)}
    .explo-metric{text-align:center}
    .explo-metric b{display:block; font-size:.92rem; font-family:var(--font-display); color:var(--ink)}
    .explo-metric span{display:block; font-size:.6rem; text-transform:uppercase; letter-spacing:.06em; color:var(--muted)}

    .stat-progress{display:flex; align-items:center; gap:10px; margin-top:8px}
    .stat-progress .progress{flex:1}

    .quick-grid{display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px}
    .quick-link{display:flex; align-items:center; gap:9px; padding:11px 12px; border:1px solid var(--line); border-radius:10px; background:var(--paper-2); color:var(--ink-2); font-size:.78rem; font-weight:600; text-decoration:none; transition:.18s var(--ease)}
    .quick-link:hover{background:var(--paper-3); border-color:color-mix(in srgb,var(--forest-3) 28%,var(--line)); color:var(--ink); text-decoration:none; transform:translateY(-1px)}
    .quick-link svg{width:16px; height:16px; color:var(--forest-3); flex:0 0 auto}
    .card-link{font-size:.74rem; font-weight:700; color:var(--forest-3); white-space:nowrap}
    .card-link:hover{text-decoration:none; color:var(--forest-2)}
    .dash-section-title{display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px}
    .dash-section-title h3{margin:0}
    .dash-section-title .card-sub{margin-top:1px}
    @media(max-width:1100px){.dash-grid{grid-template-columns:1fr}}
    @media(max-width:620px){.dash-hero{padding:20px 17px}.dash-hero-badge{display:none}.quick-grid{grid-template-columns:1fr}.chart{height:150px; gap:7px}.chart-value{display:none}}
</style>
@endpush

@section('content')
@php
    $user = auth()->user();
    $prenom = explode(' ', trim($user->nom))[0] ?? 'vous';
    $exploitationCourante = $exploitationsResume->first()['modele'] ?? null;
    $taux = (float) ($stats['taux_validation_recoltes'] ?? 0);
    $maxRecolte = max(1, (float) $recoltesParMois->max('valeur'));
    $fmt = fn ($v, $dec = 0) => number_format((float) $v, $dec, ',', ' ');
@endphp

<section class="dash-hero reveal">
    @if($stats['alertes_stock'] ?? 0)
        <span class="dash-hero-badge"><span class="live-dot"></span> {{ $stats['alertes_stock'] }} alerte{{ $stats['alertes_stock'] > 1 ? 's' : '' }} stock</span>
    @else
        <span class="dash-hero-badge"><span class="live-dot"></span> Situation stable</span>
    @endif
    <div class="dash-date">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
        {{ now()->translatedFormat('l d F Y') }}
    </div>
    <h1>Bonjour {{ $prenom }}, voici votre exploitation.</h1>
    <p>Vue consolidée des parcelles, campagnes et récoltes. Les indicateurs financiers restent réservés aux gestionnaires.</p>
    <div class="dash-hero-actions">
        <a class="btn gold" href="{{ route('recherche.index') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            Rechercher
        </a>
        @if($exploitationCourante)
            <a class="btn secondary" href="{{ route('campagnes.index', $exploitationCourante) }}">Campagnes</a>
            <a class="btn secondary" href="{{ route('recoltes.index', $exploitationCourante) }}">Récoltes</a>
            <a class="btn secondary" href="{{ route('stocks.index', $exploitationCourante) }}">Stocks</a>
        @else
            <a class="btn secondary" href="{{ route('exploitations.create') }}">Créer une exploitation</a>
        @endif
    </div>
</section>

<div class="stats-grid reveal delay-1">
    <div class="stat-card accent">
        <span class="stat-icon">{!! '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M15 10h.01"/></svg>' !!}</span>
        <span class="stat-label">Exploitations</span>
        <div class="stat-value" data-counter="{{ $stats['exploitations'] ?? 0 }}">0</div>
        <span class="stat-trend">Espace de travail</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon">{!! '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 18 3 21V6l6-3 6 3 6-3v15l-6 3-6-3Z"/><path d="M9 3v15M15 6v15"/></svg>' !!}</span>
        <span class="stat-label">Parcelles</span>
        <div class="stat-value" data-counter="{{ $stats['parcelles'] ?? 0 }}">0</div>
        <span class="stat-trend">Unités de production</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon gold">{!! '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 20h10"/><path d="M12 20v-8"/><path d="M12 12c-2.5 0-5-2-5.5-5.5C10 6.5 12 8 12 12Z"/><path d="M12 12c2.8 0 5.8-2.2 6.5-6.2C14.5 5.2 12 7.8 12 12Z"/></svg>' !!}</span>
        <span class="stat-label">Campagnes actives</span>
        <div class="stat-value" data-counter="{{ $stats['campagnes_actives'] ?? 0 }}">0</div>
        <span class="stat-trend">{{ $stats['cultures_uniques_en_cours'] ?? 0 }} culture(s) en cours</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon clay">{!! '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>' !!}</span>
        <span class="stat-label">Récoltes en attente</span>
        <div class="stat-value" data-counter="{{ $stats['recoltes_en_attente'] ?? 0 }}">0</div>
        <span class="stat-trend {{ ($stats['recoltes_en_attente'] ?? 0) ? 'down' : '' }}">{{ ($stats['recoltes_en_attente'] ?? 0) ? 'À valider' : 'Tout est traité' }}</span>
    </div>
    <div class="stat-card">
        <span class="stat-icon {{ ($stats['alertes_stock'] ?? 0) ? 'clay' : '' }}">{!! '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10.3 3.9 2.3 18a2 2 0 0 0 1.7 3h16a2 2 0 0 0 1.7-3l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>' !!}</span>
        <span class="stat-label">Alertes stock</span>
        <div class="stat-value" data-counter="{{ $stats['alertes_stock'] ?? 0 }}">0</div>
        <span class="stat-trend {{ ($stats['alertes_stock'] ?? 0) ? 'down' : '' }}">{{ $stats['stocks_total'] ?? 0 }} référence(s) suivie(s)</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Taux de validation</span>
        <div class="stat-value">{{ number_format($taux, 1, ',', ' ') }}<span class="unit">%</span></div>
        <div class="stat-progress">
            <div class="progress {{ $taux >= 70 ? '' : ($taux >= 40 ? 'gold' : 'danger') }}"><span style="width: {{ min(100, max(0, $taux)) }}%"></span></div>
        </div>
    </div>
</div>

@if($peutVoirFinances)
<div class="stats-grid reveal delay-2" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-top:-6px;">
    <div class="stat-card">
        <span class="stat-label">Recettes</span>
        <div class="stat-value" style="font-size:1.6rem">{{ $fmt($stats['recettes'] ?? 0) }} <span class="unit">Ar</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Dépenses</span>
        <div class="stat-value" style="font-size:1.6rem">{{ $fmt($stats['depenses'] ?? 0) }} <span class="unit">Ar</span></div>
    </div>
    <div class="stat-card accent">
        <span class="stat-label">Marge</span>
        <div class="stat-value" style="font-size:1.6rem">{{ $fmt($stats['marge'] ?? 0) }} <span class="unit">Ar</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-label">Quantité validée</span>
        <div class="stat-value" style="font-size:1.6rem">{{ $fmt($stats['quantite_recoltee_validee'] ?? 0, 1) }}</div>
    </div>
</div>
@endif

<div class="dash-grid">
    <div class="dash-col">
        <div class="card reveal delay-2">
            <div class="dash-section-title">
                <div>
                    <h3>Production validée</h3>
                    <p class="card-sub">Quantités récoltées et validées sur les 6 derniers mois.</p>
                </div>
                <span class="count-pill">Cumul {{ $fmt($recoltesParMois->sum('valeur'), 1) }}</span>
            </div>
            <div class="chart" role="img" aria-label="Histogramme des quantités validées par mois">
                @foreach($recoltesParMois as $point)
                    <div class="chart-col">
                        <span class="chart-value">{{ $point['valeur'] > 0 ? $fmt($point['valeur'], 0) : '' }}</span>
                        <div class="chart-track" title="{{ $point['label'] }} : {{ $fmt($point['valeur'], 1) }}">
                            <div class="chart-fill {{ $loop->last ? 'gold' : '' }}" style="height: {{ $point['valeur'] > 0 ? max(6, round(($point['valeur'] / $maxRecolte) * 100)) : 0 }}%"></div>
                        </div>
                        <span class="chart-label">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="chart-legend">
                <span><i></i> Récoltes validées</span>
                <span><i class="gold"></i> Mois en cours</span>
            </div>
        </div>

        <div class="card reveal delay-3">
            <div class="dash-section-title">
                <div>
                    <h3>Mes exploitations</h3>
                    <p class="card-sub">Accès direct aux modules de chaque site.</p>
                </div>
                <a class="card-link" href="{{ route('exploitations.index') }}">Tout voir →</a>
            </div>
            <div class="explo-grid">
                @forelse($exploitationsResume as $resume)
                    @php $ex = $resume['modele']; @endphp
                    <a class="explo-card" href="{{ route('exploitations.show', $ex) }}">
                        <div class="explo-card-head">
                            <div style="min-width:0">
                                <h4>{{ $ex->nom }}</h4>
                                <div class="loc">{{ $ex->localisation }}</div>
                            </div>
                            <span class="badge {{ $ex->statut }}">{{ $ex->statut }}</span>
                        </div>
                        <div class="explo-metrics">
                            <div class="explo-metric"><b>{{ $resume['parcelles'] }}</b><span>Parcelles</span></div>
                            <div class="explo-metric"><b>{{ $resume['campagnes'] }}</b><span>Actives</span></div>
                            <div class="explo-metric"><b>{{ $resume['recoltes'] }}</b><span>Récoltes</span></div>
                        </div>
                    </a>
                @empty
                    <div class="empty-state" style="grid-column:1/-1">
                        <strong>Aucune exploitation</strong>
                        Créez votre première exploitation pour démarrer le suivi.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card flush reveal delay-3">
            <div class="card-header">
                <div>
                    <h3>Activités récentes</h3>
                    <p class="card-sub">Dernières opérations enregistrées sur le terrain.</p>
                </div>
                @if($exploitationCourante)
                    <a class="card-link" href="{{ route('activites.index', $exploitationCourante) }}">Ouvrir →</a>
                @endif
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Type</th><th>Campagne</th><th>Utilisateur</th></tr></thead>
                    <tbody>
                    @forelse($activitesRecentes ?? [] as $a)
                        <tr>
                            <td>{{ $a['date'] }}</td>
                            <td><span class="badge info">{{ $a['type'] }}</span></td>
                            <td>{{ $a['campagne'] ?? '—' }}</td>
                            <td>{{ $a['user'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="table-empty">Aucune activité enregistrée pour le moment.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dash-col">
        <div class="card reveal delay-2">
            <div class="dash-section-title">
                <div>
                    <h3>Cette semaine</h3>
                    <p class="card-sub">Tâches culturales à venir (7 jours).</p>
                </div>
                @if($exploitationCourante)
                    <a class="card-link" href="{{ route('taches.index', $exploitationCourante) }}">Agenda →</a>
                @endif
            </div>
            <div class="mini-list">
                @forelse($tachesUrgentes as $tache)
                    <div class="mini-row">
                        <span class="mini-icon {{ $tache->priorite === 'haute' ? 'clay' : 'gold' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m20 6-11 11-5-5"/></svg>
                        </span>
                        <span class="mini-main">
                            <strong>{{ $tache->titre }}</strong>
                            <span>{{ $tache->date_prevue?->translatedFormat('d M') }} · {{ $tache->parcelle?->nom ?? $tache->campagne?->nom ?? 'Exploitation' }}</span>
                        </span>
                        <span class="badge {{ $tache->priorite }}">{{ $tache->priorite }}</span>
                    </div>
                @empty
                    <div class="empty-state" style="padding:18px 6px">
                        <strong>Aucune tâche à venir</strong>
                        Le planning est dégagé pour les 7 prochains jours.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card reveal delay-3">
            <div class="dash-section-title">
                <div>
                    <h3>Stocks sous seuil</h3>
                    <p class="card-sub">Références à réapprovisionner.</p>
                </div>
            </div>
            <div class="mini-list">
                @forelse($stocksCritiquesListe as $stock)
                    <div class="mini-row">
                        <span class="mini-icon clay">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10.3 3.9 2.3 18a2 2 0 0 0 1.7 3h16a2 2 0 0 0 1.7-3l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
                        </span>
                        <span class="mini-main">
                            <strong>{{ $stock->intrant?->nom ?? 'Intrant' }}</strong>
                            <span>{{ $stock->exploitation?->nom }}</span>
                        </span>
                        <span class="mini-tail bad">{{ rtrim(rtrim(number_format((float) $stock->quantite_disponible, 2, ',', ' '), '0'), ',') }} / {{ rtrim(rtrim(number_format((float) $stock->seuil_alerte, 2, ',', ' '), '0'), ',') }}</span>
                    </div>
                @empty
                    <div class="empty-state" style="padding:18px 6px">
                        <strong>Aucun stock critique</strong>
                        Tous les seuils d’alerte sont respectés.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card reveal delay-3">
            <div class="dash-section-title"><div><h3>Accès rapides</h3></div></div>
            <div class="quick-grid">
                @if($exploitationCourante)
                    <a class="quick-link" href="{{ route('stocks.index', $exploitationCourante) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-8h10v8"/></svg> Stocks
                    </a>
                    <a class="quick-link" href="{{ route('traitements.index', $exploitationCourante) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6"/><path d="M10 3v6l-5.5 9.2A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.8L14 9V3"/><path d="M8 15h8"/></svg> DAR
                    </a>
                    <a class="quick-link" href="{{ route('ventes.index', $exploitationCourante) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg> Ventes
                    </a>
                    <a class="quick-link" href="{{ route('rapports.index', $exploitationCourante) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/></svg> Rapports
                    </a>
                @endif
                <a class="quick-link" href="{{ route('notifications.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg> Notifications
                </a>
                <a class="quick-link" href="{{ route('cultures.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg> Cultures
                </a>
            </div>
        </div>

        @if($topCultures->isNotEmpty())
        <div class="card reveal delay-4">
            <div class="dash-section-title"><div><h3>Répartition des campagnes</h3></div></div>
            @foreach($topCultures as $culture)
                <div style="margin-bottom:11px">
                    <div style="display:flex;justify-content:space-between;gap:8px;font-size:.76rem;margin-bottom:4px">
                        <span style="font-weight:600">{{ $culture['nom'] }}</span>
                        <span class="muted">{{ $culture['total'] }}</span>
                    </div>
                    <div class="progress"><span style="width: {{ $topCultures->max('total') > 0 ? round(($culture['total'] / $topCultures->max('total')) * 100) : 0 }}%"></span></div>
                </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
