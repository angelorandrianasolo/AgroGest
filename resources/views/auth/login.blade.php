@extends('layouts.app')
@section('title', 'Connexion — AgroGest')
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
            <div class="auth-eyebrow">La décision au champ</div>
            <h1>Chaque parcelle, chaque récolte, sous contrôle.</h1>
            <p>Pilotez vos campagnes, sécurisez vos traitements phytosanitaires avec le DAR, suivez vos stocks en temps réel et tracez chaque lot jusqu’à la vente.</p>
            <div class="auth-features">
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> DAR et traçabilité</span>
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Stocks transactionnels</span>
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Cloisonnement SaaS</span>
                <span class="auth-feature"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg> Rapports de campagne</span>
            </div>
        </div>

        <div class="auth-visual-foot">© {{ now()->year }} AgroGest · Conçu pour le maraîchage de proximité</div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <h2>Bon retour au champ</h2>
            <p class="sub">Connectez-vous pour retrouver votre tableau de bord.</p>

            <form method="POST" action="{{ route('login.submit') }}" id="loginForm" novalidate>
                @csrf
                <div class="form-row">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="vous@exploitation.fr" aria-describedby="emailError">
                    <small class="form-hint" id="emailError" style="display:none;color:var(--danger)">Saisissez une adresse e-mail valide.</small>
                </div>

                <div class="form-row">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px">
                        <label for="password" style="margin:0">Mot de passe</label>
                        <a href="mailto:support@agrogest.test?subject=Reinitialisation%20mot%20de%20passe" class="small" style="font-weight:600;font-size:.72rem">Mot de passe oublié ?</a>
                    </div>
                    <div class="password-field">
                        <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe" aria-describedby="passwordError">
                        <button class="password-toggle" type="button" data-password-toggle="password" aria-label="Afficher le mot de passe">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <small class="form-hint" id="passwordError" style="display:none;color:var(--danger)">Saisissez votre mot de passe.</small>
                </div>

                <div class="form-row" style="display:flex;align-items:center;gap:9px;margin-top:2px">
                    <input id="remember" type="checkbox" name="remember" value="1" style="width:16px;height:16px">
                    <label for="remember" style="margin:0;font-weight:500;font-size:.8rem">Garder ma session ouverte</label>
                </div>

                <button class="btn lg" type="submit" id="loginBtn">
                    Se connecter
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
            </form>

            <div class="demo-box">
                <strong>Comptes de démonstration</strong>
                <div style="display:grid;gap:4px">
                    <span>Gestionnaire · <code>gestionnaire@agrogest.test</code></span>
                    <span>Agent terrain · <code>agent1@agrogest.test</code></span>
                    <span>Admin · <code>admin@agrogest.test</code></span>
                    <span>Mot de passe · <code>password</code></span>
                </div>
            </div>

            <div class="auth-divider">ou</div>
            <div class="auth-foot">Pas encore de compte ? <a href="{{ route('signup') }}">Créer un compte</a></div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
    const form = document.getElementById('loginForm');
    if (!form) return;
    form.addEventListener('submit', function(e){
        let ok = true;
        const email = form.elements['email'].value.trim();
        const password = form.elements['password'].value;
        const emailError = document.getElementById('emailError');
        const passwordError = document.getElementById('passwordError');
        emailError.style.display = 'none';
        passwordError.style.display = 'none';
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { emailError.style.display = 'block'; ok = false; }
        if (!password) { passwordError.style.display = 'block'; ok = false; }
        if (!ok) e.preventDefault();
    });
});
</script>
@endsection
