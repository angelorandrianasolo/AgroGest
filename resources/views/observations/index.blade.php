@extends('layouts.app')
@section('content')
<div class="card"><h2>Observations — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card"><h3>Nouvelle observation</h3>
<form method="POST" action="{{ route('observations.store',$exploitation) }}">@csrf
  <label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
  <label>Date</label><input type="date" name="date_observation" value="{{ date('Y-m-d') }}" required>
  <label>Gravité</label><select name="gravite"><option value="">-</option><option value="faible">Faible</option><option value="moyenne">Moyenne</option><option value="elevee">Élevée</option></select>
  <label>Description</label><textarea name="description" required></textarea>
  <button class="btn">Enregistrer</button>
</form></div>
<div class="card"><h3>Historique</h3>
<table><tr><th>Date</th><th>Campagne</th><th>Gravité</th><th>Description</th><th>Auteur</th></tr>
@forelse($observations as $o)
<tr><td>{{ $o->date_observation?->format('d/m/Y') }}</td><td>{{ $o->campagne?->nom }}</td><td>{{ $o->gravite }}</td><td>{{ $o->description }}</td><td>{{ $o->user?->name }}</td></tr>
@empty<tr><td colspan="5">Aucune observation.</td></tr>@endforelse
</table></div>
@endsection
