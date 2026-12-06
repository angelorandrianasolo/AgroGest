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
        <p style="font-size:13px;color:#555">Le système contrôle automatiquement le délai avant récolte (DAR) des traitements phytosanitaires de la campagne.</p>
        <button class="btn" type="submit">Déclarer</button>
    </form>
</div>

<div class="card">
    <table>
        <thead><tr><th>Date</th><th>Campagne</th><th>Quantité</th><th>Statut</th><th>Auteur</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($recoltes as $r)
            <tr>
                <td>{{ $r->date_recolte?->format('d/m/Y') }}</td>
                <td>{{ $r->campagne?->name }}</td>
                <td>{{ $r->quantite }} {{ $r->unite?->symbole }}</td>
                <td>{{ $r->statut?->value ?? $r->statut }}</td>
                <td>{{ $r->auteur?->name }}</td>
                <td>
                    @if(($r->statut?->value ?? $r->statut) === 'en_attente')
                        <form method="POST" action="{{ route('recoltes.valider', [$exploitation,$r]) }}" style="display:inline">@csrf <button class="btn" type="submit">Valider</button></form>
                        <form method="POST" action="{{ route('recoltes.rejeter', [$exploitation,$r]) }}" style="display:inline">@csrf <input name="motif_rejet" placeholder="Motif rejet" required><button class="btn danger" type="submit">Rejeter</button></form>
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
