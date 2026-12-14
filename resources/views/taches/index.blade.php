@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Planification</div><h1>Planification des tâches — {{ $exploitation->nom }}</h1>
  <p class="muted">Planifiez les interventions (pépinière, semis, repiquage, irrigation, fertilisation, récolte...) et suivez les rappels.</p>
</div></div>
@if($rappels > 0)<div class="alert" style="margin-bottom:12px;">🔔 {{ $rappels }} rappel(s) de tâche dû(s) aujourd'hui ou en retard.</div>@endif
<div class="card reveal delay-1">
  <div class="card-header"><div><h3>Nouvelle tâche planifiée</h3><p class="card-sub">Le rappel permet d'anticiper l'intervention (planning fin / rappel).</p></div></div>
  <form method="POST" action="{{ route('taches.store',$exploitation) }}" enctype="multipart/form-data">@csrf
    <div class="grid">
      <div class="form-row"><label>Titre</label><input name="titre" required value="{{ old('titre') }}" placeholder="Ex. Semis tomate pépinière"></div>
      <div class="form-row"><label>Type</label><select name="type">@foreach(['pepiniere','preparation_sol','semis','repiquage','irrigation','fertilisation','desherbage','traitement','paillage','tuteurage','recolte','conditionnement','entretien','general'] as $t)<option value="{{ $t }}">{{ str_replace('_',' ',$t) }}</option>@endforeach</select></div>
      <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">—</option>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
      <div class="form-row"><label>Parcelle</label><select name="parcelle_id"><option value="">—</option>@foreach($parcelles as $p)<option value="{{ $p->id }}">{{ $p->nom }}</option>@endforeach</select></div>
      <div class="form-row"><label>Responsable</label><select name="responsable_id"><option value="">—</option>@foreach($membres as $m)<option value="{{ $m->id }}">{{ $m->nom }}</option>@endforeach</select></div>
      <div class="form-row"><label>Date prévue</label><input type="date" name="date_prevue" required value="{{ old('date_prevue',date('Y-m-d')) }}"></div>
      <div class="form-row"><label>Rappel le</label><input type="date" name="rappel_le" value="{{ old('rappel_le') }}"></div>
      <div class="form-row"><label>Priorité</label><select name="priorite">@foreach(['basse','moyenne','haute'] as $p)<option value="{{$p}}" @selected($p==='moyenne')>{{$p}}</option>@endforeach</select></div>
      <div class="form-row"><label>Statut</label><select name="statut">@foreach(['planifiee','en_cours','faite','annulee'] as $s)<option value="{{$s}}">{{str_replace('_',' ',$s)}}</option>@endforeach</select></div>
      <div class="form-row"><label>Date réalisation</label><input type="date" name="date_realisation" value="{{ old('date_realisation') }}"></div>
    </div>
    <div class="form-row"><label>Notes</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
    <div class="actions"><button class="btn" type="submit">Planifier</button></div>
  </form>
</div>
<div class="card reveal delay-2" style="margin-top:14px;">
  <div class="card-header"><div><h3>Tâches</h3></div></div>
  <form method="GET" class="grid" style="margin-bottom:12px;">
    <div class="form-row"><label>Statut</label><select name="statut"><option value="">Tous</option>@foreach(['planifiee','en_cours','faite','annulee'] as $s)<option value="{{$s}}" @selected(request('statut')===$s)>{{$s}}</option>@endforeach</select></div>
    <div class="form-row"><label>Type</label><input name="type" value="{{ request('type') }}" placeholder="irrigation, semis..."></div>
    <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">Toutes</option>@foreach($campagnes as $c)<option value="{{$c->id}}" @selected((string)request('campagne_id')===(string)$c->id)>{{$c->nom}}</option>@endforeach</select></div>
    <div class="actions" style="align-self:end;"><button class="btn secondary" type="submit">Filtrer</button></div>
  </form>
  <div class="table-wrap"><table><thead><tr><th>Date prévue</th><th>Tâche</th><th>Campagne/Parcelle</th><th>Responsable</th><th>Priorité</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
  @forelse($taches as $t)
    <tr>
      <td>{{ $t->date_prevue?->format('d/m/Y') }} @if($t->rappel_le)<div class="muted">Rappel {{ $t->rappel_le->format('d/m/Y') }}</div>@endif</td>
      <td><strong>{{ $t->titre }}</strong><div class="muted">{{ str_replace('_',' ',$t->type) }}</div></td>
      <td>{{ $t->campagne?->nom ?: '—' }}<div class="muted">{{ $t->parcelle?->nom ?: '' }}</div></td>
      <td>{{ $t->responsable?->nom ?: '—' }}</td>
      <td><span class="badge {{ $t->priorite==='haute'?'annulee':($t->priorite==='moyenne'?'en_attente':'validee') }}">{{ $t->priorite }}</span></td>
      <td><span class="badge {{ $t->statut==='faite'?'validee':($t->statut==='annulee'?'annulee':'en_attente') }}">{{ str_replace('_',' ',$t->statut) }}</span></td>
      <td>
        <details><summary class="btn secondary sm">Modifier</summary>
          <form method="POST" action="{{ route('taches.update',[$exploitation,$t]) }}" style="margin-top:8px;min-width:280px;" enctype="multipart/form-data">@csrf
            <div class="form-row"><label>Titre</label><input name="titre" value="{{ $t->titre }}" required></div>
            <div class="form-row"><label>Type</label><input name="type" value="{{ $t->type }}" required></div>
            <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">—</option>@foreach($campagnes as $c)<option value="{{$c->id}}" @selected((string)$t->campagne_id===(string)$c->id)>{{$c->nom}}</option>@endforeach</select></div>
            <div class="form-row"><label>Parcelle</label><select name="parcelle_id"><option value="">—</option>@foreach($parcelles as $p)<option value="{{$p->id}}" @selected((string)$t->parcelle_id===(string)$p->id)>{{$p->nom}}</option>@endforeach</select></div>
            <div class="form-row"><label>Responsable</label><select name="responsable_id"><option value="">—</option>@foreach($membres as $m)<option value="{{$m->id}}" @selected((string)$t->responsable_id===(string)$m->id)>{{$m->nom}}</option>@endforeach</select></div>
            <div class="form-row"><label>Date prévue</label><input type="date" name="date_prevue" value="{{ optional($t->date_prevue)->format('Y-m-d') }}" required></div>
            <div class="form-row"><label>Date réalisation</label><input type="date" name="date_realisation" value="{{ optional($t->date_realisation)->format('Y-m-d') }}"></div>
            <div class="form-row"><label>Rappel</label><input type="date" name="rappel_le" value="{{ optional($t->rappel_le)->format('Y-m-d') }}"></div>
            <div class="form-row"><label>Priorité</label><select name="priorite">@foreach(['basse','moyenne','haute'] as $pr)<option value="{{$pr}}" @selected($t->priorite===$pr)>{{$pr}}</option>@endforeach</select></div>
            <div class="form-row"><label>Statut</label><select name="statut">@foreach(['planifiee','en_cours','faite','annulee'] as $st)<option value="{{$st}}" @selected($t->statut===$st)>{{$st}}</option>@endforeach</select></div>
            <div class="form-row"><label>Notes</label><textarea name="notes" rows="2">{{ $t->notes }}</textarea></div>
            <div class="actions"><button class="btn sm" type="submit">Enregistrer</button></div>
          </form>
          @if(auth()->user()->estGestionnaire($exploitation->id))
          <form method="POST" action="{{ route('taches.destroy',[$exploitation,$t]) }}" data-confirm="Archiver cette tâche ?" data-confirm-title="Archiver la tâche">@csrf<button class="btn danger sm" type="submit">Archiver</button></form>
          @endif
        </details>
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="table-empty">Aucune tâche planifiée.</td></tr>
  @endforelse
  </tbody></table></div>
  <div style="margin-top:10px;">{{ $taches->links() }}</div>
</div>
@endsection
