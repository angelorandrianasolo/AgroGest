@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <a class="back-link" href="{{ route('exploitations.show', $exploitation) }}">← Retour à l'exploitation</a>
        <div class="page-kicker">Module</div>
        <h1>Observations — {{ $exploitation->nom }}</h1>
        <p class="muted">Notez l'état sanitaire et le suivi des cultures sur vos campagnes.</p>
    </div>
</div>

<div class="card reveal delay-1">
    <div class="card-header"><div><h3>Nouvelle observation</h3><p class="card-sub">Suivi terrain : croissance, maladies, ravageurs, météo.</p></div></div>
    <form method="POST" action="{{ route('observations.store', $exploitation) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div class="form-row"><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div class="form-row"><label>Date d'observation</label><input type="date" name="date_observation" value="{{ old('date_observation', date('Y-m-d')) }}" required></div>
            <div class="form-row"><label>Gravité</label>
                <select name="gravite">
                    <option value="">—</option>
                    <option value="faible" @selected(old('gravite')==='faible')>Faible</option>
                    <option value="moyenne" @selected(old('gravite')==='moyenne')>Moyenne</option>
                    <option value="elevee" @selected(old('gravite')==='elevee')>Élevée</option>
                    <option value="critique" @selected(old('gravite')==='critique')>Critique</option>
                </select>
            </div>
        </div>
        <div class="form-row"><label>Description / note</label><textarea name="description" required placeholder="Observation détaillée">{{ old('description') }}</textarea></div>
        <div class="form-row"><label>Photo (optionnel)</label><input type="file" name="photo" accept="image/*"><div class="muted" style="font-size:.8rem;">JPG/PNG/WebP, 5 Mo max — utile pour documenter un symptôme ou l’état du champ.</div></div>
        <div class="form-actions"><button class="btn" type="submit">Enregistrer l'observation</button></div>
    </form>
</div>
<div class="card flush reveal delay-2">
    <div class="card-header"><div><h3>Observations récentes</h3></div></div>
    <form method="GET" class="filters-bar" style="padding:0 0 14px;">
        <div class="form-row"><label>Recherche</label><input name="q" value="{{ request('q') }}" placeholder="Description, gravité..."></div>
        <div class="form-row"><label>Ordre</label><select name="dir"><option value="desc" @selected(request('dir','desc')==='desc')>Plus récent</option><option value="asc" @selected(request('dir')==='asc')>Plus ancien</option></select></div>
        <div class="form-actions"><button class="btn sm" type="submit">Filtrer</button><a class="btn secondary sm" href="{{ route('observations.index',$exploitation) }}">Réinitialiser</a></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Gravité</th><th>Description</th><th>Auteur</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($observations as $o)
            <tr>
                <td>{{ $o->date_observation?->format('d/m/Y') }}</td>
                <td>{{ $o->campagne?->nom }}</td>
                <td>@if($o->gravite)<span class="badge {{ in_array($o->gravite,['elevee','critique']) ? 'danger' : ($o->gravite==='moyenne' ? 'warn' : 'ok') }}">{{ $o->gravite }}</span>@else <span class="muted">—</span>@endif</td>
                <td class="muted"><div style="display:flex;gap:10px;align-items:flex-start;">@if($o->photo)<a href="{{ asset('storage/'.$o->photo) }}" target="_blank" title="Voir la photo"><img class="photo-thumb" data-lightbox="{{ asset('storage/'.$o->photo) }}" data-caption="Observation" src="{{ asset('storage/'.$o->photo) }}" alt="Observation" style="width:52px;height:52px;object-fit:cover;border-radius:10px;border:1px solid var(--line);"></a>@endif<div>{{ $o->description }}</div></div></td>
                <td>{{ $o->user?->nom }}</td>
                <td>
                    @php $can = auth()->user()->is_platform_admin || auth()->user()->estGestionnaire($exploitation->id) || ($o->user_id===auth()->id() && auth()->user()->peutSurCampagne($o->campagne_id,'peut_enregistrer_activites')); @endphp
                    @if($can)
                    <details><summary>Modifier</summary><form method="POST" action="{{ route('observations.update',[$exploitation,$o]) }}" enctype="multipart/form-data">@csrf
                        <div class="form-row"><label>Date</label><input type="date" name="date_observation" value="{{ optional($o->date_observation)->format('Y-m-d') }}" required></div>
                        <div class="form-row"><label>Gravité</label><select name="gravite"><option value="">—</option>@foreach(['faible','moyenne','elevee','critique'] as $g)<option value="{{ $g }}" @selected($o->gravite===$g)>{{ $g }}</option>@endforeach</select></div>
                        <div class="form-row"><label>Description</label><textarea name="description" required>{{ $o->description }}</textarea></div>
                        <div class="form-row"><label>Photo (optionnel)</label>@if($o->photo)<div style="margin-bottom:6px;"><a href="{{ asset('storage/'.$o->photo) }}" target="_blank"><img class="photo-thumb" data-lightbox="{{ asset('storage/'.$o->photo) }}" data-caption="Observation" src="{{ asset('storage/'.$o->photo) }}" alt="Observation" style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1px solid var(--line);"></a></div>@endif<input type="file" name="photo" accept="image/*"></div>
                        <div class="form-actions"><button class="btn sm secondary" type="submit">Enregistrer</button></div>
                    </form></details>
                    @else <span class="muted">—</span> @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="table-empty">Aucune observation enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $observations->links() }}</div>
</div>

@endsection
