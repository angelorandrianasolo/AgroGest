@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Catalogue</div><h1>Variétés — {{ $exploitation->nom }}</h1>
  <p class="muted">Rattachez des variétés aux cultures pour planifier les campagnes (semences, cycles, spécificités).</p>
</div></div>
<div class="card reveal delay-1">
  <div class="card-header"><div><h3>Nouvelle variété</h3></div></div>
  <form method="POST" action="{{ route('varietes.store',$exploitation) }}" enctype="multipart/form-data">@csrf
    <div class="grid">
      <div class="form-row"><label>Culture</label><select name="culture_id" required>@foreach($cultures as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
      <div class="form-row"><label>Nom de la variété</label><input name="nom" required value="{{ old('nom') }}" placeholder="Ex. Roma VF"></div>
      <div class="form-row"><label>Cycle (jours / indication)</label><input name="cycle_jours" value="{{ old('cycle_jours') }}" placeholder="Ex. 75-90 jours"></div>
      <div class="form-row"><label>Active</label><label><input type="checkbox" name="actif" value="1" checked> Oui</label></div>
    </div>
    <div class="form-row"><label>Description</label><textarea name="description" rows="2">{{ old('description') }}</textarea></div>
    <div class="actions"><button class="btn" type="submit">Ajouter</button></div>
  </form>
</div>
<div class="card reveal delay-2" style="margin-top:14px;">
  <div class="card-header"><div><h3>Variétés disponibles</h3></div><span class="badge">{{ $varietes->count() }} variété(s)</span></div>
  <div class="table-wrap"><table><thead><tr><th>Photo</th><th>Culture</th><th>Variété</th><th>Cycle</th><th>Portée</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
  @forelse($varietes as $v)
    <tr>
      <td>{{ $v->culture?->nom }}</td><td><strong>{{ $v->nom }}</strong><div class="muted">{{ $v->description }}</div></td><td>{{ $v->cycle_jours ?: '—' }}</td>
      <td>{{ $v->exploitation_id ? 'Exploitation' : 'Globale' }}</td>
      <td><span class="badge {{ $v->actif ? 'validee':'annulee' }}">{{ $v->actif ? 'active':'inactive' }}</span></td>
      <td>
        @if($v->exploitation_id === $exploitation->id)
        <details><summary class="btn secondary sm">Modifier</summary>
          <form method="POST" action="{{ route('varietes.update',[$exploitation,$v]) }}" style="margin-top:8px;min-width:260px;" enctype="multipart/form-data">@csrf
            <div class="form-row"><label>Culture</label><select name="culture_id">@foreach($cultures as $c)<option value="{{ $c->id }}" @selected($v->culture_id==$c->id)>{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ $v->nom }}" required></div>
            <div class="form-row"><label>Cycle</label><input name="cycle_jours" value="{{ $v->cycle_jours }}"></div>
            <div class="form-row"><label>Description</label><textarea name="description" rows="2">{{ $v->description }}</textarea></div>
            <div class="form-row"><label><input type="checkbox" name="actif" value="1" @checked($v->actif)> Active</label></div>
            <div class="actions"><button class="btn sm" type="submit">Enregistrer</button></div>
          </form>
          <form method="POST" action="{{ route('varietes.destroy',[$exploitation,$v]) }}" data-confirm="Désactiver cette variété ? Elle restera dans l’historique." data-confirm-title="Désactiver la variété">@csrf<button class="btn danger sm" type="submit">Désactiver</button></form>
        </details>
        @else <span class="muted">—</span> @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="6" class="table-empty">Aucune variété. Ajoutez les variétés utilisées dans vos campagnes.</td></tr>
  @endforelse
  </tbody></table></div>
</div>
@endsection
