@extends('layouts.app')
@section('title', 'Mon profil — AgroGest')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Compte</div>
        <h1>Mon profil</h1>
        <p class="muted">Mettez à jour vos informations, votre photo et votre mot de passe.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Informations personnelles</h3>
                <p class="card-sub">Ces informations apparaissent dans les notifications et l’audit.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data">@csrf
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:18px">
                <span class="avatar lg">
                    @if($user->photo_url)<img src="{{ $user->photo_url }}" alt="">@else{{ $user->initiales }}@endif
                </span>
                <div>
                    <strong style="display:block;font-size:.95rem">{{ $user->nom }}</strong>
                    <span class="muted small">{{ $user->is_platform_admin ? 'Administrateur plateforme' : 'Utilisateur agricole' }}</span>
                </div>
            </div>
            <div class="form-row">
                <label for="nom">Nom complet</label>
                <input id="nom" name="nom" value="{{ old('nom', $user->nom) }}" required>
            </div>
            <div class="form-row">
                <label for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
            </div>
            <div class="grid" style="gap:12px">
                <div class="form-row">
                    <label for="telephone">Téléphone</label>
                    <input id="telephone" name="telephone" value="{{ old('telephone', $user->telephone) }}" placeholder="06 12 34 56 78">
                </div>
                <div class="form-row">
                    <label for="adresse">Adresse</label>
                    <input id="adresse" name="adresse" value="{{ old('adresse', $user->adresse) }}" placeholder="Ville, région">
                </div>
            </div>
            <div class="form-row">
                <label for="photo_profil">Photo de profil</label>
                <input id="photo_profil" type="file" name="photo_profil" accept="image/jpeg,image/png,image/webp">
                <div class="form-hint">JPG, PNG ou WebP · 2 Mo maximum.</div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Enregistrer les modifications</button>
            </div>
        </form>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-header">
                <div>
                    <h3>Sécurité</h3>
                    <p class="card-sub">Changez votre mot de passe régulièrement.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('profil.password') }}">@csrf
                <div class="form-row">
                    <label for="current_password">Mot de passe actuel</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="form-row">
                    <label for="new_password">Nouveau mot de passe</label>
                    <input id="new_password" type="password" name="password" required autocomplete="new-password" minlength="8">
                </div>
                <div class="form-row">
                    <label for="password_confirmation">Confirmation</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
                <div class="form-actions">
                    <button class="btn secondary" type="submit">Changer le mot de passe</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div><h3>Mes accès</h3></div></div>
            <div class="meta-list">
                <div class="meta-item">
                    <span class="k">Rôle plateforme</span>
                    <span class="v">{{ $user->is_platform_admin ? 'Administrateur' : 'Utilisateur' }}</span>
                </div>
                <div class="meta-item">
                    <span class="k">Exploitations</span>
                    <span class="v">{{ $user->is_platform_admin ? \App\Models\Exploitation::count() : $user->exploitations()->count() }}</span>
                </div>
                <div class="meta-item">
                    <span class="k">Membre depuis</span>
                    <span class="v">{{ $user->created_at?->translatedFormat('d F Y') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
