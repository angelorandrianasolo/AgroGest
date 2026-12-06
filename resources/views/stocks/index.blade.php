@extends('layouts.app')
@section('content')
<h1>Stocks & intrants — {{ $exploitation->nom }}</h1>
<div class="card">
    <h3>Nouvel intrant</h3>
    <form method="POST" action="{{ route('stocks.storeIntrant', $exploitation) }}">
        @csrf
        <div class="grid">
            <div><label>Nom</label><input name="nom" required></div>
            <div><label>Catégorie</label><input name="categorie" placeholder="engrais, semence, phytosanitaire..."></div>
            <div><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
            <div><label>Seuil alerte</label><input type="number" step="0.001" name="seuil_alerte"></div>
            <div><label>Phytosanitaire ?</label><select name="is_phytosanitaire"><option value="0">Non</option><option value="1">Oui</option></select></div>
            <div><label>Substance active</label><input name="substance_active"></div>
            <div><label>DAR (jours)</label><input type="number" min="0" name="delai_avant_recolte_jours"></div>
        </div>
        <button class="btn" type="submit">Créer intrant + stock</button>
    </form>
</div>

<div class="card">
    <h3>Stocks</h3>
    <table>
        <thead><tr><th>Intrant</th><th>Disponible</th><th>Seuil</th><th>Unité</th></tr></thead>
        <tbody>
        @forelse($stocks as $s)
            <tr>
                <td>{{ $s->intrant?->name }}</td>
                <td>{{ $s->quantite_disponible }}</td>
                <td>{{ $s->seuil_alerte }}</td>
                <td>{{ $s->intrant?->unite?->symbole }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Aucun stock.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Enregistrer un mouvement</h3>
    <form method="POST" action="{{ route('stocks.mouvements.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div><label>Stock</label><select name="stock_id" required>@foreach($stocks as $s)<option value="{{ $s->id }}">{{ $s->intrant?->nom }} ({{ $s->quantite_disponible }})</option>@endforeach</select></div>
            <div><label>Type</label><select name="type_mouvement">@foreach($types as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
            <div><label>Quantité</label><input type="number" step="0.001" name="quantite" required></div>
            <div><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->symbole }}</option>@endforeach</select></div>
            <div><label>Campagne (obligatoire si consommation)</label><select name="campagne_id"><option value="">Aucune</option>@foreach(\App\Models\Campagne::where('exploitation_id',$exploitation->id)->orderBy('nom')->get() as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div><label>Motif</label><input name="motif"></div>
        </div>
        <button class="btn" type="submit">Enregistrer</button>
    </form>
</div>

<div class="card">
    <h3>Mouvements récents</h3>
    <table>
        <thead><tr><th>Date</th><th>Intrant</th><th>Type</th><th>Quantité</th><th>Motif</th><th>Par</th></tr></thead>
        <tbody>
        @forelse($mouvements as $m)
            <tr>
                <td>{{ $m->date_mouvement?->format('d/m/Y H:i') }}</td>
                <td>{{ $m->stock?->intrant?->name }}</td>
                <td>{{ $m->type_mouvement?->value ?? $m->type_mouvement }}</td>
                <td>{{ $m->quantite }}</td>
                <td>{{ $m->motif }}</td>
                <td>{{ $m->user?->name }}</td>
            </tr>
        @empty
            <tr><td colspan="6">Aucun mouvement.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
