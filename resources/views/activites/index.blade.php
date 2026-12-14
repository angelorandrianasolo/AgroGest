@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Activités — {{ $exploitation->nom }}</h1>
        <p class="muted">Enregistrez les travaux réalisés sur vos campagnes (semis, irrigation, entretien...).</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle activité</h3><p class="card-sub">L'activité est liée à une campagne de l'exploitation.</p></div></div>
    <form method="POST" action="{{ route('activites.store', $exploitation) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Type</label><input name="type" value="{{ old('type') }}" required placeholder="Semis, irrigation, désherbage..."></div>
            <div class="form-row"><label>Date</label><input type="date" name="date_activite" value="{{ old('date_activite', date('Y-m-d')) }}" required></div>
            <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout" value="{{ old('cout') }}"></div>
        </div>
        <div class="form-row"><label>Description</label><textarea name="description" placeholder="Détails utiles (optionnel)">{{ old('description') }}</textarea></div>
        <div class="form-row"><label>Photo (preuve / terrain)</label><input type="file" name="photo" accept="image/*" data-preview><p class="muted" style="font-size:.8rem;margin-top:6px;">Photo de l'opération (optionnelle) pour la traçabilité.</p><img data-preview-img style="display:none;margin-top:8px;max-height:160px;border-radius:12px;border:1px solid var(--line);"/></div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer l'activité</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Historique des activités</h3></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Type, description..."></div>
        <div class="form-row"><label>Tri</label><select name="sort"><option value="date_activite" @selected(request('sort','date_activite')==='date_activite')>Date</option><option value="type" @selected(request('sort')==='type')>Type</option></select></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Desc</option><option value="asc" @selected(request('dir')==='asc')>Asc</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('activites.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Photo</th><th>Date</th><th>Type</th><th>Campagne</th><th>Utilisateur</th><th>Description</th><th>Coût</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($activites as $a)
            <tr>
                <td>@if($a->photo)<img class="photo-thumb" src="{{ asset('storage/'.$a->photo) }}" alt="Photo activité" data-lightbox="{{ asset('storage/'.$a->photo) }}" data-caption="{{ $a->type }} — {{ $a->date_activite?->format('d/m/Y') }}">@else<span class="photo-empty">—</span>@endif</td>
                <td>{{ $a->date_activite?->format('d/m/Y') }}</td>
                <td><strong>{{ $a->type }}</strong></td>
                <td>{{ $a->campagne?->nom }}</td>
                <td>{{ $a->user?->nom }}</td>
                <td class="muted">{{ $a->description ?: '—' }}</td>
                <td>{{ $a->cout !== null ? number_format((float)$a->cout,0,',',' ').' Ar' : '—' }}</td>
                <td>
                    @php $can = auth()->user()->is_platform_admin || auth()->user()->estGestionnaire($exploitation->id) || ($a->user_id===auth()->id() && auth()->user()->peutSurCampagne($a->campagne_id,'peut_enregistrer_activites')); @endphp
                    @if($can)
                    <details><summary>Modifier</summary>
                        <form method="POST" action="{{ route('activites.update', [$exploitation,$a]) }}" enctype="multipart/form-data">@csrf
                            <div class="form-row"><label>Type</label><input name="type" value="{{ $a->type }}" required></div>
                            <div class="form-row"><label>Date</label><input type="date" name="date_activite" value="{{ optional($a->date_activite)->format('Y-m-d') }}" required></div>
                            <div class="form-row"><label>Description</label><textarea name="description">{{ $a->description }}</textarea></div>
                            <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout" value="{{ $a->cout }}"></div>
                            <div class="form-row"><label>Photo</label>@if($a->photo)<div style="margin-bottom:8px;"><img class="photo-thumb" src="{{ asset('storage/'.$a->photo) }}" alt="Photo" data-lightbox="{{ asset('storage/'.$a->photo) }}" style="width:90px;height:90px;"></div>@endif<input type="file" name="photo" accept="image/*"></div>
                            <div class="form-actions"><button class="btn sm secondary" type="submit">Enregistrer</button></div>
                        </form>
                    </details>
                    @else <span class="muted">—</span> @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="table-empty">Aucune activité enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $activites->links() }}</div>
</div>

@endsection
