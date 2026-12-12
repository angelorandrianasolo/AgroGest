@extends('layouts.app')
@section('content')
<div class="page-head"><div>
  <div class="page-kicker">Planning</div><h1>Calendrier des tâches — {{ $exploitation->nom }}</h1>
  <p class="muted">Vue planning par date (30 prochains jours) pour les tâches planifiées/en cours.</p>
</div><a class="btn secondary" href="{{ route('taches.index',$exploitation) }}">Retour liste</a></div>
<div class="card">
  @forelse($groupes as $date => $items)
    <div style="padding:12px 0;border-bottom:1px solid var(--line);">
      <div style="font-weight:700;margin-bottom:8px;">{{ \Carbon\Carbon::parse($date)->translatedFormat('l d/m/Y') }}</div>
      <table><thead><tr><th>Tâche</th><th>Type</th><th>Parcelle</th><th>Responsable</th><th>Priorité</th><th>Statut</th><th>Rappel</th></tr></thead><tbody>
        @foreach($items as $t)
          <tr>
            <td>{{ $t->titre }}</td><td><span class="badge">{{ $t->type }}</span></td><td>{{ $t->parcelle?->nom ?: '-' }}</td>
            <td>{{ $t->responsable?->name ?: '-' }}</td><td>{{ $t->priorite }}</td><td><span class="badge">{{ $t->statut }}</span></td>
            <td>{{ $t->rappel_le?->format('d/m') ?: '-' }}</td>
          </tr>
        @endforeach
      </tbody></table>
    </div>
  @empty
    <p class="muted">Aucune tâche planifiée sur les 30 prochains jours.</p>
  @endforelse
</div>
@endsection
