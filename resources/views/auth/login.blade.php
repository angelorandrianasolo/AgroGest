@extends('layouts.app')
@section('content')
<div class="auth-wrap">
    <section class="auth-visual reveal">
        <div class="auth-visual-inner">
            <div class="auth-eyebrow">Plateforme de pilotage agricole</div>
            <h1>Le suivi de vos cultures, clair et maîtrisé.</h1>
            <p>AgroGest centralise vos parcelles, campagnes, stocks, traitements phytosanitaires et récoltes dans un espace fiable, pensé pour le terrain comme pour la gestion.</p>
            <div class="auth-features">
                <span class="auth-feature">Traçabilité des récoltes</span>
                <span class="auth-feature">Contrôle DAR intégré</span>
                <span class="auth-feature">Stocks & mouvements</span>
                <span class="auth-feature">Multi-exploitations</span>
            </div>
        </div>
    </section>

    <section class="auth-panel reveal delay-1">
        <div class="auth-card">
            <div class="page-kicker">Espace sécurisé</div>
            <h2>Connexion</h2>
            <p class="sub">Accédez à votre tableau de bord de gestion.</p>

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf
                <div class="form-row">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="vous@exemple.fr">
                </div>
                <div class="form-row">
                    <label for="password">Mot de passe</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe">
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit" style="width:100%">Se connecter</button>
                </div>
            </form>

            <div class="demo-box">
                <strong>Comptes de démonstration</strong>
                admin@agrogest.test · gestionnaire@agrogest.test · agent@agrogest.test<br>
                Mot de passe : <code>password</code>
            </div>
        </div>
    </section>
</div>
@endsection
