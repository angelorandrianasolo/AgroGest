@extends('layouts.app')
@section('title', 'Créer un compte — AgroGest')
@section('content')
<div class="auth-shell">
    <section class="auth-visual" aria-label="Présentation d’AgroGest">
        <a class="auth-brand" href="{{ route('login') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V10"/><path d="M12 10c-2.5 0-5-2-5.5-5.5C10 4 12 6 12 10Z"/><path d="M12 13c2.8 0 5.8-2.2 6.5-6.2C14.5 6.2 12 8.8 12 13Z"/><path d="M7 20h10"/></svg>
            </span>
            <span>
                <span class="auth-brand-name">AgroGest</span>
                <span class="auth-brand-tag">Pilotage maraîcher</span>
            </span>
        </a>

        <div class="auth-visual-body">
            <div class="auth-eyebrow">Rejoindre la plateforme</div>
            <h1>Un compte, tout votre terrain.</h1>
            <p>Créez votre espace et rassemblez parcelles, campagnes, intrants, récoltes et ventes dans une seule interface claire et sécurisée.</p>
            <div class="auth-features">
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Multi-exploitations</span>
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Rôles et permissions</span>
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Données isolées</span>
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Exports et rapports</span>
            </div>
        </div>
        <div class="auth-visual-foot">© {{ now()->year }} AgroGest · Conçu pour le maraîchage de proximité</div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <h2>Créer votre compte</h2>
            <p class="sub">Quelques informations suffisent pour démarrer.</p>

            <form method="POST" action="{{ route('signup.store') }}" enctype="multipart/form-data" id="signupForm" novalidate>
                @csrf
                <div class="form-row">
                    <label for="nom">Nom complet</label>
                    <input id="nom" type="text" name="nom" value="{{ old('nom') }}" required autocomplete="name" placeholder="Prénom Nom">
                </div>
                <div class="form-row">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="vous@exploitation.fr">
                </div>
                <div class="form-row">
                    <label for="password">Mot de passe</label>
                    <div class="password-field">
                        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Au moins 8 caractères">
                        <button class="password-toggle" type="button" data-password-toggle="password" aria-label="Afficher le mot de passe">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-row">
                    <label for="password_confirmation">Confirmation du mot de passe</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Répétez votre mot de passe">
                </div>
                <div class="form-row">
                    <label for="photo_profil">Photo de profil <span class="muted" style="font-weight:400">(optionnel)</span></label>
                    <input id="photo_profil" type="file" name="photo_profil" accept="image/jpeg,image/png,image/webp">
                    <div class="form-hint">JPG, PNG ou WebP · 2 Mo maximum.</div>
                </div>
                <div class="field-check">
                    <input id="cgu" type="checkbox" required>
                    <label for="cgu">J’accepte que mes données soient traitées pour la gestion de mon exploitation.</label>
                </div>
                <button class="btn lg" type="submit">Créer mon compte</button>
            </form>

            <div class="auth-foot" style="margin-top:16px">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></div>
        </div>
    </section>
</div>
@endsection
