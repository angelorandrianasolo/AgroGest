@extends('layouts.app')
@section('content')
<div class="page-head reveal"><div>
  <a class="back-link" href="{{ route('exploitations.show',$exploitation) }}">← Retour à l'exploitation</a>
  <div class="page-kicker">Commercial</div><h1>Ventes / bons de livraison — {{ $exploitation->nom }}</h1>
  <p class="muted">Enregistrez les ventes, bons de livraison et factures (quantité, prix unitaire, client, campagne/récolte).</p>
</div>
<div style="display:flex;gap:8px;"><a class="btn secondary" href="{{ route('ventes.export',$exploitation) }}">Exporter CSV</a></div>
</div>
<div class="card reveal delay-1"><div class="card-header"><h3>Nouvelle vente / document</h3></div>
<form method="POST" action="{{ route('ventes.store',$exploitation) }}" enctype="multipart/form-data">@csrf
<div class="grid">
  <div class="form-row"><label>Type document</label><select name="type_document">@foreach(['vente'=>'Vente','bon_livraison'=>'Bon de livraison','facture'=>'Facture'] as $k=>$v)<option value="{{$k}}">{{$v}}</option>@endforeach</select></div>
  <div class="form-row"><label>Date</label><input type="date" name="date_vente" value="{{ date('Y-m-d') }}" required></div>
  <div class="form-row"><label>Client</label><select name="client_id"><option value="">—</option>@foreach($clients as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Campagne</label><select name="campagne_id"><option value="">—</option>@foreach($campagnes as $c)<option value="{{$c->id}}">{{$c->nom}}</option>@endforeach</select></div>
  <div class="form-row"><label>Récolte (optionnel)</label><select name="recolte_id"><option value="">—</option>@foreach($recoltes as $r)<option value="{{$r->id}}">#{{$r->id}} {{ $r->campagne?->nom }} ({{ $r->date_recolte?->format('d/m') }})</option>@endforeach</select></div>
  <div class="form-row"><label>Produit</label><input name="produit" required placeholder="Tomate, laitue..."></div>
  <div class="form-row"><label>Quantité</label><input type="number" step="0.001" min="0.001" name="quantite" required></div>
  <div class="form-row"><label>Unité</label><select name="unite_id"><option value="">—</option>@foreach($unites as $u)<option value="{{$u->id}}">{{$u->symbole}}</option>@endforeach</select></div>
  <div class="form-row"><label>Prix unitaire (Ar)</label><input type="number" step="0.01" min="0" name="prix_unitaire"></div>
  <div class="form-row"><label>Montant total (Ar)</label><input type="number" step="0.01" min="0" name="montant_total" placeholder="Auto si vide"></div>
  <div class="form-row"><label>Statut</label><select name="statut">@foreach(['brouillon','confirmee','livree','payee','annulee'] as $s)<option value="{{$s}}" @selected($s==='confirmee')>{{$s}}</option>@endforeach</select></div>
  <div class="form-row"><label>Mode paiement</label><input name="mode_paiement" placeholder="Espèces, mobile money..."></div>
</div>
<div class="form-row"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
<div class="form-row"><label>Photo (preuve / produit, optionnelle)</label><input type="file" name="photo" accept="image/*" data-preview><img data-preview-img style="display:none;margin-top:8px;max-height:140px;border-radius:12px;border:1px solid var(--line);"/></div>
<div class="form-row"><label><input type="checkbox" name="enregistrer_recette" value="1" checked> Créer aussi une recette financière (si confirmée/livrée/payée)</label></div>
<div class="actions"><button class="btn">Enregistrer</button></div></form></div>
<div class="card reveal delay-2" style="margin-top:14px;"><div class="card-header"><h3>Historique des ventes</h3></div>
<div class="table-wrap"><table><thead><tr><th>Photo</th><th>Date</th><th>Document</th><th>Client</th><th>Produit</th><th>Qté</th><th>Montant</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
@forelse($ventes as $v)
<tr><td>@if($v->photo)<img class="photo-thumb" src="{{ asset('storage/'.$v->photo) }}" data-lightbox="{{ asset('storage/'.$v->photo) }}" data-caption="Vente {{ $v->numero_document }}">@else<span class="photo-empty">—</span>@endif</td><td>{{ $v->date_vente?->format('d/m/Y') }}</td><td><strong>{{ $v->numero_document }}</strong><div class="muted">{{ str_replace('_',' ',$v->type_document) }}</div></td><td>{{ $v->client?->nom ?: '—' }}</td><td>{{ $v->produit }}<div class="muted">{{ $v->campagne?->nom }}</div></td><td>{{ rtrim(rtrim(number_format((float)$v->quantite,3,',',' '),'0'),',') }} {{ $v->unite?->symbole }}</td><td>{{ number_format((float)$v->montant_total,0,',',' ') }} Ar</td><td><span class="badge {{ in_array($v->statut,['payee','livree','confirmee'])?'validee':($v->statut==='annulee'?'annulee':'en_attente') }}">{{ $v->statut }}</span></td>
<td style="display:flex;gap:6px;flex-wrap:wrap;"><a class="btn secondary sm" href="{{ route('ventes.print',[$exploitation,$v]) }}" target="_blank">Imprimer/BL</a>@if(auth()->user()->estGestionnaire($exploitation->id))<form method="POST" action="{{ route('ventes.destroy',[$exploitation,$v]) }}" data-confirm="Archiver cette vente ? Elle sera marquée annulée." data-confirm-title="Archiver la vente">@csrf<button class="btn danger sm">Archiver</button></form>@endif</td></tr>
@empty<tr><td colspan="9" class="table-empty">Aucune vente enregistrée.</td></tr>@endforelse
</tbody></table></div><div style="margin-top:10px;">{{ $ventes->links() }}</div></div>
@endsection
