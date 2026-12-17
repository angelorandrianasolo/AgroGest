@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Fertilisation</div><h1>Fertilisation — {{ $exploitation->nom }}</h1>
  <p class="muted">Suivez les apports (sol, foliaire, fertigation, amendement), doses et coûts.</p>
</div></div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouvelle fertilisation</h3></div>
<form method="POST" action="{{ route('fertilisations.store',$exploitation) }}" enctype="multipart/form-data">@csrf
<div class="grid">
  <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Parcelle</label><select name="parcelle_id"><option value="">—</option>@foreach($parcelles as $p)<option value="{{$p->id}}">{{$p->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Date</label><input type="date" name="date_fertilisation" value="{{ date('Y-m-d') }}" required></div>
  <div class="form-row"><label>Type</label><select name="type_fertilisation">@foreach(['sol','foliaire','fertigation','amendement'] as $t)<option value="{{$t}}">{{$t}}</option>@endforeach</select></div>
  <div class="form-row"><label>Intrant (optionnel)</label><select name="intrant_id"><option value="">—</option>@foreach($intrants as $i)<option value="{{$i->id}}">{{$i->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Produit / libellé</label><input name="produit" placeholder="Compost, NPK..."></div>
  <div class="form-row"><label>Dose</label><input type="number" step="0.001" min="0" name="dose"></div>
  <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
  <div class="form-row"><label>Méthode</label><input name="methode" placeholder="Épandage, injection..."></div>
  <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout"></div>
</div>
<div class="form-row"><label>Remarque</label><textarea name="remarque" rows="2"></textarea></div>
<div class="form-row"><label>Photo (optionnelle)</label><input type="file" name="photo" accept="image/*" data-preview><img data-preview-img style="display:none;margin-top:8px;max-height:140px;border-radius:12px;border:1px solid var(--line);"/></div><div class="actions"><button class="btn">Enregistrer</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Historique fertilisation</h3></div>
<div class="table-wrap"><table><thead><tr><th>Photo</th><th>Date</th><th>Campagne</th><th>Type</th><th>Produit</th><th>Dose</th><th>Coût</th><th>Actions</th></tr></thead><tbody>
@forelse($fertilisations as $f)
<tr><td>@if($f->photo)<img class="photo-thumb" src="{{ asset('storage/'.$f->photo) }}" data-lightbox="{{ asset('storage/'.$f->photo) }}" data-caption="Fertilisation {{ $f->date_fertilisation?->format('d/m/Y') }}">@else<span class="photo-empty">—</span>@endif</td><td>{{ $f->date_fertilisation?->format('d/m/Y') }}</td><td>{{ $f->campagne?->nom }}</td><td>{{ $f->type_fertilisation }}</td><td>{{ $f->produit ?: ($f->intrant?->nom ?? '—') }}</td><td>{{ $f->dose !== null ? rtrim(rtrim(number_format((float)$f->dose,3,',',' '),'0'),',').' '.($f->unite?->symbole ?? '') : '—' }}</td><td>{{ $f->cout !== null ? number_format((float)$f->cout,0,',',' ').' Ar' : '—' }}</td>
<td>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('fertilisations.destroy',[$exploitation,$f]) }}" data-confirm="Archiver cette fertilisation ?" data-confirm-title="Archiver la fertilisation">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="8" class="table-empty">Aucune fertilisation enregistrée.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $fertilisations->links() }}</div></div>
@endsection
