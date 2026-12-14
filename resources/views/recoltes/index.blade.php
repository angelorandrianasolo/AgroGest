@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Récoltes — {{ $exploitation->nom }}</h1>
        <p class="muted">Déclarez les récoltes, contrôlez le DAR et gérez la validation.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Déclarer une récolte</h3><p class="card-sub">Le délai avant récolte (DAR) des traitements phytosanitaires est contrôlé automatiquement. Une récolte non conforme est refusée.</p></div></div>
    <form method="POST" action="{{ route('recoltes.store', $exploitation) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Quantité</label><input type="number" step="0.001" min="0.001" name="quantite" required></div>
            <div class="form-row"><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
            <div class="form-row"><label>Date de récolte</label><input type="date" name="date_recolte" value="{{ old('date_recolte', date('Y-m-d')) }}" required></div>
            <div class="form-row" style="grid-column:1/-1"><label>Photo du produit récolté (optionnelle)</label><input type="file" name="photo" accept="image/*" data-preview><p class="muted" style="font-size:.8rem;margin-top:6px;">Ajoutez une photo du lot/produit pour la traçabilité visuelle.</p><img data-preview-img style="display:none;margin-top:8px;max-height:160px;border-radius:12px;border:1px solid var(--line);"/></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Déclarer la récolte</button></div>
    </form>
</div>

<div class="card reveal delay-2">
    <div class="card-header"><div><h3>Suivi des récoltes</h3><p class="card-sub">Validation, rejet motivé, correction et historique traçable.</p></div></div>
    <form method="GET" class="grid" style="align-items:end; margin-bottom:10px;">
        <div class="form-row"><label>Statut</label><select name="statut"><option value="">Tous</option>@foreach(['en_attente','validee','rejetee','annulee'] as $st)<option value="{{ $st }}" @selected(request('statut')===$st)>{{ str_replace('_',' ',$st) }}</option>@endforeach</select></div>
        <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">Toutes</option>@foreach($campagnes as $c)<option value="{{ $c->id }}" @selected((string)request('campagne_id')===(string)$c->id)>{{ $c->nom }}</option>@endforeach</select></div>
        <div class="form-row"><label>Du</label><input type="date" name="du" value="{{ request('du') }}"></div>
        <div class="form-row"><label>Au</label><input type="date" name="au" value="{{ request('au') }}"></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="date_recolte" @selected(request('sort','date_recolte')==='date_recolte')>Date</option><option value="quantite" @selected(request('sort')==='quantite')>Quantité</option><option value="statut" @selected(request('sort')==='statut')>Statut</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('recoltes.index', $exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Photo</th><th>Date</th><th>Campagne</th><th>Quantité</th><th>Statut</th><th>Auteur</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($recoltes as $r)
            @php $statut = $r->statut?->value ?? $r->statut; @endphp
            <tr>
                <td>@if($r->photo)<img class="photo-thumb" src="{{ asset('storage/'.$r->photo) }}" alt="Photo récolte" data-lightbox="{{ asset('storage/'.$r->photo) }}" data-caption="Récolte {{ $r->campagne?->nom }} — {{ $r->date_recolte?->format('d/m/Y') }}">@else<span class="photo-empty">—</span>@endif</td>
                <td>{{ $r->date_recolte?->format('d/m/Y') }}</td>
                <td>{{ $r->campagne?->nom }}</td>
                <td><strong>{{ rtrim(rtrim(number_format((float)$r->quantite, 3, ',', ' '), '0'), ',') }}</strong> {{ $r->unite?->symbole }}</td>
                <td>
                    <span class="badge {{ $statut }}">{{ str_replace('_',' ', $statut) }}</span>
                    @if($r->motif_rejet)<div class="muted" style="font-size:.78rem; margin-top:6px; max-width:260px">Motif : {{ $r->motif_rejet }}</div>@endif
                </td>
                <td>{{ $r->auteur?->nom }}</td>
                <td style="min-width:260px">
                    @if($statut === 'en_attente')
                        <div class="actions-cell" style="margin-bottom:8px">
                            <form method="POST" action="{{ route('recoltes.valider', [$exploitation,$r]) }}" class="inline-form">@csrf <button class="btn sm" type="submit">Valider</button></form>
                        </div>
                        <details><summary>Rejeter</summary>
                            <form method="POST" action="{{ route('recoltes.rejeter', [$exploitation,$r]) }}">@csrf
                                <label>Motif du rejet</label>
                                <input name="motif_rejet" required placeholder="Motif obligatoire">
                                <button class="btn danger sm" type="submit">Confirmer le rejet</button>
                            </form>
                        </details>
                        <details><summary>Modifier (auteur / gestionnaire)</summary>
                            <form method="POST" action="{{ route('recoltes.update', [$exploitation,$r]) }}">@csrf
                                <label>Quantité</label><input type="number" step="0.001" name="quantite" value="{{ $r->quantite }}" required>
                                <label>Date de récolte</label><input type="date" name="date_recolte" value="{{ $r->date_recolte?->format('Y-m-d') }}" required>
                                <label>Unité</label><select name="unite_id">@foreach($unites as $u)<option value="{{ $u->id }}" @selected($u->id==$r->unite_id)>{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select>
                                <label>Motif (optionnel)</label><input name="motif" placeholder="Motif de modification">
                                <button class="btn secondary sm" type="submit">Enregistrer</button>
                            </form>
                        </details>
                    @endif
                    @if($statut === 'rejetee')
                        <details><summary>Corriger et resoumettre</summary>
                        <form method="POST" action="{{ route('recoltes.resoumettre', [$exploitation,$r]) }}">@csrf
                            <label>Quantité</label><input type="number" step="0.001" name="quantite" value="{{ $r->quantite }}" required>
                            <label>Date de récolte</label><input type="date" name="date_recolte" value="{{ $r->date_recolte?->format('Y-m-d') }}" required>
                            <label>Unité</label><select name="unite_id">@foreach($unites as $u)<option value="{{ $u->id }}" @selected($u->id==$r->unite_id)>{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select>
                            <label>Motif (optionnel)</label><input name="motif" placeholder="Correction apportée">
                            <button class="btn sm" type="submit">Resoumettre</button>
                        </form></details>
                    @endif
                    @if($statut === 'validee')
                        <details><summary>Corriger (gestionnaire)</summary>
                        <form method="POST" action="{{ route('recoltes.corriger', [$exploitation,$r]) }}">@csrf
                            <label>Quantité</label><input type="number" step="0.001" name="quantite" value="{{ $r->quantite }}" required>
                            <label>Date de récolte</label><input type="date" name="date_recolte" value="{{ $r->date_recolte?->format('Y-m-d') }}" required>
                            <label>Unité</label><select name="unite_id">@foreach($unites as $u)<option value="{{ $u->id }}" @selected($u->id==$r->unite_id)>{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select>
                            <label>Motif (obligatoire)</label><input name="motif" placeholder="Motif de correction" required>
                            <button class="btn sm" type="submit">Corriger (reste validée)</button>
                        </form></details>
                    @endif
                    @if(in_array($statut,['en_attente','rejetee','validee']))
                        <details><summary>Annuler</summary>
                            <form method="POST" action="{{ route('recoltes.annuler', [$exploitation,$r]) }}">@csrf
                                <label>Motif (optionnel)</label><input name="motif" placeholder="Motif d'annulation">
                                <button class="btn secondary sm" type="submit">Confirmer l'annulation</button>
                            </form>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="table-empty">Aucune récolte déclarée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
