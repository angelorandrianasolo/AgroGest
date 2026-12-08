@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Traitements phytosanitaires — {{ $exploitation->nom }}</h1>
        <p class="muted">Enregistrez les applications phyto : le DAR est calculé et contrôlé avant récolte.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouveau traitement</h3><p class="card-sub">Seuls les intrants phytosanitaires avec DAR renseigné sont acceptés. Une consommation de stock est enregistrée.</p></div></div>
    <form method="POST" action="{{ route('traitements.store', $exploitation) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Intrant phytosanitaire</label><select name="intrant_id" required>@foreach($intrants as $i)<option value="{{ $i->id }}">{{ $i->nom }} (DAR: {{ $i->delai_avant_recolte_jours ?? '—' }} j)</option>@endforeach</select></div>
            <div class="form-row"><label>Quantité appliquée</label><input type="number" step="0.001" min="0.001" name="quantite_appliquee" required></div>
            <div class="form-row"><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
            <div class="form-row"><label>Date du traitement</label><input type="date" name="date_traitement" value="{{ old('date_traitement', date('Y-m-d')) }}" required></div>
            <div class="form-row"><label>Photo preuve (optionnel)</label><input type="file" name="photo_preuve" accept="image/*,.pdf"></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer le traitement</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Historique des traitements</h3><p class="card-sub">La date de récolte autorisée est calculée (jour du traitement = J0). Enregistrement non modifiable (traçabilité).</p></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Produit, substance..."></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="date_traitement" @selected(request('sort','date_traitement')==='date_traitement')>Date traitement</option><option value="date_recolte_autorisee" @selected(request('sort')==='date_recolte_autorisee')>Date récolte autorisée</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('traitements.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Produit (snapshot)</th><th>Quantité</th><th>DAR</th><th>Récolte autorisée le</th><th>Preuve</th></tr></thead>
        <tbody>
        @forelse($traitements as $t)
            <tr>
                <td>{{ $t->date_traitement?->format('d/m/Y') }}</td>
                <td>{{ $t->campagne?->nom }}</td>
                <td><strong>{{ $t->produit_snapshot }}</strong>@if($t->substance_active_snapshot)<div class="muted" style="font-size:.78rem">{{ $t->substance_active_snapshot }}</div>@endif</td>
                <td>{{ rtrim(rtrim(number_format((float)$t->quantite_appliquee,3,',',' '),'0'),',') }} {{ $t->unite?->symbole }}</td>
                <td>{{ $t->dar_jours_snapshot }} j</td>
                <td><span class="badge warn">{{ $t->date_recolte_autorisee?->format('d/m/Y') }}</span></td>
                <td>@if($t->photo_preuve_path)<a class="link" href="{{ asset('storage/'.$t->photo_preuve_path) }}" target="_blank">Voir</a>@else <span class="muted">—</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7" class="table-empty">Aucun traitement enregistré.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $traitements->links() }}</div>
</div>

@endsection
