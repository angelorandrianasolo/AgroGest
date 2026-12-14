@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Approvisionnement</div><h1>Fournisseurs — {{ $exploitation->nom }}</h1>
  <p class="muted">Gérez les fournisseurs de semences, intrants, matériel et services.</p>
</div></div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouveau fournisseur</h3></div>
<form method="POST" action="{{ route('fournisseurs.store',$exploitation) }}">@csrf
<div class="grid">
  <div class="form-row"><label>Nom</label><input name="nom" required></div>
  <div class="form-row"><label>Type</label><input name="type" placeholder="Semences, engrais, matériel..."></div>
  <div class="form-row"><label>Téléphone</label><input name="telephone"></div>
  <div class="form-row"><label>Email</label><input type="email" name="email"></div>
  <div class="form-row"><label>Adresse</label><input name="adresse"></div>
  <div class="form-row"><label>Actif</label><label><input type="checkbox" name="actif" value="1" checked> Oui</label></div>
</div>
<div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
<div class="actions"><button class="btn">Ajouter</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Liste fournisseurs</h3></div>
<div class="table-wrap"><table><thead><tr><th>Nom</th><th>Type</th><th>Contact</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
@forelse($fournisseurs as $f)
<tr><td><strong>{{ $f->nom }}</strong><div class="muted">{{ $f->adresse }}</div></td><td>{{ $f->type ?: '—' }}</td><td>{{ $f->telephone ?: '—' }}<div class="muted">{{ $f->email }}</div></td><td><span class="badge {{ $f->actif?'validee':'annulee' }}">{{ $f->actif?'actif':'inactif' }}</span></td>
<td>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('fournisseurs.destroy',[$exploitation,$f]) }}" data-confirm="Archiver ce fournisseur ?" data-confirm-title="Archiver le fournisseur">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="5" class="table-empty">Aucun fournisseur.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $fournisseurs->links() }}</div></div>
@endsection
