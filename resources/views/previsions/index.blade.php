@extends('layouts.app')
@section('content')
<div class="card"><h2>Prévisions de récolte — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card"><h3>Nouvelle prévision (versionnée)</h3>
<form method="POST" action="{{ route('previsions.store',$exploitation) }}">@csrf
  <label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
  <label>Quantité prévue</label><input type="number" step="0.001" min="0.001" name="quantite_prevue" required>
  <label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }}</option>@endforeach</select>
  <label>Date de récolte prévue</label><input type="date" name="date_recolte_prevue" value="{{ date('Y-m-d') }}" required>
  <button class="btn">Enregistrer</button>
</form></div>
<div class="card"><h3>Historique des prévisions</h3>
<table><tr><th>Date prévue</th><th>Campagne</th><th>Version</th><th>Quantité</th><th>Auteur</th></tr>
@forelse($previsions as $p)
<tr><td>{{ $p->date_recolte_prevue?->format('d/m/Y') }}</td><td>{{ $p->campagne?->nom }}</td><td>v{{ $p->numero_version }}</td><td>{{ $p->quantite_prevue }} {{ $p->unite?->symbole }}</td><td>{{ $p->user?->name }}</td></tr>
@empty<tr><td colspan="5">Aucune prévision.</td></tr>@endforelse
</table></div>
@endsection
