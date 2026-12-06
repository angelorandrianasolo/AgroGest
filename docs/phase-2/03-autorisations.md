# AgroGest — Règles d'autorisation, rôles et isolation

> Phase 2 — proposition. Aucune Policy n'est encore créée.

---

## 1. Trois niveaux à ne pas confondre

| Niveau | Question | Mécanisme |
|---|---|---|
| Authentification | Qui es-tu ? | session web / token Sanctum |
| Rôle global | Es-tu administrateur de la plateforme ? | `users.is_platform_admin` |
| Rôle dans une exploitation | Que peux-tu faire dans **cette** ferme ? | `exploitation_user.role` + `statut` |
| Permission de campagne | Que peux-tu faire dans **cette** campagne ? | `campagne_user` + booléens |

Un utilisateur peut être `gestionnaire` dans une exploitation et `agent` dans une autre. Le rôle n'est donc **jamais** stocké sur `users`.

---

## 2. Les trois profils

### 2.1 Administrateur plateforme

- Compte global : `is_platform_admin = true`.
- Gère les comptes (activation, suspension), les référentiels (`cultures`, `unites_mesure`) et la supervision.
- Peut suspendre une exploitation.
- Consulte les journaux techniques (`audit_logs`).
- **N'a aucun accès métier automatique** aux parcelles, campagnes, stocks, récoltes ou finances d'une exploitation.
- S'il est explicitement membre d'une exploitation, il agit alors avec son rôle de membre (`gestionnaire` ou `agent`), pas avec son statut d'administrateur.

### 2.2 Gestionnaire (`gestionnaire`)

Libellé interface : **« Responsable d'exploitation »**.

- Gère l'exploitation, ses membres, ses parcelles et ses campagnes.
- Gère les intrants et les stocks (entrées, sorties, ajustements).
- Enregistre les traitements et contrôle le DAR.
- Déclare, valide, rejette, corrige et annule les récoltes.
- Crée les prévisions versionnées.
- Saisit et consulte les dépenses et recettes.
- Accède au tableau de bord complet.
- Peut affecter des agents aux campagnes et définir leurs permissions.

### 2.3 Agent / technicien (`agent`)

- Voit uniquement les campagnes auxquelles il est **affecté et actif**.
- Peut enregistrer des activités et des observations si `peut_enregistrer_activites = true`.
- Peut enregistrer des traitements si `peut_enregistrer_traitements = true`.
- Peut déclarer des récoltes si `peut_declarer_recoltes = true`.
- Peut consommer du stock **uniquement** via une activité ou un traitement autorisé.
- Peut modifier ou corriger **ses propres** récoltes tant qu'elles sont `en_attente` ou `rejetee`.
- **Ne peut pas** valider, rejeter, annuler ou corriger une récolte validée.
- **Ne peut pas** gérer les membres, les parcelles, les campagnes, les intrants, les entrées de stock, les finances ou les prévisions.

---

## 3. Matrice des permissions

Légende : ✅ autorisé · ❌ interdit · 🔶 autorisé sous condition.

| Action | Administrateur | Gestionnaire | Agent |
|---|---|---|---|
| Créer une exploitation | ✅ (devient gestionnaire de celle-ci) | ✅ | ✅ (devient gestionnaire de celle-ci) |
| Voir une exploitation | ❌ sauf membre | ✅ | ✅ (informations limitées) |
| Modifier une exploitation | ❌ sauf membre | ✅ | ❌ |
| Suspendre / archiver une exploitation | ✅ | ❌ | ❌ |
| Gérer les comptes globaux | ✅ | ❌ | ❌ |
| Gérer les référentiels cultures / unités | ✅ | ❌ | ❌ |
| Ajouter un membre existant | ❌ | ✅ | ❌ |
| Changer le rôle / statut d'un membre | ❌ | ✅ (sauf dernier gestionnaire) | ❌ |
| Voir les membres | ❌ sauf membre | ✅ | ✅ (liste limitée) |
| Créer / modifier / archiver une parcelle | ❌ | ✅ | ❌ |
| Voir les parcelles | ❌ sauf membre | ✅ | ✅ (campagnes affectées) |
| Créer / modifier une campagne | ❌ | ✅ | ❌ |
| Démarrer / terminer / annuler une campagne | ❌ | ✅ | ❌ |
| Affecter un agent à une campagne | ❌ | ✅ | ❌ |
| Voir une campagne | ❌ | ✅ (toutes) | 🔶 (affectation active) |
| Enregistrer une activité | ❌ | ✅ | 🔶 `peut_enregistrer_activites` |
| Enregistrer une observation | ❌ | ✅ | 🔶 `peut_enregistrer_activites` |
| Gérer les intrants | ❌ | ✅ | ❌ |
| Entrée / sortie / ajustement de stock | ❌ | ✅ | ❌ |
| Consommation de stock | ❌ | ✅ | 🔶 via activité/traitement autorisé |
| Enregistrer un traitement | ❌ | ✅ | 🔶 `peut_enregistrer_traitements` |
| Voir les traitements et le DAR | ❌ | ✅ | 🔶 campagne affectée |
| Déclarer une récolte | ❌ | ✅ | 🔶 `peut_declarer_recoltes` |
| Modifier sa récolte `en_attente` / `rejetee` | ❌ | ✅ (auteur) | 🔶 (auteur) |
| Valider / rejeter une récolte | ❌ | ✅ | ❌ |
| Corriger une récolte `validee` | ❌ | ✅ + audit | ❌ |
| Annuler une récolte | ❌ | ✅ + audit | ❌ |
| Créer une prévision | ❌ | ✅ | ❌ |
| Voir les prévisions | ❌ | ✅ | 🔶 campagne affectée |
| Voir / saisir les finances | ❌ | ✅ | ❌ |
| Tableau de bord complet | ❌ | ✅ | 🔶 indicateurs de ses campagnes |
| Voir les logs techniques | ✅ (tous) | ✅ (sa ferme) | ❌ |
| Utiliser l'API | ✅ (selon rôle) | ✅ | ✅ (selon permissions) |

> 🔶 = la Policy vérifie **côté serveur** l'adhésion active, l'affectation active et la permission. Masquer un bouton en Blade ne suffit jamais.

---

## 4. Méthodes utiles sur `User`

Ces méthodes centralisent les vérifications et évitent de dupliquer la logique dans les Policies.

```php
public function membreDe(int $exploitationId): ?ExploitationUser
{
    return $this->membres()
        ->where('exploitation_id', $exploitationId)
        ->where('statut', StatutMembre::Actif)
        ->first();
}

public function estMembreActif(int $exploitationId): bool
{
    return $this->membreDe($exploitationId) !== null;
}

public function estGestionnaire(int $exploitationId): bool
{
    return $this->membreDe($exploitationId)?->role === RoleExploitation::Gestionnaire;
}

public function estAgent(int $exploitationId): bool
{
    return $this->membreDe($exploitationId)?->role === RoleExploitation::Agent;
}

public function affectationActive(int $campagneId): ?CampagneUser
{
    return $this->affectations()
        ->where('campagne_id', $campagneId)
        ->where('actif', true)
        ->first();
}

public function peutSurCampagne(Campagne $campagne, string $permission): bool
{
    if ($this->estGestionnaire($campagne->exploitation_id)) {
        return true;
    }

    $affectation = $this->affectationActive($campagne->id);

    return $affectation !== null
        && $affectation->{$permission} === true;
}
```

Un service `CampagneAccessService` encapsule les mêmes règles pour les contrôleurs, les API et les tests.

---

## 5. Policies

### 5.1 `ExploitationPolicy`

| Méthode | Règle |
|---|---|
| `viewAny` | authentifié |
| `view` | membre actif (ou administrateur plateforme ? **non**, sauf membre) |
| `create` | tout utilisateur actif (le créateur devient gestionnaire) |
| `update` | gestionnaire actif |
| `manageMembers` | gestionnaire actif |
| `suspend` | administrateur plateforme uniquement |
| `archive` | gestionnaire actif, et aucune campagne `en_cours` |

### 5.2 `ParcellePolicy`

| Méthode | Règle |
|---|---|
| `viewAny` | membre actif |
| `view` | membre actif |
| `create` | gestionnaire actif |
| `update` | gestionnaire actif |
| `archive` | gestionnaire actif, aucune campagne `en_cours` |

### 5.3 `CampagnePolicy` — extrait

```php
class CampagnePolicy
{
    public function viewAny(User $user): bool
    {
        return true; // la liste est filtrée par le tenant et le rôle
    }

    public function view(User $user, Campagne $campagne): bool
    {
        if (! $user->estMembreActif($campagne->exploitation_id)) {
            return false;
        }

        if ($user->estGestionnaire($campagne->exploitation_id)) {
            return true;
        }

        return $user->affectationActive($campagne->id) !== null;
    }

    public function create(User $user, Exploitation $exploitation): bool
    {
        return $user->estGestionnaire($exploitation->id);
    }

    public function update(User $user, Campagne $campagne): bool
    {
        return $user->estGestionnaire($campagne->exploitation_id);
    }

    public function start(User $user, Campagne $campagne): bool
    {
        return $user->estGestionnaire($campagne->exploitation_id);
    }

    public function finish(User $user, Campagne $campagne): bool
    {
        return $user->estGestionnaire($campagne->exploitation_id);
    }

    public function assignAgent(User $user, Campagne $campagne): bool
    {
        return $user->estGestionnaire($campagne->exploitation_id);
    }

    public function delete(User $user, Campagne $campagne): bool
    {
        return false; // jamais de suppression, utilisation de statut annulee
    }
}
```

### 5.4 `ActivitePolicy` / `ObservationCampagnePolicy`

| Méthode | Règle |
|---|---|
| `view` | `CampagnePolicy::view` |
| `create` | gestionnaire **ou** agent avec `peut_enregistrer_activites` |
| `update` | gestionnaire actif |
| `delete` | gestionnaire actif (ou jamais, voir D6) |

### 5.5 `TraitementPolicy`

| Méthode | Règle |
|---|---|
| `viewAny` | membre actif (liste filtrée) |
| `view` | `CampagnePolicy::view` |
| `create` | gestionnaire **ou** agent avec `peut_enregistrer_traitements` |
| `update` | gestionnaire actif uniquement + audit (correction du DAR) |
| `delete` | **false** |

### 5.6 `RecoltePolicy` — extrait

```php
class RecoltePolicy
{
    public function view(User $user, Recolte $recolte): bool
    {
        return Gate::forUser($user)
            ->allows('view', $recolte->campagne);
    }

    public function create(User $user, Campagne $campagne): bool
    {
        return $user->peutSurCampagne($campagne, 'peut_declarer_recoltes')
            || $user->estGestionnaire($campagne->exploitation_id);
    }

    public function update(User $user, Recolte $recolte): bool
    {
        // l'auteur peut modifier en_attente / rejetee
        if ($recolte->estModifiablePar($user)) {
            return true;
        }

        // le gestionnaire peut toujours intervenir, mais la correction d'une
        // récolte validée passe par correct() avec motif et historique.
        return $user->estGestionnaire($recolte->exploitation_id);
    }

    public function validate(User $user, Recolte $recolte): bool
    {
        return $user->estGestionnaire($recolte->exploitation_id);
    }

    public function reject(User $user, Recolte $recolte): bool
    {
        return $user->estGestionnaire($recolte->exploitation_id);
    }

    public function correct(User $user, Recolte $recolte): bool
    {
        return $user->estGestionnaire($recolte->exploitation_id)
            && $recolte->statut === StatutRecolte::Validee;
    }

    public function cancel(User $user, Recolte $recolte): bool
    {
        return $user->estGestionnaire($recolte->exploitation_id);
    }

    public function delete(User $user, Recolte $recolte): bool
    {
        return false;
    }
}
```

### 5.7 `IntrantPolicy` / `StockPolicy`

| Méthode | Règle |
|---|---|
| `viewAny`, `view` | membre actif |
| `create`, `update`, `archive` | gestionnaire actif |
| `recordMovement` | gestionnaire actif |
| `consume` | gestionnaire, ou agent via le Service d'activité/traitement avec la permission correspondante |
| `delete` | **false** |

### 5.8 `PrevisionPolicy`

| Méthode | Règle |
|---|---|
| `view` | `CampagnePolicy::view` |
| `create` | gestionnaire actif |
| `update`, `delete` | **false** (versions immuables) |

### 5.9 `OperationFinancierePolicy`

| Méthode | Règle |
|---|---|
| `viewAny`, `view` | gestionnaire actif |
| `create`, `update` | gestionnaire actif |
| `delete` | gestionnaire actif + audit (ou jamais, voir D6) |

### 5.10 `ExploitationUserPolicy`

| Méthode | Règle |
|---|---|
| `viewAny` | membre actif |
| `attach` | gestionnaire actif ; l'utilisateur cible doit être **déjà inscrit** |
| `updateRole` | gestionnaire actif ; ne peut pas retirer le dernier gestionnaire actif |
| `deactivate` | gestionnaire actif ; ne peut pas désactiver le dernier gestionnaire actif |
| `grantPlatformAdmin` | **interdit** à tous sauf commande/administration technique |

### 5.11 `AuditLogPolicy`

| Méthode | Règle |
|---|---|
| `viewAny` | administrateur plateforme (tous) ou gestionnaire (sa ferme) |
| `view` | administrateur plateforme ou gestionnaire de `exploitation_id` |
| `delete` | **false** |

---

## 6. Middleware

| Alias | Classe | Rôle |
|---|---|---|
| `auth` | Laravel | session web |
| `auth:sanctum` | Sanctum | token API |
| `active` | `EnsureUserIsActive` | refuse un compte `inactif` ou `suspendu` |
| `tenant` | `EnsureExploitationMember` | vérifie l'adhésion active, pose `TenantContext` |
| `platform.admin` | `EnsurePlatformAdmin` | routes d'administration plateforme |

### 6.1 `EnsureUserIsActive`

```php
public function handle(Request $request, Closure $next): Response
{
    $user = $request->user();

    if ($user && $user->statut !== StatutUtilisateur::Actif) {
        Auth::logout();
        abort(403, 'Compte inactif ou suspendu.');
    }

    return $next($request);
}
```

### 6.2 `EnsureExploitationMember`

```php
public function handle(Request $request, Closure $next): Response
{
    $user = $request->user();
    $exploitationId = $request->session()->get('current_exploitation_id');

    // API : sélection explicite dans la route ou l'en-tête, jamais dans le corps.
    if ($request->is('api/*')) {
        $exploitationId = $request->route('exploitation')?->id
            ?? $request->header('X-Exploitation-Id');
    }

    if (! $exploitationId) {
        abort(403, 'Aucune exploitation sélectionnée.');
    }

    $membre = $user->membres()
        ->where('exploitation_id', $exploitationId)
        ->where('statut', StatutMembre::Actif)
        ->first();

    if (! $membre) {
        AuditService::accessDenied($request, $exploitationId);
        abort(403, 'Accès à cette exploitation refusé.');
    }

    app(TenantContext::class)->set((int) $exploitationId);
    $request->attributes->set('exploitation', $membre->exploitation);
    $request->attributes->set('membre', $membre);

    return $next($request);
}
```

> Le `X-Exploitation-Id` ne **donne** aucun droit : il sélectionne une exploitation parmi celles où l'utilisateur est déjà membre actif. La vérification est refaite à chaque requête.

### 6.3 Ordre des middleware

```php
Route::middleware(['auth', 'active', 'tenant'])->group(function () {
    // routes web métier
});

Route::middleware(['auth', 'active', 'platform.admin'])->prefix('admin')->group(function () {
    // routes plateforme
});

Route::middleware('auth:sanctum')->prefix('api')->group(function () {
    // routes API ; le tenant est vérifié par le middleware tenant ou par la Policy
});
```

---

## 7. Isolation des données (SaaS)

### 7.1 Règles

1. `exploitation_id` est **toujours** déduit côté serveur (session, route vérifiée, parent, `TenantContext`). Il n'est jamais lu depuis le corps de la requête.
2. Toutes les requêtes métier sont filtrées par le global scope du trait `BelongsToExploitation` (tenant actif).
3. Les FK composites empêchent les références croisées au niveau SQL.
4. Les Policies vérifient l'adhésion active **et** l'affectation de campagne.
5. Les listes d'un agent sont limitées aux campagnes affectées ; les listes d'un gestionnaire à son exploitation.
6. Les modèles liés (récolte → campagne → exploitation) sont vérifiés à chaque action.
7. Les refus sont journalisés dans `audit_logs` (`access.denied`) sans fuite d'information.
8. L'administrateur plateforme n'obtient aucun accès métier automatique.

### 7.2 Réponses HTTP

| Cas | Web | API |
|---|---|---|
| Non authentifié | redirection `login` | `401 Unauthorized` |
| Authentifié mais hors exploitation | `403` | `403 Forbidden` |
| Ressource d'une autre exploitation | `403` (Policy) ou `404` (requête scopée) | `403` ou `404` |
| Validation échouée | retour formulaire + erreurs | `422 Unprocessable Entity` |
| Création réussie | redirection | `201 Created` |
| Suppression interdite | `403` | `403` |

### 7.3 Test d'isolation minimal

```php
$userA = User::factory()->create();
$fermeA = Exploitation::factory()->create();
$fermeA->membres()->create([
    'user_id' => $userA->id,
    'role' => RoleExploitation::Gestionnaire,
    'statut' => StatutMembre::Actif,
    'date_adhesion' => now(),
]);

$parcelleB = Parcelle::factory()->create(); // autre exploitation

$this->actingAs($userA)
    ->get(route('parcelles.show', $parcelleB))
    ->assertForbidden();
```

---

## 8. Libellés français dans l'interface

| Valeur technique | Libellé affiché |
|---|---|
| `gestionnaire` | Responsable d'exploitation |
| `agent` | Agent / technicien |
| `en_attente` | En attente |
| `validee` | Validée |
| `rejetee` | Rejetée |
| `annulee` | Annulée |
| `planifiee` | Planifiée |
| `en_cours` | En cours |
| `terminee` | Terminée |
| `actif` / `inactif` / `suspendu` | Actif / Inactif / Suspendu |
| `depense` / `recette` | Dépense / Recette |
| `entree` / `sortie` / `consommation` | Entrée / Sortie / Consommation |
| `ajustement_positif` / `ajustement_negatif` | Ajustement positif / Ajustement négatif |

Les libellés sont fournis par les enums (`label()`), jamais codés en dur dans plusieurs vues.

---

## 9. Contrôles serveur obligatoires (rappel)

- `Gate::authorize` ou `$this->authorize` dans **chaque** action sensible.
- Validation via Form Requests (`Rule::enum`, `exists` scoped au tenant).
- `@can` en Blade uniquement pour l'affichage.
- Aucun `exploitation_id` accepté en `$request->all()`.
- Aucun `$guarded = []`.
- CSRF actif sur le web ; API stateless protégée par token Sanctum.
- Upload d'étiquette : validation `image`, `mimes`, `max`, stockage privé, nom aléatoire.
- Journalisation des 403 et des opérations sensibles.
