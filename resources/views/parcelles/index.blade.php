@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Parcelles — {{ $exploitation->nom }}</h1>
        <p class="muted">Structurez vos unités de production pour suivre les campagnes avec précision.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle parcelle</h3><p class="card-sub">Ajoutez une parcelle rattachée à cette exploitation.</p></div></div>
    <form method="POST" action="{{ route('parcelles.store', $exploitation) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Code</label><input name="code" value="{{ old('code') }}" required placeholder="Ex. P-01"></div>
            <div class="form-row"><label>Nom</label><input name="nom" value="{{ old('nom') }}" required placeholder="Nom de la parcelle"></div>
            <div class="form-row"><label>Type d'unité</label><select name="type_unite"><option value="parcelle">Parcelle</option><option value="bassin">Bassin</option><option value="etang">Étang</option><option value="batiment">Bâtiment</option><option value="poulailler">Poulailler</option><option value="porcherie">Porcherie</option><option value="unite_elevage">Unité d'élevage</option></select></div>
            <div class="form-row"><label>Superficie (ha)</label><input type="number" step="0.01" min="0.01" name="superficie" value="{{ old('superficie') }}" required></div>
            <div class="form-row"><label>Localisation</label><input name="localisation" value="{{ old('localisation') }}" placeholder="Zone / repère"></div>
            <div class="form-row" style="grid-column:1/-1"><label>Photo (optionnelle)</label><input type="file" name="photo" accept="image/*" data-preview><p class="muted" style="font-size:.8rem;margin-top:6px;">Ajoutez une photo de la parcelle (sol, culture, repère terrain).</p><img data-preview-img style="display:none;margin-top:8px;max-height:160px;border-radius:12px;border:1px solid var(--line);"/></div>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Ajouter la parcelle</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Parcelles enregistrées</h3><p class="card-sub">Vue d'ensemble des surfaces disponibles.</p></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Code, nom, localisation..."></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="created_at" @selected(request('sort')==='created_at')>Récent</option><option value="nom" @selected(request('sort')==='nom')>Nom</option><option value="code" @selected(request('sort')==='code')>Code</option><option value="superficie" @selected(request('sort')==='superficie')>Superficie</option><option value="statut" @selected(request('sort')==='statut')>Statut</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('parcelles.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Photo</th><th>Code</th><th>Nom</th><th>Type</th><th>Superficie</th><th>Localisation</th><th>Statut</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($parcelles as $p)
            <tr>
                <td>@if($p->photo)<img class="photo-thumb" src="{{ asset('storage/'.$p->photo) }}" alt="Photo {{ $p->nom }}" data-lightbox="{{ asset('storage/'.$p->photo) }}" data-caption="Parcelle {{ $p->nom }}">@else<span class="photo-empty">—</span>@endif</td>
                <td><strong>{{ $p->code }}</strong></td>
                <td>{{ $p->nom }}</td>
                <td>{{ str_replace('_',' ', $p->type_unite ?: 'parcelle') }}</td>
                <td>{{ rtrim(rtrim(number_format((float)$p->superficie, 2, ',', ' '), '0'), ',') }} ha</td>
                <td>{{ $p->localisation ?: '—' }}</td>
                <td><span class="badge {{ $p->statut }}">{{ $p->statut }}</span></td>
                <td>@if(auth()->user()->estGestionnaire($exploitation->id) || auth()->user()->is_platform_admin)
                    <details><summary>Modifier</summary>
                        <form method="POST" action="{{ route('parcelles.update', [$exploitation, $p]) }}" enctype="multipart/form-data">@csrf
                            <div class="grid">
                                <div class="form-row"><label>Code</label><input name="code" value="{{ $p->code }}" required></div>
                                <div class="form-row"><label>Nom</label><input name="nom" value="{{ $p->nom }}" required></div>
                                <div class="form-row"><label>Type d'unité</label><select name="type_unite">@foreach(['parcelle','bassin','etang','batiment','poulailler','porcherie','unite_elevage'] as $tu)<option value="{{ $tu }}" @selected(($p->type_unite ?? 'parcelle')===$tu)>{{ str_replace('_',' ',$tu) }}</option>@endforeach</select></div>
                                <div class="form-row"><label>Superficie (ha)</label><input type="number" step="0.01" min="0.01" name="superficie" value="{{ $p->superficie }}" required></div>
                                <div class="form-row"><label>Localisation</label><input name="localisation" value="{{ $p->localisation }}"></div>
                                <div class="form-row"><label>Statut</label><select name="statut">@foreach(['active','inactive','archive'] as $st)<option value="{{ $st }}" @selected($p->statut===$st)>{{ $st }}</option>@endforeach</select></div>
                                <div class="form-row" style="grid-column:1/-1"><label>Photo</label>@if($p->photo)<div style="margin-bottom:8px;"><img class="photo-thumb" src="{{ asset('storage/'.$p->photo) }}" alt="Photo" data-lightbox="{{ asset('storage/'.$p->photo) }}" data-caption="Parcelle {{ $p->nom }}" style="width:90px;height:90px;"></div>@endif<input type="file" name="photo" accept="image/*"></div>
                            </div>
                            <div class="form-actions"><button class="btn sm" type="submit">Enregistrer</button></div>
                        </form>
                    </details>@else <span class="muted">—</span> @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="table-empty">Aucune parcelle. Ajoutez la première parcelle pour créer des campagnes.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@endsection
