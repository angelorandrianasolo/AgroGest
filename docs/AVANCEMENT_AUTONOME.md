# Avancement autonome AgroGest

## État constaté (départ session)
- Base Laravel + Docker/MySQL fonctionnelle, migrations passées, seeders présents.
- Modules web/API noyau déjà présents (stocks, récoltes, campagnes, etc.) mais durcissement sécurité/métier incomplet sur plusieurs points.
- Tests initiaux passants (7) mais couverture insuffisante.

## Corrections / implémentations réalisées
- **Membres** : ajout d’un membre uniquement si utilisateur déjà inscrit (`users.email` existant, actif) ; refus des doublons ; pas de création de compte depuis ce flux. Protection contre suppression/désactivation du dernier gestionnaire actif (`ExploitationService::changerRole`).
- **Autorisations agents/campagnes** : ajout `User::peutSurCampagne()` et contrôles systématiques sur activités, observations, traitements, déclarations/résoumissions/annulations de récoltes, consommations de stock (web + API). Les agents ne voient que les campagnes affectées (listes filtrées).
- **Traitements/DAR** : refus si intrant non phytosanitaire invalide ou si `delai_avant_recolte_jours` manquant (aucune valeur inventée) ; snapshot + calcul `date_recolte_autorisee` conservés.
- **Récoltes** : workflow complété côté service/contrôleur/UI (déclarer, modifier en attente, valider, rejeter avec motif, corriger récolte validée avec motif en restant validée, resoumettre après rejet, annuler). Contrôle DAR à déclaration/validation/resoumission/correction. Historisation dans `historique_recoltes`.
- **Stocks** : contrôles d’appartenance exploitation/campagne maintenus, transaction + `lockForUpdate()` conservés, blocage stock négatif conservé, conversion d’unités compatible (même catégorie/facteur) avant calcul du delta.
- **Campagnes** : garde-fous de transition (démarrage seulement planifiée, terminaison seulement en cours), verrouillage parcelle conservé, unicité campagne en cours/parcelle (MySQL colonne générée + garde transactionnelle).
- **Finances** : accès web dashboard/finances limité aux gestionnaires/admin (données financières non exposées aux agents).
- **API** : contrôle permission agent sur déclaration récolte et consommation stock.
- **Migration** : garde SQLite pour la contrainte générée MySQL (tests).

## Tests exécutés (Docker)
- `docker compose exec -T app php artisan test` : **PASS** (11 tests, 16 assertions).
- Couverture ajoutée/vérifiée : isolation API (403 inter-exploitation, 401 non authentifié), DAR bloquant/autorisé, stock insuffisant/transactionnel, ajout membre existant uniquement + doublon refusé, refus désactivation dernier gestionnaire, agent non affecté bloqué (403), DAR manquant refusé.

## Fichiers modifiés/créés (principaux)
- Modifiés : `app/Models/User.php`, `app/Services/*`, `app/Http/Controllers/Web/*`, `app/Http/Controllers/Api/*`, `resources/views/*` (membres/récoltes/dashboard), `routes/web.php`, migration campagnes (compat test).
- Créés : `tests/Feature/AuthorizationRulesTest.php`, `docs/AVANCEMENT_AUTONOME.md`.

## Limites / restant à faire (transparent)
- UI/CRUD encore simples pour certains modules (pas de pagination/recherche/tri partout, pas d’édition complète de toutes les entités).
- API non exhaustive sur toutes les ressources (stocks/récoltes couverts).
- Pas de cache dédié avec invalidation explicite, pas d’audit_logs métier global, pas de jobs/notifications supplémentaires branchés sur tous les flux.
- Tests non exhaustifs sur tous les 20 cas demandés (cas critiques sécurité/DAR/stocks/membres couverts).
- Vérification Docker faite via tests/artisan en conteneur; stack déjà démarrée.

## Prochaines étapes sûres
- Ajouter tests workflow récolte (resoumission/correction/annulation) et tests rôle campagne.
- Ajouter pagination/filtres simples sur listes.
- Compléter README avec limites exactes et commandes.
- Commit final.
