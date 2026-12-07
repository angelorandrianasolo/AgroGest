@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Administration</div>
        <h1>Utilisateurs</h1>
        <p class="muted">Gestion des comptes (admin plateforme). Les membres d'exploitation restent gérés dans chaque exploitation.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header"><div><h3>Nouvel utilisateur</h3></div></div>
        <form method="POST" action="{{ route('admin.users.store') }}">@csrf
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ old('nom') }}" required></div>
            <div class="form-row"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
            <div class="form-row"><label>Mot de passe</label><input type="password" name="password" required></div>
            <div class="grid">
                <div class="form-row"><label>Statut</label><select name="statut"><option value="actif">Actif</option><option value="inactif">Inactif</option></select></div>
                <label class="field-check" style="margin-top:28px;"><input type="checkbox" name="is_platform_admin" value="1"> <span>Admin plateforme</span></label>
            </div>
            <div class="form-actions"><button class="btn" type="submit">Créer</button></div>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><div><h3>Recherche</h3></div></div>
        <form method="GET" class="grid" style="align-items:end;">
            <div class="form-row"><label>Nom ou email</label><input name="q" value="{{ request('q') }}"></div>
            <div class="form-row"><label>Tri</label><select name="sort"><option value="nom" @selected(request('sort','nom')==='nom')>Nom</option><option value="email" @selected(request('sort')==='email')>Email</option><option value="statut" @selected(request('sort')==='statut')>Statut</option><option value="created_at" @selected(request('sort')==='created_at')>Récent</option></select></div>
            <div class="form-row"><label>Ordre</label><select name="dir"><option value="asc" @selected(request('dir','asc')==='asc')>Asc</option><option value="desc" @selected(request('dir')==='desc')>Desc</option></select></div>
            <div class="form-actions"><button class="btn secondary" type="submit">Filtrer</button><a class="btn secondary" href="{{ route('admin.users.index') }}">Réinitialiser</a></div>
        </form>
    </div>
</div>

<div class="card flush reveal delay-2">
    <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Email</th><th>Statut</th><th>Rôle plateforme</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($users as $u)
            <tr>
                <td><strong>{{ $u->nom }}</strong></td>
                <td class="muted">{{ $u->email }}</td>
                <td><span class="badge {{ $u->statut === 'actif' ? 'ok':'danger' }}">{{ $u->statut }}</span></td>
                <td>{{ $u->is_platform_admin ? 'Admin plateforme' : 'Utilisateur' }}</td>
                <td>
                    <details><summary>Modifier</summary>
                        <form method="POST" action="{{ route('admin.users.update', $u) }}">@csrf
                            <div class="form-row"><label>Nom</label><input name="nom" value="{{ $u->nom }}" required></div>
                            <div class="form-row"><label>Email</label><input type="email" name="email" value="{{ $u->email }}" required></div>
                            <div class="form-row"><label>Nouveau mot de passe (optionnel)</label><input type="password" name="password"></div>
                            <div class="grid">
                                <div class="form-row"><label>Statut</label><select name="statut"><option value="actif" @selected($u->statut==='actif')>Actif</option><option value="inactif" @selected($u->statut==='inactif')>Inactif</option></select></div>
                                <label class="field-check" style="margin-top:28px;"><input type="checkbox" name="is_platform_admin" value="1" @checked($u->is_platform_admin)> <span>Admin plateforme</span></label>
                            </div>
                            <div class="form-actions"><button class="btn sm" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="table-empty">Aucun utilisateur.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $users->links() }}</div>
</div>
@endsection
