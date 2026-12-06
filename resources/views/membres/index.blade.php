@extends('layouts.app')
@section('content')
<div class="card"><h2>Membres — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card"><h3>Ajouter un membre existant</h3>
<p style="font-size:13px;color:#555">Seuls les utilisateurs déjà inscrits peuvent être ajoutés. Aucune création de compte ici.</p>
<form method="POST" action="{{ route('membres.store',$exploitation) }}">@csrf
  <div class="grid">
    <div><label>Email de l'utilisateur existant</label><input type="email" name="email" required placeholder="utilisateur@exemple.test"></div>
    <div><label>Rôle</label><select name="role"><option value="agent">Agent</option><option value="gestionnaire">Gestionnaire</option></select></div>
  </div>
  <button class="btn">Ajouter</button>
</form></div>
<div class="card"><h3>Affecter un agent à une campagne (permissions)</h3>
<form method="POST" action="{{ route('membres.affecter',$exploitation) }}">@csrf
  <div class="grid">
    <div><label>Membre</label><select name="user_id">@foreach($membres as $m)<option value="{{ $m->id }}">{{ $m->nom }} ({{ $m->pivot->role }})</option>@endforeach</select></div>
    <div><label>Campagne</label><select name="campagne_id">@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
  </div>
  <div style="margin:8px 0">
    <label><input type="checkbox" name="peut_enregistrer_activites" value="1" checked> Peut enregistrer activités/observations</label><br>
    <label><input type="checkbox" name="peut_enregistrer_traitements" value="1"> Peut enregistrer traitements</label><br>
    <label><input type="checkbox" name="peut_declarer_recoltes" value="1"> Peut déclarer récoltes</label>
  </div>
  <button class="btn">Affecter / Mettre à jour</button>
</form></div>
<div class="card"><h3>Membres actuels</h3>
<table><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Action</th></tr>
@foreach($membres as $m)
<tr>
  <td>{{ $m->nom }}</td><td>{{ $m->email }}</td><td>{{ $m->pivot->role }}</td><td>{{ $m->pivot->statut }}</td>
  <td>
    <form method="POST" action="{{ route('membres.update', [$exploitation, $m]) }}">@csrf
      <select name="role"><option value="agent" @selected($m->pivot->role==='agent')>agent</option><option value="gestionnaire" @selected($m->pivot->role==='gestionnaire')>gestionnaire</option></select>
      <select name="statut"><option value="actif" @selected($m->pivot->statut==='actif')>actif</option><option value="inactif" @selected($m->pivot->statut==='inactif')>inactif</option></select>
      <button class="btn secondary" type="submit">Mettre à jour</button>
    </form>
  </td>
</tr>
@endforeach
</table></div>
@endsection
