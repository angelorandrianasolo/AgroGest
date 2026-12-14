@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Module</div>
  <h1>Élevage — {{ $exploitation->nom }}</h1>
  <p class="muted">Suivi des troupeaux/lots animaux, soins sanitaires, alimentation et productions (lait/œufs/viande). Relié à l’exploitation et à la traçabilité.</p>
</div></div>

<div class="stats-grid reveal delay-1">
  <div class="stat"><div class="stat-label">Troupeaux / lots</div><div class="stat-value" data-count="{{ $stats['troupeaux'] }}">{{ $stats['troupeaux'] }}</div></div>
  <div class="stat"><div class="stat-label">Effectif total</div><div class="stat-value" data-count="{{ $stats['effectif'] }}">{{ $stats['effectif'] }}</div></div>
  <div class="stat"><div class="stat-label">Soins enregistrés</div><div class="stat-value" data-count="{{ $stats['soins'] }}">{{ $stats['soins'] }}</div></div>
  <div class="stat"><div class="stat-label">Production cumulée</div><div class="stat-value">{{ rtrim(rtrim(number_format($stats['production'],3,',',' '),'0'),',') }}</div></div>
</div>

<div class="grid-2 reveal delay-2">
  <div class="card">
    <div class="card-header"><div><h3>Nouveau troupeau / lot</h3><p class="card-sub">Ex. vaches laitières, poules pondeuses, chèvres.</p></div></div>
    <form enctype="multipart/form-data" method="POST" action="{{ route('elevage.troupeaux.store',$exploitation) }}" enctype="multipart/form-data">@csrf
      <div class="grid">
        <div class="form-row"><label>Nom du lot</label><input name="nom" required placeholder="Ex. Lot poules pondeuses A"></div>
        <div class="form-row"><label>Espèce</label><select name="espece">@foreach(['bovin','ovin','caprin','volaille','porcin','autre'] as $e)<option value="{{$e}}">{{$e}}</option>@endforeach</select></div>
        <div class="form-row"><label>Race (optionnel)</label><input name="race"></div>
        <div class="form-row"><label>Effectif</label><input type="number" min="0" name="effectif" value="0" required></div>
        <div class="form-row"><label>Date d'entrée</label><input type="date" name="date_entree" value="{{ date('Y-m-d') }}"></div>
        <div class="form-row"><label>Statut</label><select name="statut">@foreach(['actif','vendu','reforme','archive'] as $st)<option value="{{$st}}">{{$st}}</option>@endforeach</select></div>
      </div>
      <div class="form-row"><label>Photo (optionnel)</label><input type="file" name="photo" accept="image/*"></div>
      <div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <div class="actions"><button class="btn">Enregistrer le troupeau</button></div>
    </form>
  </div>

  <div class="card">
    <div class="card-header"><div><h3>Enregistrer un soin / santé</h3><p class="card-sub">Vaccination, traitement, vermifuge, suivi vétérinaire.</p></div></div>
    <form enctype="multipart/form-data" method="POST" action="{{ route('elevage.soins.store',$exploitation) }}" enctype="multipart/form-data">@csrf
      <div class="grid">
        <div class="form-row"><label>Troupeau</label><select name="troupeau_id" required>@foreach($troupeaux as $t)<option value="{{$t->id}}">{{$t->nom}} ({{$t->espece}})</option>@endforeach</select></div>
        <div class="form-row"><label>Type de soin</label><select name="type_soin">@foreach(['vaccination','traitement','deparasitage','controle','autre'] as $s)<option value="{{$s}}">{{$s}}</option>@endforeach</select></div>
        <div class="form-row"><label>Date</label><input type="date" name="date_soin" value="{{ date('Y-m-d') }}" required></div>
        <div class="form-row"><label>Produit / médicament</label><input name="produit"></div>
        <div class="form-row"><label>Vétérinaire</label><input name="veterinaire"></div>
        <div class="form-row"><label>Délai de retrait (jours)</label><input type="number" min="0" name="delai_retrait_jours" value="0"></div>
        <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout"></div>
        <div class="form-row"><label>Photo preuve (optionnel)</label><input type="file" name="photo" accept="image/*"></div>
      </div>
      <div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <div class="actions"><button class="btn secondary">Enregistrer le soin</button></div>
    </form>
  </div>
</div>

<div class="grid-2 reveal delay-3" style="margin-top:14px;">
  <div class="card">
    <div class="card-header"><div><h3>Alimentation</h3></div></div>
    <form enctype="multipart/form-data" method="POST" action="{{ route('elevage.alimentations.store',$exploitation) }}">@csrf
      <div class="grid">
        <div class="form-row"><label>Troupeau</label><select name="troupeau_id" required>@foreach($troupeaux as $t)<option value="{{$t->id}}">{{$t->nom}}</option>@endforeach</select></div>
        <div class="form-row"><label>Date</label><input type="date" name="date_alimentation" value="{{ date('Y-m-d') }}" required></div>
        <div class="form-row"><label>Quantité</label><input type="number" step="0.001" min="0.001" name="quantite" required></div>
        <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
        <div class="form-row"><label>Coût (Ar)</label><input type="number" step="0.01" min="0" name="cout"></div>
      </div>
      <div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <div class="actions"><button class="btn ghost">Ajouter</button></div>
    </form>
  </div>
  <div class="card">
    <div class="card-header"><div><h3>Production animale</h3><p class="card-sub">Lait, œufs, viande, miel...</p></div></div>
    <form enctype="multipart/form-data" method="POST" action="{{ route('elevage.productions.store',$exploitation) }}">@csrf
      <div class="grid">
        <div class="form-row"><label>Troupeau</label><select name="troupeau_id" required>@foreach($troupeaux as $t)<option value="{{$t->id}}">{{$t->nom}}</option>@endforeach</select></div>
        <div class="form-row"><label>Produit</label><select name="type_produit">@foreach(['lait','oeufs','viande','miel','autre'] as $p)<option value="{{$p}}">{{$p}}</option>@endforeach</select></div>
        <div class="form-row"><label>Date</label><input type="date" name="date_production" value="{{ date('Y-m-d') }}" required></div>
        <div class="form-row"><label>Quantité</label><input type="number" step="0.001" min="0.001" name="quantite" required></div>
        <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
        <div class="form-row"><label>Prix unitaire (Ar)</label><input type="number" step="0.01" min="0" name="prix_unitaire"></div>
      </div>
      <div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <div class="actions"><button class="btn">Enregistrer la production</button></div>
    </form>
  </div>
</div>

<div class="card reveal delay-4" style="margin-top:14px;">
  <div class="card-header"><h3>Troupeaux</h3></div>
  <div class="table-wrap"><table><thead><tr><th>Lot</th><th>Espèce</th><th>Effectif</th><th>Statut</th><th>Suivi</th><th>Actions</th></tr></thead><tbody>
    @forelse($troupeaux as $t)
      <tr>
        <td><div style="display:flex;gap:10px;align-items:center;">@if($t->photo)<img src="{{ asset('storage/'.$t->photo) }}" alt="{{ $t->nom }}" style="width:44px;height:44px;object-fit:cover;border-radius:10px;border:1px solid var(--line);">@endif<div><strong>{{ $t->nom }}</strong><div class="muted">{{ $t->race }}</div></div></div></td>
        <td>{{ $t->espece }}</td><td>{{ $t->effectif }}</td>
        <td><span class="badge {{ $t->statut==='actif'?'validee':'en_attente' }}">{{ $t->statut }}</span></td>
        <td class="muted">{{ $t->soins_count }} soin(s) · {{ $t->productions_count }} prod.</td>
        <td>@if(auth()->user()->estGestionnaire($exploitation->id))
          <details><summary>Modifier</summary>
            <form method="POST" action="{{ route('elevage.troupeaux.update',[$exploitation,$t]) }}" enctype="multipart/form-data" style="margin-top:8px;min-width:260px;">@csrf
              <div class="form-row"><label>Nom</label><input name="nom" value="{{ $t->nom }}" required></div>
              <div class="form-row"><label>Espèce</label><select name="espece">@foreach(['bovin','ovin','caprin','volaille','porcin','autre'] as $e)<option value="{{$e}}" @selected($t->espece===$e)>{{$e}}</option>@endforeach</select></div>
              <div class="form-row"><label>Effectif</label><input type="number" min="0" name="effectif" value="{{ $t->effectif }}"></div>
              <div class="form-row"><label>Statut</label><select name="statut">@foreach(['actif','vendu','reforme','archive'] as $st)<option value="{{$st}}" @selected($t->statut===$st)>{{$st}}</option>@endforeach</select></div>
              <div class="form-row"><label>Photo</label><input type="file" name="photo" accept="image/*"></div>
              <div class="actions"><button class="btn sm">Enregistrer</button></div>
            </form>
            <form method="POST" action="{{ route('elevage.troupeaux.destroy',[$exploitation,$t]) }}" data-confirm="Archiver ce troupeau ?" data-confirm-title="Archiver le troupeau" style="margin-top:8px;">@csrf<button class="btn danger sm">Archiver</button></form>
          </details>
        @endif</td>
      </tr>
    @empty<tr><td colspan="6" class="table-empty">Aucun troupeau enregistré.</td></tr>@endforelse
  </tbody></table></div>
  <div style="margin-top:10px;">{{ $troupeaux->links() }}</div>
</div>

<div class="grid-2 reveal delay-4" style="margin-top:14px;">
  <div class="card"><div class="card-header"><h3>Derniers soins</h3></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Troupeau</th><th>Soin</th><th>Retrait</th></tr></thead><tbody>
    @forelse($soins as $s)<tr><td>{{ $s->date_soin?->format('d/m/Y') }}</td><td>{{ $s->troupeau?->nom }}</td><td>{{ $s->type_soin }}<div class="muted">{{ $s->produit }}</div></td><td>@if($s->date_fin_retrait)<span class="badge {{ $s->date_fin_retrait->isFuture() ? 'annulee':'validee' }}">jusqu'au {{ $s->date_fin_retrait->format('d/m/Y') }}</span>@else<span class="muted">—</span>@endif</td></tr>@empty<tr><td colspan="4" class="table-empty">Aucun soin.</td></tr>@endforelse
  </tbody></table></div></div>
  <div class="card"><div class="card-header"><h3>Dernières productions</h3></div><div class="table-wrap"><table><thead><tr><th>Photo</th><th>Date</th><th>Troupeau</th><th>Produit</th><th>Quantité</th></tr></thead><tbody>
    @forelse($productions as $p)<tr><td>{{ $p->date_production?->format('d/m/Y') }}</td><td>{{ $p->troupeau?->nom }}</td><td>{{ $p->type_produit }}</td><td>{{ rtrim(rtrim(number_format((float)$p->quantite,3,',',' '),'0'),',') }} {{ $p->unite?->symbole }}</td></tr>@empty<tr><td colspan="4" class="table-empty">Aucune production.</td></tr>@endforelse
  </tbody></table></div></div>
</div>
@endsection
