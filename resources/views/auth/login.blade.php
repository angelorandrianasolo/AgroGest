@extends('layouts.app')
@section('content')
<div class="card" style="max-width:480px;margin:40px auto;">
    <h2>Connexion</h2>
    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required>
        <label>Mot de passe</label>
        <input type="password" name="password" required>
        <button class="btn" type="submit">Se connecter</button>
    </form>
    <p style="margin-top:12px;font-size:14px;color:#555">Comptes démo : admin@agrogest.test / gestionnaire@agrogest.test / agent@agrogest.test (mot de passe: password)</p>
</div>
@endsection
