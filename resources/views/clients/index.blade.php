@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Commercial</div><h1>Clients — {{ $exploitation->nom }}</h1>
  <p class="muted">Gérez les clients (marché, restaurant, grossiste, particulier) pour les ventes et bons de livraison.</p>
</div></div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouveau client</h3></div>
<form method="POST" action="{{ route('clients.store',$exploitation) }}">@csrf
<div class="grid">
  <div class="form-row"><label>Nom</label><input name="nom" required></div>
  <div class="form-row"><label>Type</label><select name="type">@foreach(['particulier','restaurant','marche','grossiste','transformateur','autre'] as $t)<option value="{{$t}}">{{$t}}</option>@endforeach</select></div>
  <div class="form-row"><label>Téléphone</label><input name="telephone"></div>
  <div class="form-row"><label>Email</label><input type="email" name="email"></div>
  <div class="form-row"><label>Adresse</label><input name="adresse"></div>
  <div class="form-row"><label>Actif</label><label><input type="checkbox" name="actif" value="1" checked> Oui</label></div>
</div>
<div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
<div class="actions"><button class="btn">Ajouter</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Liste clients</h3></div>
<div class="table-wrap"><table><thead><tr><th>Nom</th><th>Type</th><th>Contact</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
@forelse($clients as $c)
<tr><td><strong>{{ $c->nom }}</strong><div class="muted">{{ $c->adresse }}</div></td><td>{{ $c->type }}</td><td>{{ $c->telephone ?: '—' }}<div class="muted">{{ $c->email }}</div></td><td><span class="badge {{ $c->actif?'validee':'annulee' }}">{{ $c->actif?'actif':'inactif' }}</span></td>
<td>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('clients.destroy',[$exploitation,$c]) }}" data-confirm="Archiver ce client ? Il ne sera plus proposé dans les ventes." data-confirm-title="Archiver le client">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="5" class="table-empty">Aucun client.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $clients->links() }}</div></div>
@endsection
