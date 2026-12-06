@extends('layouts.app')
@section('content')
<h1>Récoltes — {{ $exploitation->nom }}</h1>
<div class="card">
    <h3>Déclarer une récolte</h3>
    <form method="POST" action="{{ route('recoltes.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div><label>Campagne</label><select name="campagne_id" required>@foreach($campagnes as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach</select></div>
            <div><label>Quantité</label><input type="number" step="0.001" name="quantite" required></div>
            <div><label>Unité</label><select name="unite_id" required>@foreach($unites as $u)<option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>@endforeach</select></div>
            <div><label>Date de récolte</label><input type="date" name="date_recolte" required></div>
        </div>
        <p style="font-size:13px;color:#555">Le système contrôle automatiquement le délai avant récolte (DAR) des traitements phytosanitaires de la campagne. Si DAR non respecté : refus.</p>
        <button class="btn" type="submit">Déclarer</button>
    </form>
</div>

<div class="card">
    <table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Quantité</th><th>Statut</th><th>Auteur</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($recoltes as $r)
            @php $statut = $r->statut?->value ?? $r->statut; @endphp
            <tr>
                <td>{{ $r->date_recolte?->format('d/m/Y') }}</td>
                <td>{{ $r->campagne?->nom }}</td>
                <td>{{ $r->quantite }} {{ $r->unite?->symbole }}</td>
                <td>{{ $statut }}</td>
                <td>{{ $r->auteur?->nom }}</td>
                <td>
                    @if($statut === 'en_attente')
                        <form method="POST" action="{{ route('recoltes.valider', [$exploitation,$r]) }}" style="display:inline">@csrf <button class="btn" type="submit">Valider</button></form>
                        <form method="POST" action="{{ route('recoltes.rejeter', [$exploitation,$r]) }}" style="display:inline">@csrf <input name="motif_rejet" placeholder="Motif rejet" required><button class="btn danger" type="submit">Rejeter</button></form>
                        <details><summary>Modifier (auteur/gestionnaire)</summary>
                        <form method="POST" action="{{ route('recoltes.update', [$exploitation,$r]) }}">@csrf
                            <input type="number" step="0.001" name="quantite" value="{{ $r->quantite }}" required>
                            <input type="date" name="date_recolte" value="{{ $r->date_recolte?->format('Y-m-d') }}" required>
                            <select name="unite_id">@foreach($unites as $u)<option value="{{ $u->id }}" @selected($u->id==$r->unite_id)>{{ $u->symbole }}</option>@endforeach</select>
                            <input name="motif" placeholder="Motif modification">
                            <button class="btn secondary" type="submit">Enregistrer</button>
                        </form></details>
                    @endif
                    @if($statut === 'rejetee')
                        <details><summary>Corriger / resoumettre</summary>
                        <form method="POST" action="{{ route('recoltes.resoumettre', [$exploitation,$r]) }}">@csrf
                            <input type="number" step="0.001" name="quantite" value="{{ $r->quantite }}" required>
                            <input type="date" name="date_recolte" value="{{ $r->date_recolte?->format('Y-m-d') }}" required>
                            <select name="unite_id">@foreach($unites as $u)<option value="{{ $u->id }}" @selected($u->id==$r->unite_id)>{{ $u->symbole }}</option>@endforeach</select>
                            <input name="motif" placeholder="Motif correction (optionnel)">
                            <button class="btn" type="submit">Resoumettre</button>
                        </form></details>
                    @endif
                    @if($statut === 'validee')
                        <details><summary>Corriger (gestionnaire)</summary>
                        <form method="POST" action="{{ route('recoltes.corriger', [$exploitation,$r]) }}">@csrf
                            <input type="number" step="0.001" name="quantite" value="{{ $r->quantite }}" required>
                            <input type="date" name="date_recolte" value="{{ $r->date_recolte?->format('Y-m-d') }}" required>
                            <select name="unite_id">@foreach($unites as $u)<option value="{{ $u->id }}" @selected($u->id==$r->unite_id)>{{ $u->symbole }}</option>@endforeach</select>
                            <input name="motif" placeholder="Motif correction" required>
                            <button class="btn" type="submit">Corriger (reste validée)</button>
                        </form></details>
                    @endif
                    @if(in_array($statut,['en_attente','rejetee','validee']))
                        <form method="POST" action="{{ route('recoltes.annuler', [$exploitation,$r]) }}" style="display:inline">@csrf <input name="motif" placeholder="Motif annulation"><button class="btn secondary" type="submit">Annuler</button></form>
                    @endif
                    @if($r->motif_rejet)<div style="font-size:12px;color:#8a1f17">Motif: {{ $r->motif_rejet }}</div>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Aucune récolte.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
