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


## Mise à jour 2026-12-07 (compléments cahier/première conversation)
- Ajout livrables/docs : `docs/SCHEMA_ER.md`, copie `docs/diagramme-donnees-agrogest.drawio`, `docs/RAPPORT_TECHNIQUE.md` (base rapport 15–25 pages), README complété (worker queue, storage link, comptes, module personnel, limites).
- Sécurité/traçabilité : middleware `exploitation.access` journalise les accès refusés; API routes sous `auth:sanctum` + `exploitation.access`; audit service branché sur actions sensibles (stocks, récoltes, traitements, campagnes, finances, membres, prévisions, rapport async).
- Métier : contre-mouvement d'annulation stock (transactionnel, anti double annulation), garde anti-conflit prévision identique, terminaison campagne (UI/service), photo étiquette intrant (upload image).
- UX : filtres/pagination sur listes principales, bannière photo dashboard/exploitations (Unsplash), interactions (confirmation, auto-hide alert), pagination stylée.
- Module personnel : Rapport de campagne (KPI + export CSV + déclenchement Job queue).
- Démo : seeder enrichi (parcelle, campagne, affectation agent, activité, observation, prévision, récolte en attente, finances).
- Tests exécutés: `docker compose exec -T app php artisan test` => 11 passed, 16 assertions.
- Contraintes respectées: pas de push, pas de commande destructive DB, pas de secrets commis.

## Itération 2026-12-07 (menus manquants + compléments finaux)
- Menus ajoutés : Recherche globale, Cultures, Unités de mesure, Notifications, Profil utilisateur, Administration utilisateurs (admin plateforme).
- Tri/ordre ajoutés aux listes : parcelles, campagnes, activités, observations, traitements, récoltes, finances, prévisions, membres, mouvements stock.
- API complétée : parcelles/campagnes (GET/POST) avec Sanctum + `exploitation.access` + ressources JSON.
- Rapport : `docs/RAPPORT_TECHNIQUE.md` mis à jour + `docs/RAPPORT_TECHNIQUE.html` exportable (impression navigateur en PDF).
- Tests : `docker compose exec -T app php artisan test` => 14 passed (26 assertions).

## Restant côté étudiant (cahier)
- Personnaliser les données de démo (noms/exploitations/scénarios/quantités) — exigence explicite du cahier.
- Ouvrir `docs/RAPPORT_TECHNIQUE.html`, ajouter captures et exporter en PDF 15–25 pages.
- Optionnel selon attentes jury : étendre encore l’API et ajouter tests E2E/concurrence multi-process.

## Finalisation 2026-12-08 (MVP modules existants)
- CRUD/édition web finalisés pour modules existants : exploitation (édition), parcelles, campagnes, activités, observations, finances, intrants/stocks (seuil/actif/DAR), cultures, unités. Traitements phytosanitaires conservés en **non modifiables** (traçabilité DAR/snapshot) avec message explicite.
- Dashboard complété selon cahier : campagnes actives, unités de production/parcelles, état des stocks + alertes, dépenses/recettes/marge (gestionnaire), activités récentes + 2 indicateurs calculés (quantité récoltée validée, taux de validation récoltes). Cache dashboard versionné (TTL 60s) + invalidation sur mutations clés.
- API tenant/Sanctum complétée : ajout PUT parcelles/campagnes (auth + exploitation.access + contrôle gestionnaire + audit).
- Permissions/traçabilité : contrôle observation agent aligné sur permission campagne `peut_enregistrer_activites`; audit ajouté sur créations/modifications des modules finalisés.
- Robustesse : `docker/php/entrypoint.sh` génère `APP_KEY` si absent (bootstrap plus sûr).
- Tests exécutés : `docker compose exec -T app php artisan test` => 17 passed (37 assertions).

## Limites restantes (à finaliser côté étudiant / soutenance)
- Personnaliser les données de démo (noms, quantités, scénarios) — exigence du cahier.
- Ajouter captures + exporter le rapport `docs/RAPPORT_TECHNIQUE.html` en PDF 15–25 pages.
- Optionnel jury : étendre API à d’autres ressources métier et ajouter tests E2E/concurrence multi-process réels.
