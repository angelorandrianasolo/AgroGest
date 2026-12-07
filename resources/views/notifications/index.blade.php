@extends('layouts.app')
@section('content')
<div class="page-head reveal">
    <div>
        <div class="page-kicker">Compte</div>
        <h1>Notifications</h1>
        <p class="muted">Alertes métier (ex. stock critique) et notifications système.</p>
    </div>
    <div>
        <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="btn secondary" type="submit">Tout marquer comme lu</button></form>
    </div>
</div>

<div class="card flush reveal delay-1">
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Message</th><th>Statut</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($notifications as $n)
            @php $data = $n->data ?? []; @endphp
            <tr>
                <td>{{ $n->created_at?->format('d/m/Y H:i') }}</td>
                <td>
                    <strong>{{ $data['message'] ?? class_basename($n->type) }}</strong>
                    @if(isset($data['quantite_disponible']))<div class="muted" style="font-size:.82rem;">Quantité: {{ $data['quantite_disponible'] }} / seuil: {{ $data['seuil_alerte'] ?? '—' }}</div>@endif
                </td>
                <td>@if($n->read_at)<span class="badge">Lue</span>@else<span class="badge warn">Non lue</span>@endif</td>
                <td>
                    @if(!$n->read_at)
                        <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button class="btn sm secondary" type="submit">Marquer lue</button></form>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="table-empty">Aucune notification.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="padding:12px 20px;">{{ $notifications->links() }}</div>
</div>
@endsection
