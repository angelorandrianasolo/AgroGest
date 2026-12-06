@extends('layouts.app')
@section('content')
<div class="card"><h2>Finances — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card"><div class="grid"><div><strong>Recettes</strong><div>{{ number_format($recettes,2,',',' ') }} Ar</div></div><div><strong>Dépenses</strong><div>{{ number_format($depenses,2,',',' ') }} Ar</div></div><div><strong>Marge</strong><div>{{ number_format($recettes-$depenses,2,',',' ') }} Ar</div></div></div></div>
<div class="card"><h3>Nouvelle opération (gestionnaire)</h3>
<form method="POST" action="{{ route('finances.store',$exploitation) }}">@csrf
  <label>Type</label><select name="type"><option value="recette">Recette</option><option value="depense">Dépense</option></select>
  <label>Catégorie</label><input name="categorie" placeholder="intrants, vente, main d'oeuvre...">
  <label>Montant</label><input type="number" step="0.01" min="0.01" name="montant" required>
  <label>Date</label><input type="date" name="date_operation" value="{{ date('Y-m-d') }}" required>
  <label>Campagne (optionnel)</label><select name="campagne_id"><option value="">Aucune</option>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
  <label>Description</label><textarea name="description"></textarea>
  <button class="btn">Enregistrer</button>
</form></div>
<div class="card"><h3>Opérations</h3>
<table><tr><th>Date</th><th>Type</th><th>Catégorie</th><th>Montant</th><th>Campagne</th><th>Description</th></tr>
@forelse($operations as $o)
<tr><td>{{ $o->date_operation?->format('d/m/Y') }}</td><td>{{ $o->type->value ?? $o->type }}</td><td>{{ $o->categorie }}</td><td>{{ number_format($o->montant,2,',',' ') }}</td><td>{{ $o->campagne?->nom }}</td><td>{{ $o->description }}</td></tr>
@empty<tr><td colspan="6">Aucune opération.</td></tr>@endforelse
</table></div>
@endsection
