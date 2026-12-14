@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Protection sanitaire</div><h1>Surveillance sanitaire — {{ $exploitation->nom }}</h1>
  <p class="muted">Suivez ravageurs, maladies, adventices et seuils d'intervention avec protocole recommandé.</p>
</div></div>
<div class="card reveal delay-1">
  <div class="card-header"><div><h3>Nouvelle observation sanitaire</h3></div></div>
  <form method="POST" action="{{ route('sanitaire.store',$exploitation) }}" enctype="multipart/form-data">@csrf
    <div class="grid">
      <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
      <div class="form-row"><label>Parcelle</label><select name="parcelle_id"><option value="">—</option>@foreach($parcelles as $p)<option value="{{$p->id}}">{{$p->nom}}</option>@endforeach</select></div>
      <div class="form-row"><label>Date</label><input type="date" name="date_observation" value="{{ old('date_observation',date('Y-m-d')) }}" required></div>
      <div class="form-row"><label>Type problème</label><select name="type_probleme">@foreach(['maladie','ravageur','carence','adventice','autre'] as $t)<option value="{{$t}}">{{$t}}</option>@endforeach</select></div>
      <div class="form-row"><label>Organisme / nuisible</label><input name="organisme_nuisible" value="{{ old('organisme_nuisible') }}" placeholder="Ex. mildiou, pucerons"></div>
      <div class="form-row"><label>Gravité</label><select name="niveau_gravite">@foreach(['faible','moyen','eleve','critique'] as $g)<option value="{{$g}}">{{$g}}</option>@endforeach</select></div>
      <div class="form-row"><label>Stade culture</label><input name="stade_culture" value="{{ old('stade_culture') }}" placeholder="Ex. floraison"></div>
      <div class="form-row"><label>Statut</label><select name="statut">@foreach(['ouvert','sous_surveillance','resolu'] as $s)<option value="{{$s}}">{{str_replace('_',' ',$s)}}</option>@endforeach</select></div>
    </div>
    <div class="form-row"><label><input type="checkbox" name="seuil_depasse" value="1"> Seuil d'intervention dépassé</label></div>
    <div class="form-row"><label>Symptômes / observation</label><textarea name="symptomes" rows="2">{{ old('symptomes') }}</textarea></div>
    <div class="form-row"><label>Photo (optionnel)</label><input type="file" name="photo" accept="image/*"><div class="muted" style="font-size:.8rem;">Photo du symptôme/dégât (JPG/PNG/WebP, 5 Mo max).</div></div>
    <div class="form-row"><label>Protocole recommandé</label><textarea name="protocole_recommande" rows="2">{{ old('protocole_recommande') }}</textarea></div>
    <div class="form-row"><label>Action menée</label><textarea name="action_menee" rows="2">{{ old('action_menee') }}</textarea></div>
    <div class="actions"><button class="btn" type="submit">Enregistrer</button></div>
  </form>
</div>
<div class="card reveal delay-2" style="margin-top:14px;">
  <div class="card-header"><div><h3>Registre sanitaire</h3></div></div>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Campagne</th><th>Problème</th><th>Gravité / seuil</th><th>Protocole / action</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
  @forelse($surveillances as $s)
    <tr>
      <td>{{ $s->date_observation?->format('d/m/Y') }}<div class="muted">{{ $s->auteur?->nom }}</div></td>
      <td>{{ $s->campagne?->nom }}<div class="muted">{{ $s->parcelle?->nom }}</div></td>
      <td><div style="display:flex;gap:8px;align-items:flex-start;">@if($s->photo)<a href="{{ asset('storage/'.$s->photo) }}" target="_blank" title="Voir la photo"><img src="{{ asset('storage/'.$s->photo) }}" alt="Photo surveillance" style="width:46px;height:46px;object-fit:cover;border-radius:8px;border:1px solid var(--line);"></a>@endif<div><strong>{{ $s->type_probleme }}</strong><div class="muted">{{ $s->organisme_nuisible }}</div></div></div></td>
      <td><span class="badge {{ in_array($s->niveau_gravite,['eleve','critique'])?'annulee':'en_attente' }}">{{ $s->niveau_gravite }}</span> @if($s->seuil_depasse)<span class="badge annulee">seuil dépassé</span>@endif</td>
      <td><div>{{ \Illuminate\Support\Str::limit($s->protocole_recommande,80) }}</div><div class="muted">{{ \Illuminate\Support\Str::limit($s->action_menee,80) }}</div></td>
      <td><span class="badge {{ $s->statut==='resolu'?'validee':'en_attente' }}">{{ str_replace('_',' ',$s->statut) }}</span></td>
      <td><details><summary class="btn secondary sm">Modifier</summary>
        <form method="POST" action="{{ route('sanitaire.update',[$exploitation,$s]) }}" style="margin-top:8px;min-width:280px;" enctype="multipart/form-data">@csrf
          <input type="hidden" name="campagne_id" value="{{$s->campagne_id}}"><input type="hidden" name="date_observation" value="{{ optional($s->date_observation)->format('Y-m-d') }}">
          <input type="hidden" name="type_probleme" value="{{$s->type_probleme}}">
          <div class="form-row"><label>Organisme</label><input name="organisme_nuisible" value="{{ $s->organisme_nuisible }}"></div>
          <div class="form-row"><label>Gravité</label><select name="niveau_gravite">@foreach(['faible','moyen','eleve','critique'] as $g)<option value="{{$g}}" @selected($s->niveau_gravite===$g)>{{$g}}</option>@endforeach</select></div>
          <div class="form-row"><label>Statut</label><select name="statut">@foreach(['ouvert','sous_surveillance','resolu'] as $st)<option value="{{$st}}" @selected($s->statut===$st)>{{$st}}</option>@endforeach</select></div>
          <div class="form-row"><label><input type="checkbox" name="seuil_depasse" value="1" @checked($s->seuil_depasse)> Seuil dépassé</label></div>
          <div class="form-row"><label>Protocole</label><textarea name="protocole_recommande" rows="2">{{ $s->protocole_recommande }}</textarea></div>
          <div class="form-row"><label>Action menée</label><textarea name="action_menee" rows="2">{{ $s->action_menee }}</textarea></div>
          <div class="form-row"><label>Symptômes</label><textarea name="symptomes" rows="2">{{ $s->symptomes }}</textarea></div>
          <div class="form-row"><label>Photo (optionnel)</label>@if($s->photo)<div style="margin-bottom:6px;"><a href="{{ asset('storage/'.$s->photo) }}" target="_blank"><img src="{{ asset('storage/'.$s->photo) }}" alt="Photo" style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid var(--line);"></a></div>@endif<input type="file" name="photo" accept="image/*"></div>
          <div class="actions"><button class="btn sm">Enregistrer</button></div>
        </form>
        @if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('sanitaire.destroy',[$exploitation,$s]) }}" data-confirm="Archiver cette observation sanitaire ?" data-confirm-title="Archiver l’observation">@csrf<button class="btn danger sm">Archiver</button></form>@endif
      </details></td>
    </tr>
  @empty
    <tr><td colspan="7" class="table-empty">Aucune surveillance sanitaire.</td></tr>
  @endforelse
  </tbody></table></div>
  <div style="margin-top:10px;">{{ $surveillances->links() }}</div>
</div>
@endsection
