@extends('layouts.app')
@section('content')
<div class="card"><h2>Membres — {{ $exploitation->nom }}</h2><a class="btn secondary" href="{{ route('exploitations.show',$exploitation) }}">Retour</a></div>
<div class="card"><h3>Ajouter un membre</h3>
<form method="POST" action="{{ route('membres.store',$exploitation) }}">@csrf
  <div class="grid">
    <div><label>Nom</label><input name="name" required></div>
    <div><label>Email</label><input type="email" name="email" required></div>
    <div><label>Mot de passe (si nouveau)</label><input name="password" placeholder="password par défaut"></div>
    <div><label>Rôle</label><select name="role"><option value="agent">Agent</option><option value="gestionnaire">Gestionnaire</option></select></div>
  </div>
  <button class="btn">Ajouter</button>
</form></div>
<div class="card"><h3>Affecter un agent à une campagne</h3>
<form method="POST" action="{{ route('membres.affecter',$exploitation) }}">@csrf
  <div class="grid">
    <div><label>Membre</label><select name="user_id">@foreach($membres as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->pivot->role }})</option>@endforeach</select></div>
    <div><label>Campagne</label><select name="campagne_id">@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
  </div>
  <button class="btn">Affecter</button>
</form></div>
<div class="card"><h3>Membres actuels</h3>
<table><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th></tr>
@foreach($membres as $m)
<tr><td>{{ $m->name }}</td><td>{{ $m->email }}</td><td>{{ $m->pivot->role }}</td><td>{{ $m->pivot->statut }}</td></tr>
@endforeach
</table></div>
@endsection
