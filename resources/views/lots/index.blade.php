@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Post-récolte</div><h1>Lots / conditionnement — {{ $exploitation->nom }}</h1>
  <p class="muted">Créez des lots de récolte pour la traçabilité (tri, calibre, qualité, écarts/pertes).</p>
</div></div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouveau lot</h3></div>
<form enctype="multipart/form-data" method="POST" action="{{ route('lots.store',$exploitation) }}">@csrf
<div class="grid">
  <div class="form-row"><label>Récolte validée</label><select name="recolte_id" required>@foreach($recoltes as $r)<option value="{{$r->id}}">#{{$r->id}} — {{ $r->campagne?->nom }} ({{ $r->date_recolte?->format('d/m/Y') }})</option>@endforeach</select></div>
  <div class="form-row"><label>Code lot (auto si vide)</label><input name="code_lot"></div>
  <div class="form-row"><label>Date conditionnement</label><input type="date" name="date_conditionnement" value="{{ date('Y-m-d') }}"></div>
  <div class="form-row"><label>Quantité lot</label><input type="number" step="0.001" min="0.001" name="quantite" required></div>
  <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
  <div class="form-row"><label>Calibre</label><input name="calibre" placeholder="Petit/Moyen/Gros"></div>
  <div class="form-row"><label>Qualité</label><input name="qualite" placeholder="A, B, export..."></div>
  <div class="form-row"><label>Quantité écartée</label><input type="number" step="0.001" min="0" name="quantite_ecartee" value="0"></div>
  <div class="form-row"><label>Motif écart/perte</label><input name="motif_ecart" placeholder="Tri, abîmé, flétrissement..."></div>
  <div class="form-row"><label>Statut</label><select name="statut">@foreach(['stocke','vendu','detruit'] as $s)<option value="{{$s}}">{{$s}}</option>@endforeach</select></div>
</div>
<div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
<div class="form-row"><label>Photo du lot (optionnelle)</label><input type="file" name="photo" accept="image/*" data-preview><img data-preview-img style="display:none;margin-top:8px;max-height:140px;border-radius:12px;border:1px solid var(--line);"/></div>
<div class="actions"><button class="btn">Créer le lot</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Lots</h3></div>
<div class="table-wrap"><table><thead><tr><th>Photo</th><th>Code lot</th><th>Récolte/Campagne</th><th>Quantité</th><th>Calibre/Qualité</th><th>Écart</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
@forelse($lots as $l)
<tr><td>@if($l->photo)<img class="photo-thumb" src="{{ asset('storage/'.$l->photo) }}" data-lightbox="{{ asset('storage/'.$l->photo) }}" data-caption="Lot {{ $l->code_lot }}">@else<span class="photo-empty">—</span>@endif</td><td><strong>{{ $l->code_lot }}</strong><div class="muted">{{ $l->date_conditionnement?->format('d/m/Y') }}</div></td><td>#{{ $l->recolte_id }} {{ $l->campagne?->nom }}</td><td>{{ rtrim(rtrim(number_format((float)$l->quantite,3,',',' '),'0'),',') }} {{ $l->unite?->symbole }}</td><td>{{ $l->calibre ?: '—' }} <div class="muted">{{ $l->qualite }}</div></td><td>{{ (float)$l->quantite_ecartee > 0 ? rtrim(rtrim(number_format((float)$l->quantite_ecartee,3,',',' '),'0'),',').' ('.$l->motif_ecart.')' : '—' }}</td><td><span class="badge {{ $l->statut==='stocke'?'en_attente':($l->statut==='vendu'?'validee':'annulee') }}">{{ $l->statut }}</span></td>
<td style="display:flex;gap:6px;flex-wrap:wrap;"><a class="btn secondary sm" href="{{ route('lots.print',[$exploitation,$l]) }}" target="_blank">Étiquette</a>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('lots.destroy',[$exploitation,$l]) }}" data-confirm="Archiver ce lot de récolte ? L’historique sera conservé." data-confirm-title="Archiver le lot">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="8" class="table-empty">Aucun lot.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $lots->links() }}</div></div>
@endsection
