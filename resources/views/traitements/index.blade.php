@extends('layouts.app')
@section('content')
<div class="card"><h2>Traitements phytosanitaires — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card"><h3>Enregistrer un traitement</h3>
<form method="POST" action="{{ route('traitements.store',$exploitation) }}" enctype="multipart/form-data">@csrf
  <label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
  <label>Intrant phytosanitaire</label><select name="intrant_id" required>@foreach($intrants as $i)<option value="{{ $i->id }}">{{ $i->nom }} (DAR {{ $i->delai_avant_recolte_jours ?? 0 }} j)</option>@endforeach</select>
  <label>Quantité appliquée</label><input type="number" step="0.001" min="0.001" name="quantite_appliquee" required>
  <label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }}</option>@endforeach</select>
  <label>Date traitement</label><input type="date" name="date_traitement" value="{{ date('Y-m-d') }}" required>
  <label>Photo preuve (optionnel)</label><input type="file" name="photo_preuve" accept="image/*">
  <button class="btn">Enregistrer</button>
</form></div>
<div class="card"><h3>Historique</h3>
<table><tr><th>Date</th><th>Campagne</th><th>Produit (snapshot)</th><th>Qté</th><th>DAR (j)</th><th>Récolte autorisée</th><th>Auteur</th></tr>
@forelse($traitements as $t)
<tr><td>{{ $t->date_traitement?->format('d/m/Y') }}</td><td>{{ $t->campagne?->nom }}</td><td>{{ $t->produit_snapshot }}</td><td>{{ $t->quantite_appliquee }} {{ $t->unite?->symbole }}</td><td>{{ $t->dar_jours_snapshot }}</td><td><strong>{{ $t->date_recolte_autorisee?->format('d/m/Y') }}</strong></td><td>{{ $t->user?->name }}</td></tr>
@empty<tr><td colspan="7">Aucun traitement.</td></tr>@endforelse
</table></div>
@endsection
