@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Compte</div>
        <h1>Mon profil</h1>
        <p class="muted">Mettez à jour vos informations et votre mot de passe.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header"><div><h3>Informations</h3></div></div>
        <form method="POST" action="{{ route('profil.update') }}">@csrf
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ old('nom', $user->nom) }}" required></div>
            <div class="form-row"><label>Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="form-actions"><button class="btn" type="submit">Enregistrer</button></div>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><div><h3>Mot de passe</h3></div></div>
        <form method="POST" action="{{ route('profil.password') }}">@csrf
            <div class="form-row"><label>Mot de passe actuel</label><input type="password" name="current_password" required></div>
            <div class="form-row"><label>Nouveau mot de passe</label><input type="password" name="password" required></div>
            <div class="form-row"><label>Confirmation</label><input type="password" name="password_confirmation" required></div>
            <div class="form-actions"><button class="btn secondary" type="submit">Changer le mot de passe</button></div>
        </form>
    </div>
</div>
@endsection
