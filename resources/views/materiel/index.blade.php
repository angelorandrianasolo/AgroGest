@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Matériel</div><h1>Matériel & carburant — {{ $exploitation->nom }}</h1>
  <p class="muted">Suivez l'utilisation du matériel, les heures et la consommation de carburant/énergie.</p>
</div></div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouvel usage matériel</h3></div>
<form method="POST" action="{{ route('materiel.store',$exploitation) }}">@csrf
<div class="grid">
  <div class="form-row"><label>Matériel</label><input name="materiel_nom" required placeholder="Motoculteur, pompe..."></div>
  <div class="form-row"><label>Date</label><input type="date" name="date_utilisation" value="{{ date('Y-m-d') }}" required></div>
  <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">—</option>@foreach($campagnes as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Activité</label><select name="activite_id"><option value="">—</option>@foreach($activites as $a)<option value="{{$a->id}}">{{ $a->type }} ({{ $a->date_activite?->format('d/m') }})</option>@endforeach</select></div>
  <div class="form-row"><label>Durée (heures)</label><input type="number" step="0.01" min="0" name="duree_heures"></div>
  <div class="form-row"><label>Carburant (quantité)</label><input type="number" step="0.001" min="0" name="carburant_quantite"></div>
  <div class="form-row"><label>Unité carburant</label><select name="carburant_unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
  <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout"></div>
</div>
<div class="form-row"><label>Remarque</label><textarea name="remarque" rows="2"></textarea></div>
<div class="actions"><button class="btn">Enregistrer</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Historique usage</h3></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Matériel</th><th>Campagne</th><th>Durée</th><th>Carburant</th><th>Coût</th><th>Actions</th></tr></thead><tbody>
@forelse($usages as $u)
<tr><td>{{ $u->date_utilisation?->format('d/m/Y') }}</td><td>{{ $u->materiel_nom }}</td><td>{{ $u->campagne?->nom ?: '—' }}</td><td>{{ $u->duree_heures !== null ? $u->duree_heures.' h' : '—' }}</td><td>{{ $u->carburant_quantite !== null ? rtrim(rtrim(number_format((float)$u->carburant_quantite,3,',',' '),'0'),',').' '.($u->carburantUnite?->symbole ?? '') : '—' }}</td><td>{{ $u->cout !== null ? number_format((float)$u->cout,0,',',' ').' Ar' : '—' }}</td>
<td>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('materiel.destroy',[$exploitation,$u]) }}" data-confirm="Archiver cet usage matériel ?" data-confirm-title="Archiver l’usage matériel">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="7" class="table-empty">Aucun usage matériel enregistré.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $usages->links() }}</div></div>
@endsection
