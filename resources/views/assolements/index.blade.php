@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Rotation</div><h1>Assolements / rotation — {{ $exploitation->nom }}</h1>
  <p class="muted">Planifiez la rotation des cultures par parcelle pour limiter maladies, ravageurs et appauvrissement du sol.</p>
</div></div>
@if(!empty($alertes))
<div class="alert" style="margin-bottom:12px;"><strong>Alertes rotation :</strong><ul style="margin:6px 0 0 18px;">@foreach($alertes as $a)<li>{{ $a }}</li>@endforeach</ul></div>
@endif
<div class="card reveal delay-1"><div class="card-header"><h3>Nouvel assolement</h3></div>
<form method="POST" action="{{ route('assolements.store',$exploitation) }}">@csrf
<div class="grid">
  <div class="form-row"><label>Parcelle</label><select name="parcelle_id" required>@foreach($parcelles as $p)<option value="{{$p->id}}">{{$p->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Culture précédente</label><select name="culture_precedente_id"><option value="">—</option>@foreach($cultures as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Culture suivante / planifiée</label><select name="culture_suivante_id" required>@foreach($cultures as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Année</label><input type="number" name="annee" min="2000" max="2100" value="{{ date('Y') }}"></div>
  <div class="form-row"><label>Statut</label><select name="statut">@foreach(['planifie','realise'] as $s)<option value="{{$s}}">{{$s}}</option>@endforeach</select></div>
</div>
<div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
<div class="actions"><button class="btn">Enregistrer</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Historique / plan d'assolement</h3></div>
<div class="table-wrap"><table><thead><tr><th>Parcelle</th><th>Année</th><th>Précédente</th><th>Suivante</th><th>Statut</th><th>Notes</th><th>Actions</th></tr></thead><tbody>
@forelse($assolements as $a)
<tr><td>{{ $a->parcelle?->nom }}</td><td>{{ $a->annee ?: '—' }}</td><td>{{ $a->culturePrecedente?->nom ?: '—' }}</td><td><strong>{{ $a->cultureSuivante?->nom }}</strong></td><td><span class="badge {{ $a->statut==='realise'?'validee':'en_attente' }}">{{ $a->statut }}</span></td><td>{{ \Illuminate\Support\Str::limit($a->notes,60) }}</td>
<td>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('assolements.destroy',[$exploitation,$a]) }}" data-confirm="Archiver cet assolement ?" data-confirm-title="Archiver l’assolement">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="7" class="table-empty">Aucun assolement enregistré.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $assolements->links() }}</div></div>
@endsection
