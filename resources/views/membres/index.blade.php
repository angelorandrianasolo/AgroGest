@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Accès & rôles</div>
        <h1>Membres — {{ $exploitation->nom }}</h1>
        <p class="muted">Ajoutez des utilisateurs existants, gérez les rôles et affectez les agents aux campagnes.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header"><div><h3>Ajouter un membre</h3><p class="card-sub">L'utilisateur doit déjà avoir un compte AgroGest. Aucun compte n'est créé ici.</p></div></div>
        <form method="POST" action="{{ route('membres.store', $exploitation) }}">
            @csrf
            <div class="form-row"><label>Email de l'utilisateur existant</label><input type="email" name="email" value="{{ old('email') }}" required placeholder="nom@exemple.fr"></div>
            <div class="form-row"><label>Rôle dans l'exploitation</label>
                <select name="role"><option value="agent">Agent de terrain</option><option value="gestionnaire">Gestionnaire</option></select>
            </div>
            <div class="form-actions"><button class="btn" type="submit">Ajouter le membre</button></div>
        </form>
        <div class="note" style="margin-top:14px">Règles : doublon interdit, dernier gestionnaire actif protégé, affectations de campagne nécessaires pour les agents.</div>
    </div>

    <div class="card">
        <div class="card-header"><div><h3>Affecter un agent à une campagne</h3><p class="card-sub">Définissez les permissions précises par campagne.</p></div></div>
        <form method="POST" action="{{ route('membres.affecter', $exploitation) }}">
            @csrf
            <div class="form-row"><label>Agent</label>
                <select name="user_id" required>
                    @foreach($membres->where('pivot.role','agent') as $m)
                        <option value="{{ $m->id }}">{{ $m->nom }} ({{ $m->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row"><label>Campagne</label>
                <select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select>
            </div>
            <div class="field-check"><input type="checkbox" id="p_act" name="peut_enregistrer_activites" value="1" checked><label for="p_act">Peut enregistrer des activités / observations</label></div>
            <div class="field-check"><input type="checkbox" id="p_trait" name="peut_enregistrer_traitements" value="1"><label for="p_trait">Peut enregistrer des traitements phytosanitaires</label></div>
            <div class="field-check"><input type="checkbox" id="p_rec" name="peut_declarer_recoltes" value="1" checked><label for="p_rec">Peut déclarer des récoltes</label></div>
            <div class="form-actions"><button class="btn" type="submit">Affecter / mettre à jour</button></div>
        </form>
    </div>
</div>

<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Membres de l'exploitation</h3><p class="card-sub">Modifiez le rôle ou le statut. Le dernier gestionnaire actif ne peut pas être retiré.</p></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;"><div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Nom ou email..."></div><div class="form-row"><label>Tri</label><select name="sort"><option value="nom" @selected(request('sort','nom')==='nom')>Nom</option><option value="email" @selected(request('sort')==='email')>Email</option><option value="created_at" @selected(request('sort')==='created_at')>Récent</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="asc" @selected(request('dir','asc')==='asc')>Asc</option><option value="desc" @selected(request('dir')==='desc')>Desc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('membres.index',$exploitation) }}">Réinitialiser</a></div></form>
    <div class="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Gestion</th></tr></thead>
        <tbody>
        @forelse($membres as $m)
            <tr>
                <td><strong>{{ $m->nom }}</strong></td>
                <td class="muted">{{ $m->email }}</td>
                <td><span class="badge {{ $m->pivot->role === 'gestionnaire' ? 'info' : '' }}">{{ $m->pivot->role }}</span></td>
                <td><span class="badge {{ $m->pivot->statut }}">{{ $m->pivot->statut }}</span></td>
                <td>
                    <form method="POST" action="{{ route('membres.update', [$exploitation, $m]) }}" class="actions-cell">@csrf
                        <select name="role" style="width:auto; min-width:140px; margin:0">
                            <option value="agent" @selected($m->pivot->role==='agent')>Agent</option>
                            <option value="gestionnaire" @selected($m->pivot->role==='gestionnaire')>Gestionnaire</option>
                        </select>
                        <select name="statut" style="width:auto; min-width:120px; margin:0">
                            <option value="actif" @selected($m->pivot->statut==='actif')>Actif</option>
                            <option value="inactif" @selected($m->pivot->statut==='inactif')>Inactif</option>
                        </select>
                        <button class="btn secondary sm" type="submit">Mettre à jour</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="table-empty">Aucun membre.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $membres->links() }}</div>
</div>
@endsection
