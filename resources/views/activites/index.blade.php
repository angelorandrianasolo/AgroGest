@extends('layouts.app')
@section('content')
<div class="card"><h2>Activités — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card">
  <h3>Nouvelle activité</h3>
  <form method="POST" action="{{ route('activites.store',$exploitation) }}">@csrf
    <label>Campagne</label>
    <select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
    <label>Type</label><input name="type" required placeholder="semis, irrigation, sarclage...">
    <label>Date</label><input type="date" name="date_activite" value="{{ date('Y-m-d') }}" required>
    <label>Coût (optionnel)</label><input type="number" step="0.01" min="0" name="cout">
    <label>Description</label><textarea name="description"></textarea>
    <button class="btn">Enregistrer</button>
  </form>
</div>
<div class="card">
  <h3>Historique</h3>
  <table><tr><th>Date</th><th>Campagne</th><th>Type</th><th>Coût</th><th>Auteur</th></tr>
  @forelse($activites as $a)
    <tr><td>{{ $a->date_activite?->format('d/m/Y') }}</td><td>{{ $a->campagne?->nom }}</td><td>{{ $a->type }}</td><td>{{ $a->cout }}</td><td>{{ $a->user?->name }}</td></tr>
  @empty <tr><td colspan="5">Aucune activité.</td></tr>
  @endforelse
  </table>
</div>
@endsection
