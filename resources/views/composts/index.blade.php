@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Module</div>
  <h1>Compostage & recyclage — {{ $exploitation->nom }}</h1>
  <p class="muted">Valorisez les déchets organiques (résidus de récolte, fumier, tontes) : suivi des tas, température/humidité, retournements et maturité.</p>
</div></div>

<div class="stats-grid reveal delay-1">
  <div class="stat"><div class="stat-label">Composts</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div></div>
  <div class="stat"><div class="stat-label">En cours</div><div class="stat-value" data-count="{{ $stats['en_cours'] }}">{{ $stats['en_cours'] }}</div></div>
  <div class="stat"><div class="stat-label">Mûrs</div><div class="stat-value" data-count="{{ $stats['murs'] }}">{{ $stats['murs'] }}</div></div>
  <div class="stat"><div class="stat-label">Relevés de suivi</div><div class="stat-value" data-count="{{ $stats['suivis'] }}">{{ $stats['suivis'] }}</div></div>
</div>

<div class="grid-2 reveal delay-2">
  <div class="card">
    <div class="card-header"><div><h3>Nouveau compost</h3><p class="card-sub">Tas, bac ou lombricompostage.</p></div></div>
    <form enctype="multipart/form-data" method="POST" action="{{ route('composts.store',$exploitation) }}" enctype="multipart/form-data">@csrf
      <div class="grid">
        <div class="form-row"><label>Nom</label><input name="nom" required placeholder="Ex. Tas nord - fumier + pailles"></div>
        <div class="form-row"><label>Méthode</label><select name="methode">@foreach(['tas','bac','lombricompost','andain','autre'] as $m)<option value="{{$m}}">{{$m}}</option>@endforeach</select></div>
        <div class="form-row"><label>Type de déchets</label><input name="type_dechet" placeholder="Fumier, résidus légumes..."></div>
        <div class="form-row"><label>Date début</label><input type="date" name="date_debut" value="{{ date('Y-m-d') }}" required></div>
        <div class="form-row"><label>Maturité prévue</label><input type="date" name="date_maturite_prevue"></div>
        <div class="form-row"><label>Statut</label><select name="statut">@foreach(['en_cours','mur','utilise','archive'] as $st)<option value="{{$st}}">{{ str_replace('_',' ',$st) }}</option>@endforeach</select></div>
        <div class="form-row"><label>Volume</label><input type="number" step="0.01" min="0" name="volume"></div>
        <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
        <div class="form-row" style="grid-column:1/-1"><label>Localisation</label><input name="localisation" placeholder="Ex. près du hangar"></div>
      </div>
      <div class="form-row"><label>Photo (optionnel)</label><input type="file" name="photo" accept="image/*"></div>
      <div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <div class="actions"><button class="btn">Créer le compost</button></div>
    </form>
  </div>

  <div class="card">
    <div class="card-header"><div><h3>Relevé / suivi</h3><p class="card-sub">Température, humidité, retournement.</p></div></div>
    <form enctype="multipart/form-data" method="POST" action="{{ route('composts.suivis.store',$exploitation) }}" enctype="multipart/form-data">@csrf
      <div class="grid">
        <div class="form-row"><label>Compost</label><select name="compost_id" required>@foreach($composts as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
        <div class="form-row"><label>Date</label><input type="date" name="date_releve" value="{{ date('Y-m-d') }}" required></div>
        <div class="form-row"><label>Action</label><select name="action">@foreach(['controle','retournement','arrosage','ajout_matiere'] as $a)<option value="{{$a}}">{{ str_replace('_',' ',$a) }}</option>@endforeach</select></div>
        <div class="form-row"><label>Température (°C)</label><input type="number" step="0.1" name="temperature" placeholder="ex. 55"></div>
        <div class="form-row"><label>Humidité (%)</label><input type="number" step="0.1" min="0" max="100" name="humidite"></div>
        <div class="form-row"><label>Photo (optionnel)</label><input type="file" name="photo" accept="image/*"></div>
      </div>
      <div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <div class="actions"><button class="btn secondary">Enregistrer le suivi</button></div>
    </form>
  </div>
</div>

<div class="card reveal delay-3" style="margin-top:14px;">
  <div class="card-header"><h3>Composts</h3></div>
  <div class="table-wrap"><table><thead><tr><th>Compost</th><th>Méthode / déchets</th><th>Début / maturité</th><th>Statut</th><th>Suivis</th><th>Actions</th></tr></thead><tbody>
    @forelse($composts as $c)
      <tr>
        <td><div style="display:flex;gap:10px;align-items:center;">@if($c->photo)<img src="{{ asset('storage/'.$c->photo) }}" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:10px;border:1px solid var(--line);">@endif<div><strong>{{ $c->nom }}</strong><div class="muted">{{ $c->localisation }}</div></div></div></td>
        <td>{{ $c->methode ?: '—' }}<div class="muted">{{ $c->type_dechet }}</div></td>
        <td>{{ $c->date_debut?->format('d/m/Y') }}<div class="muted">{{ $c->date_maturite_prevue?->format('d/m/Y') ?: 'maturité —' }}</div></td>
        <td><span class="badge {{ $c->statut==='mur'?'validee':($c->statut==='en_cours'?'en_attente':'annulee') }}">{{ str_replace('_',' ',$c->statut) }}</span></td>
        <td class="muted">{{ $c->suivis_count }}</td>
        <td>@if(auth()->user()->estGestionnaire($exploitation->id))
          <details><summary>Modifier</summary>
            <form method="POST" action="{{ route('composts.update',[$exploitation,$c]) }}" enctype="multipart/form-data" style="margin-top:8px;min-width:260px;">@csrf
              <div class="form-row"><label>Nom</label><input name="nom" value="{{ $c->nom }}" required></div>
              <div class="form-row"><label>Statut</label><select name="statut">@foreach(['en_cours','mur','utilise','archive'] as $st)<option value="{{$st}}" @selected($c->statut===$st)>{{ str_replace('_',' ',$st) }}</option>@endforeach</select></div>
              <div class="form-row"><label>Date début</label><input type="date" name="date_debut" value="{{ optional($c->date_debut)->format('Y-m-d') }}" required></div>
              <div class="form-row"><label>Maturité prévue</label><input type="date" name="date_maturite_prevue" value="{{ optional($c->date_maturite_prevue)->format('Y-m-d') }}"></div>
              <div class="form-row"><label>Photo</label><input type="file" name="photo" accept="image/*"></div>
              <div class="form-row"><label>Notes</label><textarea name="notes" rows="2">{{ $c->notes }}</textarea></div>
              <div class="actions"><button class="btn sm">Enregistrer</button></div>
            </form>
            <form method="POST" action="{{ route('composts.destroy',[$exploitation,$c]) }}" data-confirm="Archiver ce compost ?" data-confirm-title="Archiver" style="margin-top:8px;">@csrf<button class="btn danger sm">Archiver</button></form>
          </details>
        @endif</td>
      </tr>
    @empty<tr><td colspan="7" class="table-empty">Aucun compost.</td></tr>@endforelse
  </tbody></table></div>
  <div style="margin-top:10px;">{{ $composts->links() }}</div>
</div>

<div class="card reveal delay-4" style="margin-top:14px;">
  <div class="card-header"><h3>Derniers relevés</h3></div>
  <div class="table-wrap"><table><thead><tr><th>Date</th><th>Compost</th><th>Action</th><th>Temp / Humidité</th><th>Note</th></tr></thead><tbody>
    @forelse($suivis as $s)
      <tr><td>{{ $s->date_releve?->format('d/m/Y') }}</td><td>{{ $s->compost?->nom }}</td><td>{{ str_replace('_',' ',$s->action) }}</td><td>{{ $s->temperature !== null ? $s->temperature.' °C' : '—' }} / {{ $s->humidite !== null ? $s->humidite.' %' : '—' }}</td><td class="muted">{{ \Illuminate\Support\Str::limit($s->notes,60) }}</td></tr>
    @empty<tr><td colspan="5" class="table-empty">Aucun suivi.</td></tr>@endforelse
  </tbody></table></div>
</div>
@endsection
