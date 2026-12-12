<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ strtoupper(str_replace('_',' ',$vente->type_document)) }} {{ $vente->numero_document }}</title>
  <style>
    body{font-family:Arial,sans-serif;color:#1f2b22;margin:32px;line-height:1.45}
    .head{display:flex;justify-content:space-between;gap:20px;border-bottom:2px solid #d9d6cc;padding-bottom:16px;margin-bottom:20px}
    h1{margin:0;font-size:28px} .muted{color:#5f6a61}
    .box{border:1px solid #d9d6cc;border-radius:10px;padding:14px;margin-bottom:14px}
    table{width:100%;border-collapse:collapse;margin-top:12px} th,td{padding:10px;border-bottom:1px solid #e7e4da;text-align:left}
    .total{font-size:20px;font-weight:700;text-align:right;margin-top:14px}
    .actions{margin-top:20px} .btn{display:inline-block;padding:10px 14px;border:1px solid #1f4d36;color:#1f4d36;text-decoration:none;border-radius:8px}
    @media print{.actions{display:none} body{margin:10mm}}
  </style>
</head>
<body>
  <div class="head">
    <div>
      <div class="muted">{{ $exploitation->nom }}</div>
      <h1>{{ $vente->type_document === 'bon_livraison' ? 'Bon de livraison' : ($vente->type_document === 'facture' ? 'Facture' : 'Vente') }}</h1>
      <div class="muted">N° {{ $vente->numero_document }}</div>
    </div>
    <div style="text-align:right">
      <div><strong>Date :</strong> {{ $vente->date_vente?->format('d/m/Y') }}</div>
      <div><strong>Statut :</strong> {{ $vente->statut }}</div>
      <div><strong>Campagne :</strong> {{ $vente->campagne?->nom ?: '—' }}</div>
      <div><strong>Lot :</strong> {{ $vente->lot?->code_lot ?: '—' }}</div>
    </div>
  </div>

  <div class="box">
    <strong>Client</strong><br>
    {{ $vente->client?->nom ?: '—' }}<br>
    <span class="muted">{{ $vente->client?->adresse }} {{ $vente->client?->telephone }} {{ $vente->client?->email }}</span>
  </div>

  <table>
    <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Montant</th></tr></thead>
    <tbody>
      <tr>
        <td>{{ $vente->produit }}</td>
        <td>{{ rtrim(rtrim(number_format((float)$vente->quantite,3,',',' '),'0'),',') }} {{ $vente->unite?->symbole }}</td>
        <td>{{ number_format((float)$vente->prix_unitaire,0,',',' ') }} Ar</td>
        <td>{{ number_format((float)$vente->montant_total,0,',',' ') }} Ar</td>
      </tr>
    </tbody>
  </table>

  <div class="total">Total : {{ number_format((float)$vente->montant_total,0,',',' ') }} Ar</div>
  @if($vente->notes)<div class="box" style="margin-top:16px;"><strong>Notes</strong><br>{{ $vente->notes }}</div>@endif
  <div class="muted" style="margin-top:24px;">Document généré par AgroGest — {{ now()->format('d/m/Y H:i') }}</div>
  <div class="actions"><a class="btn" href="#" onclick="window.print();return false;">Imprimer / Enregistrer en PDF</a></div>
</body>
</html>
