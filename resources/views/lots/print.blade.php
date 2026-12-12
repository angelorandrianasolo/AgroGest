<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Étiquette lot {{ $lot->code_lot }}</title>
  <style>
    body{font-family:Arial,sans-serif;color:#1f2b22;margin:28px}.card{border:2px solid #1f4d36;border-radius:14px;padding:20px;max-width:760px}
    h1{margin:0 0 6px;font-size:28px}.muted{color:#5f6a61}.grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:16px}
    .box{border:1px solid #d9d6cc;border-radius:8px;padding:10px}.label{font-size:12px;color:#5f6a61;text-transform:uppercase}.val{font-size:16px;font-weight:700;margin-top:4px}
    .actions{margin-top:16px}.btn{display:inline-block;padding:10px 14px;border:1px solid #1f4d36;color:#1f4d36;text-decoration:none;border-radius:8px}
    @media print{.actions{display:none} body{margin:8mm}}
  </style>
</head>
<body>
  <div class="card">
    <div class="muted">{{ $exploitation->nom }} — Traçabilité lot / conditionnement</div>
    <h1>Lot {{ $lot->code_lot }}</h1>
    <div class="muted">Généré le {{ now()->format('d/m/Y H:i') }}</div>
    <div class="grid">
      <div class="box"><div class="label">Produit / Culture</div><div class="val">{{ $lot->recolte?->campagne?->culture?->nom ?: '—' }}</div></div>
      <div class="box"><div class="label">Campagne</div><div class="val">{{ $lot->recolte?->campagne?->nom ?: '—' }}</div></div>
      <div class="box"><div class="label">Parcelle</div><div class="val">{{ $lot->recolte?->campagne?->parcelle?->nom ?: '—' }}</div></div>
      <div class="box"><div class="label">Date conditionnement</div><div class="val">{{ $lot->date_conditionnement?->format('d/m/Y') ?: '—' }}</div></div>
      <div class="box"><div class="label">Quantité</div><div class="val">{{ rtrim(rtrim(number_format((float)$lot->quantite,3,',',' '),'0'),',') }} {{ $lot->unite?->symbole }}</div></div>
      <div class="box"><div class="label">Calibre / Qualité</div><div class="val">{{ $lot->calibre ?: '—' }} / {{ $lot->qualite ?: '—' }}</div></div>
      <div class="box"><div class="label">Écart</div><div class="val">{{ rtrim(rtrim(number_format((float)$lot->quantite_ecartee,3,',',' '),'0'),',') }} {{ $lot->unite?->symbole }} {{ $lot->motif_ecart ? '(' . $lot->motif_ecart . ')' : '' }}</div></div>
      <div class="box"><div class="label">Statut</div><div class="val">{{ $lot->statut }}</div></div>
    </div>
    @if($lot->notes)<div class="box" style="margin-top:10px;"><div class="label">Notes</div><div>{{ $lot->notes }}</div></div>@endif
  </div>
  <div class="actions"><a class="btn" href="#" onclick="window.print();return false;">Imprimer / Enregistrer en PDF</a></div>
</body>
</html>
