@extends('layouts.app')
@section('content')
<h1>Parcelles — {{ $exploitation->nom }}</h1>
<div class="card">
    <h3>Nouvelle parcelle</h3>
    <form method="POST" action="{{ route('parcelles.store', $exploitation) }}">
        @csrf
        <div class="grid">
            <div><label>Code</label><input name="code" required></div>
            <div><label>Nom</label><input name="nom" required></div>
            <div><label>Superficie (ha)</label><input type="number" step="0.01" name="superficie" required></div>
            <div><label>Localisation</label><input name="localisation"></div>
        </div>
        <button class="btn" type="submit">Ajouter</button>
    </form>
</div>
<div class="card">
    <table>
        <thead><tr><th>Code</th><th>Nom</th><th>Superficie</th><th>Localisation</th><th>Statut</th></tr></thead>
        <tbody>
        @forelse($parcelles as $p)
            <tr><td>{{ $p->code }}</td><td>{{ $p->nom }}</td><td>{{ $p->superficie }}</td><td>{{ $p->localisation }}</td><td>{{ $p->statut }}</td></tr>
        @empty
            <tr><td colspan="5">Aucune parcelle.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
