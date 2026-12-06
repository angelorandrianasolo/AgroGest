@extends('layouts.app')
@section('content')
<h1>Campagnes — {{ $exploitation->nom }}</h1>
<div class="card">
    <h3>Nouvelle campagne</h3>
    <form method="POST" action="{{ route('campagnes.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div><label>Nom</label><input name="nom" required></div>
            <div><label>Parcelle</label>
                <select name="parcelle_id" required>
                    <option value="">-- choisir --</option>
                    @foreach($parcelles as $p)<option value="{{ $p->id }}">{{ $p->nom }} ({{ $p->code }})</option>@endforeach
                </select>
            </div>
            <div><label>Culture</label>
                <select name="culture_id" required>
                    <option value="">-- choisir --</option>
                    @foreach($cultures as $c)<option value="{{ $c->id }}">{{ $c->nom }}</option>@endforeach
                </select>
            </div>
            <div><label>Variété</label><input name="variete"></div>
            <div><label>Date début prévue</label><input type="date" name="date_debut_prevue" required></div>
            <div><label>Date fin prévue</label><input type="date" name="date_fin_prevue"></div>
            <div><label>Superficie cultivée (ha)</label><input type="number" step="0.01" name="superficie_cultivee"></div>
        </div>
        <button class="btn" type="submit">Créer</button>
    </form>
</div>
<div class="card">
    <table>
        <thead><tr><th>Nom</th><th>Parcelle</th><th>Culture</th><th>Début prévu</th><th>Statut</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($campagnes as $c)
            <tr>
                <td>{{ $c->nom }}</td>
                <td>{{ $c->parcelle?->nom }}</td>
                <td>{{ $c->culture?->nom }}</td>
                <td>{{ $c->date_debut_prevue?->format('d/m/Y') }}</td>
                <td>{{ $c->statut?->value ?? $c->statut }}</td>
                <td>
                    @if(($c->statut?->value ?? $c->statut) === 'planifiee')
                        <form method="POST" action="{{ route('campagnes.demarrer', [$exploitation, $c]) }}">@csrf <button class="btn" type="submit">Démarrer</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Aucune campagne.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
