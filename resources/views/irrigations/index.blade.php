@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Conduite</div><h1>Irrigation — {{ $exploitation->nom }}</h1>
  <p class="muted">Enregistrez les apports d'eau (volume, durée, source, matériel, coût) par campagne/parcelle.</p>
</div></div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouvelle irrigation</h3></div>
<form method="POST" action="{{ route('irrigations.store',$exploitation) }}" enctype="multipart/form-data">@csrf
<div class="grid">
  <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Parcelle</label><select name="parcelle_id"><option value="">—</option>@foreach($parcelles as $p)<option value="{{$p->id}}">{{$p->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Date</label><input type="date" name="date_irrigation" value="{{ date('Y-m-d') }}" required></div>
  <div class="form-row"><label>Volume</label><input type="number" step="0.001" min="0" name="volume_eau"></div>
  <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
  <div class="form-row"><label>Durée (minutes)</label><input type="number" min="0" name="duree_minutes"></div>
  <div class="form-row"><label>Source d'eau</label><input name="source_eau" placeholder="Forage, puits, rivière..."></div>
  <div class="form-row"><label>Matériel</label><input name="materiel" placeholder="Goutte-à-goutte, asperseur..."></div>
  <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout"></div>
</div>
<div class="form-row"><label>Remarque</label><textarea name="remarque" rows="2"></textarea></div>
<div class="form-row"><label>Photo (optionnelle)</label><input type="file" name="photo" accept="image/*" data-preview><img data-preview-img style="display:none;margin-top:8px;max-height:140px;border-radius:12px;border:1px solid var(--line);"/></div><div class="actions"><button class="btn">Enregistrer</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Historique irrigation</h3></div>
<div class="table-wrap"><table><thead><tr><th>Photo</th><th>Date</th><th>Campagne</th><th>Parcelle</th><th>Volume</th><th>Durée</th><th>Matériel</th><th>Coût</th><th>Actions</th></tr></thead><tbody>
@forelse($irrigations as $i)
<tr><td>@if($i->photo)<img class="photo-thumb" src="{{ asset('storage/'.$i->photo) }}" data-lightbox="{{ asset('storage/'.$i->photo) }}" data-caption="Irrigation {{ $i->date_irrigation?->format('d/m/Y') }}">@else<span class="photo-empty">—</span>@endif</td><td>{{ $i->date_irrigation?->format('d/m/Y') }}</td><td>{{ $i->campagne?->nom }}</td><td>{{ $i->parcelle?->nom ?: '—' }}</td><td>{{ $i->volume_eau !== null ? rtrim(rtrim(number_format((float)$i->volume_eau,3,',',' '),'0'),',').' '.($i->unite?->symbole ?? '') : '—' }}</td><td>{{ $i->duree_minutes ? $i->duree_minutes.' min' : '—' }}</td><td>{{ $i->materiel ?: $i->source_eau ?: '—' }}</td><td>{{ $i->cout !== null ? number_format((float)$i->cout,0,',',' ').' Ar' : '—' }}</td>
<td>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('irrigations.destroy',[$exploitation,$i]) }}" data-confirm="Archiver cette irrigation ?" data-confirm-title="Archiver l’irrigation">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="9" class="table-empty">Aucune irrigation enregistrée.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $irrigations->links() }}</div></div>
@endsection
