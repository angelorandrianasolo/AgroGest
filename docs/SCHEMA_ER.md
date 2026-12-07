# Schéma de données (ER) - AgroGest

Source de référence :
- `docs/diagramme-donnees-agrogest.drawio` (copie du diagramme de modélisation)
- `docs/phase-2/01-dictionnaire-de-donnees.md` (dictionnaire de données)
- `docs/phase-2/02-relations-eloquent.md` (relations)

## Entités métier (principales)
- **users** : comptes utilisateurs (admin plateforme ou utilisateur exploitation).
- **exploitations** : tenant SaaS (ferme/exploitation).
- **exploitation_user** : appartenance utilisateur ↔ exploitation + rôle (`gestionnaire`/`agent`) + statut.
- **parcelles** : unités de production rattachées à une exploitation.
- **cultures** : référentiel des cultures.
- **campagnes** : cycle de production (parcelle + culture + dates + statut).
- **campagne_user** : affectation d’un agent à une campagne + permissions (activités, traitements, récoltes).
- **intrants** : intrants/produits (phytosanitaire ou non, DAR, unité).
- **stocks** : stock courant par intrant/exploitation.
- **mouvements_stock** : historique immuable des mouvements (entrée/sortie/consommation/ajustements, contre-mouvement).
- **activites** : travaux réalisés sur campagne.
- **observations_campagne** : observations terrain.
- **traitements** : traitements phytosanitaires (snapshot produit/substance/DAR, date récolte autorisée).
- **recoltes** : déclarations de récolte avec workflow de validation.
- **historique_recoltes** : historique immuable des actions/changements sur récoltes.
- **previsions_recolte** : prévisions versionnées par campagne.
- **operations_financieres** : recettes/dépenses par campagne.
- **audit_logs** : journal des actions sensibles.
- **notifications / jobs / cache / sessions / personal_access_tokens** : tables techniques Laravel.

## Cardinalités (résumé)
- Exploitation 1—N Parcelles / Campagnes / Intrants / Stocks / Activités / Traitements / Récoltes / Opérations / Audit logs.
- User N—N Exploitation via `exploitation_user` (rôle, statut).
- User N—N Campagne via `campagne_user` (permissions).
- Parcelle 1—N Campagnes (mais **une seule campagne en_cours** par parcelle).
- Campagne 1—N Activités, Observations, Traitements, Mouvements stock, Récoltes, Prévisions, Opérations.
- Intrant 1—1 Stock (par exploitation) ; Intrant 1—N Mouvements via Stock.
- Stock 1—N MouvementsStock.
- Récolte 1—N HistoriqueRecoltes.
- MouvementStock 0..1—N contre-mouvements (`mouvement_origine_id`).

## Règles d’intégrité clés
- Toutes les données métier portent `exploitation_id` (isolation SaaS).
- Clés composites utilisées pour empêcher les incohérences inter-exploitation (campagne/parcelle/exploitation).
- `mouvements_stock`, `historique_recoltes`, `audit_logs` : traçabilité (pas de suppression métier courante).
- Contrainte métier : campagne `en_cours` unique par parcelle (MySQL + garde transactionnelle).
