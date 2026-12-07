@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Traçabilité</div>
        <h1>Journal d'audit — {{ $exploitation->nom }}</h1>
        <p class="muted">Historique des actions sensibles (stocks, récoltes, prévisions). Accès gestionnaire.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <form method="GET" class="grid" style="align-items:end;">
        <div class="form-row"><label>Action</label><input name="action" value="{{ request('action') }}" placeholder="ex: recolte.validation"></div>
        <div class="form-row"><label>Entité</label><input name="entite_type" value="{{ request('entite_type') }}" placeholder="ex: recolte"></div>
        <div class="form-row"><label>Utilisateur</label><input name="user" value="{{ request('user') }}" placeholder="Nom"></div>
        <div class="form-actions"><button class="btn" type="submit">Filtrer</button><a class="btn secondary" href="{{ route('audit.index', $exploitation) }}">Réinitialiser</a></div>
    </form>
</div>

<div class="card flush reveal delay-2">
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Entité</th><th>ID</th><th>IP</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                <td>{{ $log->user?->nom ?: 'Système' }}</td>
                <td><span class="badge info">{{ $log->action }}</span></td>
                <td class="muted">{{ class_basename($log->entite_type) }}</td>
                <td>{{ $log->entite_id }}</td>
                <td class="muted">{{ $log->ip_address ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="table-empty">Aucun événement d'audit pour ces filtres.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:16px 20px;">{{ $logs->links() }}</div>
</div>
@endsection
