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
        <form method="POST" action="{{ route('stocks.storeIntrant', $exploitation) }}" enctype="multipart/form-data">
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
            <div class="grid">
                <div class="form-row"><label>Seuil d'alerte</label><input type="number" step="0.001" min="0" name="seuil_alerte" value="{{ old('seuil_alerte') }}" placeholder="Quantité minimale"></div>
                <div class="form-row"><label>Photo étiquette (optionnel)</label><input type="file" name="photo_etiquette" accept="image/*" data-preview><p class="muted" style="font-size:.8rem;margin-top:6px;">Photo du produit/étiquette pour identifier rapidement l’intrant.</p><img data-preview-img style="display:none;margin-top:8px;max-height:140px;border-radius:12px;border:1px solid var(--line);"/></div>
            </div>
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
                        <option value="stock_initial">Stock initial</option>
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
        <thead><tr><th>Intrant</th><th>Catégorie</th><th>Phyto</th><th>DAR</th><th>Disponible</th><th>Seuil</th><th>État</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($stocks as $s)
            @php $critique = $s->seuil_alerte !== null && (float)$s->quantite_disponible <= (float)$s->seuil_alerte; @endphp
            <tr>
                <td>
                    <div style="display:flex; gap:10px; align-items:center;">
                        @if($s->intrant?->photo_etiquette_path)
                            <img class="thumb" src="{{ asset('storage/'.$s->intrant->photo_etiquette_path) }}" alt="Étiquette {{ $s->intrant->nom }}" loading="lazy">
                        @endif
                        <strong>{{ $s->intrant?->nom }}</strong>
                    </div>
                </td>
                <td>{{ $s->intrant?->categorie ?: '—' }}</td>
                <td>{{ $s->intrant?->is_phytosanitaire ? 'Oui' : 'Non' }}</td>
                <td>{{ $s->intrant?->delai_avant_recolte_jours !== null ? $s->intrant->delai_avant_recolte_jours.' j' : '—' }}</td>
                <td>{{ rtrim(rtrim(number_format((float)$s->quantite_disponible, 3, ',', ' '), '0'), ',') }} {{ $s->intrant?->unite?->symbole }}</td>
                <td>{{ $s->seuil_alerte !== null ? rtrim(rtrim(number_format((float)$s->seuil_alerte, 3, ',', ' '), '0'), ',') : '—' }}</td>
                <td>@if($critique)<span class="badge danger">Alerte</span>@else<span class="badge ok">Normal</span>@endif</td>
                <td>@if(auth()->user()->estGestionnaire($exploitation->id) || auth()->user()->is_platform_admin)
                <details><summary>Modifier</summary><form method="POST" action="{{ route('stocks.updateIntrant',[$exploitation,$s->intrant]) }}">@csrf
                    <div class="form-row"><label>Nom</label><input name="nom" value="{{ $s->intrant?->nom }}" required></div>
                    <div class="form-row"><label>Catégorie</label><input name="categorie" value="{{ $s->intrant?->categorie }}"></div>
                    <div class="form-row"><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}" @selected($s->intrant?->unite_id==$u->id)>{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
                    <label class="field-check"><input type="checkbox" name="is_phytosanitaire" value="1" @checked($s->intrant?->is_phytosanitaire)> <span>Phytosanitaire</span></label>
                    <label class="field-check"><input type="checkbox" name="actif" value="1" @checked($s->intrant?->actif)> <span>Intrant actif</span></label>
                    <div class="form-row"><label>Substance active</label><input name="substance_active" value="{{ $s->intrant?->substance_active }}"></div>
                    <div class="form-row"><label>DAR (jours)</label><input type="number" min="0" name="delai_avant_recolte_jours" value="{{ $s->intrant?->delai_avant_recolte_jours }}"></div>
                    <div class="form-row"><label>Seuil d'alerte</label><input type="number" step="0.001" min="0" name="seuil_alerte" value="{{ $s->seuil_alerte }}"></div>
                    <div class="form-actions"><button class="btn sm secondary" type="submit">Enregistrer</button></div>
                </form></details>@else <span class="muted">—</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="table-empty">Aucun stock. Créez d'abord un intrant.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<div class="card flush reveal delay-3">
    <div class="card-header"><div><h3>Mouvements récents</h3><p class="card-sub">Historique traçable. Un gestionnaire peut créer un contre-mouvement d'annulation.</p></div></div>
    <form method="GET" class="filters-bar" style="padding:0 20px 10px;">
        <div class="form-row"><label>Type</label><select name="type_mouvement"><option value="">Tous</option>@foreach($types as $t)<option value="{{ $t }}" @selected(request('type_mouvement')===$t)>{{ str_replace('_',' ',$t) }}</option>@endforeach</select></div>
        <div class="form-row"><label>Intrant/stock</label><select name="stock_id"><option value="">Tous</option>@foreach($stocks as $s)<option value="{{ $s->id }}" @selected((string)request('stock_id')===(string)$s->id)>{{ $s->intrant?->nom }}</option>@endforeach</select></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="date_mouvement" @selected(request('sort','date_mouvement')==='date_mouvement')>Date</option><option value="type_mouvement" @selected(request('sort')==='type_mouvement')>Type</option><option value="quantite" @selected(request('sort')==='quantite')>Quantité</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('stocks.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Intrant</th><th>Type</th><th>Quantité</th><th>Utilisateur</th><th>Motif</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($mouvements as $m)
            <tr>
                <td>{{ $m->date_mouvement?->format('d/m/Y H:i') }}</td>
                <td>{{ $m->stock?->intrant?->nom }}</td>
                <td><span class="badge">{{ str_replace('_',' ', $m->type_mouvement?->value ?? $m->type_mouvement) }}</span></td>
                <td>{{ rtrim(rtrim(number_format((float)$m->quantite,3,',',' '),'0'),',') }}</td>
                <td>{{ $m->user?->nom }}</td>
                <td class="muted">{{ $m->motif ?: '—' }} @if($m->mouvement_origine_id)<span class="badge info">contre-mvt #{{ $m->mouvement_origine_id }}</span>@endif</td>
                <td>
                    @if(auth()->user()->estGestionnaire($exploitation->id) || auth()->user()->is_platform_admin)
                    <form method="POST" action="{{ route('stocks.mouvements.annuler', [$exploitation, $m]) }}" class="inline-form" data-confirm="Créer un contre-mouvement pour annuler ce mouvement ?">@csrf
                        <input type="hidden" name="motif" value="Annulation mouvement #{{ $m->id }}">
                        <button class="btn secondary sm" type="submit">Contre-mouvement</button>
                    </form>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="table-empty">Aucun mouvement enregistré.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $mouvements->links() }}</div>
</div>

@endsection
