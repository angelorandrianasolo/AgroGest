@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Stocks & intrants — {{ $exploitation->nom }}</h1>
        <p class="muted">Gérez vos intrants, suivez les niveaux de stock et enregistrez les mouvements.</p>
    </div>
</div>

<div class="grid-2 reveal delay-1">
    <div class="card">
        <div class="card-header"><div><h3>Nouvel intrant</h3><p class="card-sub">Référence produit / intrant de l'exploitation.</p></div></div>
        <form method="POST" action="{{ route('stocks.storeIntrant', $exploitation) }}">
            @csrf
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ old('nom') }}" required placeholder="Ex. Fongicide cuivre"></div>
            <div class="grid">
                <div class="form-row"><label>Catégorie</label><input name="categorie" value="{{ old('categorie') }}" placeholder="engrais, phytosanitaire..."></div>
                <div class="form-row"><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}" @selected(old('unite_id')==$u->id)>{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
            </div>
            <div class="field-check"><input type="checkbox" id="is_phyto" name="is_phytosanitaire" value="1" {{ old('is_phytosanitaire') ? 'checked' : '' }}><label for="is_phyto">Produit phytosanitaire</label></div>
            <div class="grid">
                <div class="form-row"><label>Substance active</label><input name="substance_active" value="{{ old('substance_active') }}" placeholder="Si phytosanitaire"></div>
                <div class="form-row"><label>DAR (jours)</label><input type="number" min="0" name="delai_avant_recolte_jours" value="{{ old('delai_avant_recolte_jours') }}" placeholder="Obligatoire si phyto"></div>
            </div>
            <div class="form-row"><label>Seuil d'alerte</label><input type="number" step="0.001" min="0" name="seuil_alerte" value="{{ old('seuil_alerte') }}" placeholder="Quantité minimale"></div>
            <div class="form-actions"><button class="btn" type="submit">Créer l'intrant</button></div>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><div><h3>Mouvement de stock</h3><p class="card-sub">Entrée, sortie, consommation ou ajustement. Stock négatif interdit.</p></div></div>
        <form method="POST" action="{{ route('stocks.mouvements.store', $exploitation) }}">
            @csrf
            <div class="form-row"><label>Stock / intrant</label><select name="stock_id" required>@foreach($stocks as $s)<option value="{{ $s->id }}">{{ $s->intrant?->nom }} (dispo: {{ rtrim(rtrim(number_format((float)$s->quantite_disponible,3,'.',''), '0'), '.') }} {{ $s->intrant?->unite?->symbole }})</option>@endforeach</select></div>
            <div class="grid">
                <div class="form-row"><label>Type de mouvement</label>
                    <select name="type_mouvement" required>
                        <option value="entree">Entrée</option>
                        <option value="sortie">Sortie</option>
                        <option value="consommation">Consommation</option>
                        <option value="ajustement_positif">Ajustement +</option>
                        <option value="ajustement_negatif">Ajustement -</option>
                    </select>
                </div>
                <div class="form-row"><label>Quantité</label><input type="number" step="0.001" min="0.001" name="quantite" required></div>
            </div>
            <div class="grid">
                <div class="form-row"><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
                <div class="form-row"><label>Date</label><input type="datetime-local" name="date_mouvement"></div>
            </div>
            <div class="form-row"><label>Campagne (obligatoire pour consommation)</label><select name="campagne_id"><option value="">— Aucune —</option>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Motif</label><input name="motif" value="{{ old('motif') }}" placeholder="Optionnel"></div>
            <div class="form-actions"><button class="btn" type="submit">Enregistrer le mouvement</button></div>
        </form>
    </div>
</div>

<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>État des stocks</h3><p class="card-sub">Surveillez les niveaux et les seuils d'alerte.</p></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Intrant</th><th>Catégorie</th><th>Phyto</th><th>DAR</th><th>Disponible</th><th>Seuil</th><th>État</th></tr></thead>
        <tbody>
        @forelse($stocks as $s)
            @php $critique = $s->seuil_alerte !== null && (float)$s->quantite_disponible <= (float)$s->seuil_alerte; @endphp
            <tr>
                <td><strong>{{ $s->intrant?->nom }}</strong></td>
                <td>{{ $s->intrant?->categorie ?: '—' }}</td>
                <td>{{ $s->intrant?->is_phytosanitaire ? 'Oui' : 'Non' }}</td>
                <td>{{ $s->intrant?->delai_avant_recolte_jours !== null ? $s->intrant->delai_avant_recolte_jours.' j' : '—' }}</td>
                <td>{{ rtrim(rtrim(number_format((float)$s->quantite_disponible, 3, ',', ' '), '0'), ',') }} {{ $s->intrant?->unite?->symbole }}</td>
                <td>{{ $s->seuil_alerte !== null ? rtrim(rtrim(number_format((float)$s->seuil_alerte, 3, ',', ' '), '0'), ',') : '—' }}</td>
                <td>@if($critique)<span class="badge danger">Alerte</span>@else<span class="badge ok">Normal</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7" class="table-empty">Aucun stock. Créez d'abord un intrant.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
