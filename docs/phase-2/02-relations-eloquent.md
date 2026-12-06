# AgroGest — Relations Eloquent, casts et scopes

> Phase 2 — proposition. Aucun modèle n'est encore créé.
> Cette fiche décrit exactement ce qui sera implémenté en Phase 3.

---

## 1. Liste des modèles

| Modèle | Table | Type |
|---|---|---|
| `Exploitation` | `exploitations` | métier (tenant) |
| `Parcelle` | `parcelles` | métier |
| `Culture` | `cultures` | référentiel |
| `Campagne` | `campagnes` | métier |
| `Activite` | `activites` | métier |
| `ObservationCampagne` | `observations_campagne` | métier |
| `Intrant` | `intrants` | métier |
| `UniteMesure` | `unites_mesure` | référentiel |
| `Stock` | `stocks` | métier |
| `MouvementStock` | `mouvements_stock` | métier |
| `Traitement` | `traitements` | métier — module personnel |
| `Recolte` | `recoltes` | métier |
| `HistoriqueRecolte` | `historique_recoltes` | métier |
| `PrevisionRecolte` | `previsions_recolte` | métier |
| `OperationFinanciere` | `operations_financieres` | métier |
| `User` | `users` | support |
| `ExploitationUser` | `exploitation_user` | support |
| `CampagneUser` | `campagne_user` | support |
| `AuditLog` | `audit_logs` | technique |

Tous les modèles utilisent `HasFactory`. Les modèles métier utilisent le trait `BelongsToExploitation` (sauf `Exploitation` elle-même, qui est la racine).

---

## 2. Enums PHP et libellés français

Chaque enum est un `enum ...: string` avec une méthode `label(): string`. Les valeurs stockées restent en `snake_case` ; l'interface affiche le libellé français.

```php
enum StatutCampagne: string
{
    case Planifiee = 'planifiee';
    case EnCours   = 'en_cours';
    case Terminee  = 'terminee';
    case Annulee   = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Planifiee => 'Planifiée',
            self::EnCours   => 'En cours',
            self::Terminee  => 'Terminée',
            self::Annulee   => 'Annulée',
        };
    }
}
```

| Enum | Libellés français |
|---|---|
| `RoleExploitation` | `gestionnaire` → « Responsable d'exploitation » ; `agent` → « Agent / technicien » |
| `StatutRecolte` | `en_attente` → « En attente » ; `validee` → « Validée » ; `rejetee` → « Rejetée » ; `annulee` → « Annulée » |
| `StatutCampagne` | « Planifiée », « En cours », « Terminée », « Annulée » |
| `StatutExploitation` | « Actif », « Suspendue », « Archivée » |
| `StatutParcelle` | « Active », « En repos », « Archivée » |
| `StatutMembre` | « Actif », « Inactif » |
| `StatutUtilisateur` | « Actif », « Inactif », « Suspendu » |
| `TypeMouvementStock` | « Entrée », « Sortie », « Consommation », « Ajustement positif », « Ajustement négatif » |
| `TypeOperationFinanciere` | « Dépense », « Recette » |
| `CategorieUnite` | « Masse », « Volume », « Nombre » |
| `CategorieIntrant` | « Semence », « Engrais », « Produit phytosanitaire », « Aliment », « Médicament », « Carburant », « Consommable », « Autre » |
| `GraviteObservation` | « Faible », « Moyenne », « Critique » |
| `TypeActivite` | « Préparation du terrain », « Semis », « Repiquage », « Fertilisation », « Traitement », « Irrigation », « Récolte », « Entretien », « Autre » |
| `ActionHistoriqueRecolte` | « Déclaration », « Modification », « Rejet », « Resoumission », « Validation », « Correction », « Annulation » |

---

## 3. Trait `BelongsToExploitation` et `TenantContext`

### 3.1 Principe

- `TenantContext` est un singleton **scoped** qui contient l'`exploitation_id` courante.
- Le middleware `EnsureExploitationMember` le renseigne après vérification de l'adhésion active.
- Le trait ajoute :
  - une relation `exploitation()`,
  - un **global scope** qui filtre sur `exploitation_id` quand un tenant est actif,
  - un remplissage automatique de `exploitation_id` à la création,
  - des scopes explicites `forExploitation()` et `sansTenant()` pour l'administration, les seeders et les jobs.

### 3.2 Code cible

```php
final class TenantContext
{
    private ?int $exploitationId = null;

    public function set(?int $id): void { $this->exploitationId = $id; }
    public function id(): ?int { return $this->exploitationId; }
    public function has(): bool { return $this->exploitationId !== null; }
}
```

```php
trait BelongsToExploitation
{
    public static function bootBelongsToExploitation(): void
    {
        static::addGlobalScope('exploitation', function (Builder $builder) {
            $id = app(TenantContext::class)->id();
            if ($id !== null) {
                $builder->where(
                    $builder->getModel()->getTable().'.exploitation_id',
                    $id
                );
            }
        });

        static::creating(function (Model $model) {
            $id = app(TenantContext::class)->id();
            if ($id !== null && $model->exploitation_id === null) {
                $model->exploitation_id = $id;
            }
        });
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function scopeForExploitation(Builder $query, int $id): Builder
    {
        return $query->withoutGlobalScope('exploitation')
                     ->where($this->getTable().'.exploitation_id', $id);
    }

    public function scopeSansTenant(Builder $query): Builder
    {
        return $query->withoutGlobalScope('exploitation');
    }
}
```

Enregistrement dans `AppServiceProvider::register()` :

```php
$this->app->scoped(TenantContext::class, fn () => new TenantContext());
```

### 3.3 Règles d'usage

- **Web** : le middleware pose le tenant à partir de la session (`current_exploitation_id`) et de l'adhésion active.
- **API** : le tenant est déduit du token Sanctum et de l'adhésion active (jamais d'un `exploitation_id` fourni dans le corps JSON).
- **Jobs / commandes / seeders** : pas de tenant par défaut. Le job reçoit un `exploitation_id` et appelle `TenantContext::set()` explicitement, ou utilise `sansTenant()`.
- **Administrateur plateforme** : pas de tenant automatique. Il consulte les logs via `sansTenant()` et des filtres explicites ; il n'obtient aucun accès métier.
- **Liaison implicite de route** : elle peut se produire avant le middleware `tenant` selon l'ordre du groupe `web`. La Policy refuse systématiquement une ressource d'une autre exploitation (403). Les listes et les relations, exécutées après le middleware, sont filtrées par le global scope. Les tests d'isolation couvrent les deux chemins.

---

## 4. Relations par modèle

### 4.1 `Exploitation`

```php
class Exploitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom', 'localisation', 'type', 'superficie', 'statut', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'superficie' => 'decimal:2',
            'statut'     => StatutExploitation::class,
        ];
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parcelles(): HasMany
    {
        return $this->hasMany(Parcelle::class);
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }

    public function intrants(): HasMany
    {
        return $this->hasMany(Intrant::class);
    }

    public function operationsFinancieres(): HasMany
    {
        return $this->hasMany(OperationFinanciere::class);
    }

    public function membres(): HasMany
    {
        return $this->hasMany(ExploitationUser::class);
    }

    public function utilisateurs(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'exploitation_user')
            ->withPivot(['role', 'statut', 'date_adhesion'])
            ->withTimestamps();
    }

    public function gestionnaires(): HasMany
    {
        return $this->hasMany(ExploitationUser::class)
            ->where('role', RoleExploitation::Gestionnaire)
            ->where('statut', StatutMembre::Actif);
    }

    public function recoltes(): HasManyThrough
    {
        return $this->hasManyThrough(Recolte::class, Campagne::class);
    }

    public function scopeMembre(Builder $query, User $user): Builder
    {
        return $query->whereHas('membres', function (Builder $q) use ($user) {
            $q->where('user_id', $user->id)
              ->where('statut', StatutMembre::Actif);
        });
    }
}
```

> `Exploitation` n'utilise **pas** `BelongsToExploitation` : c'est la racine du tenant. L'accès se contrôle par l'adhésion (`membres`) et la Policy.

### 4.2 `Parcelle`

```php
class Parcelle extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'code', 'nom', 'superficie', 'localisation', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'superficie' => 'decimal:2',
            'statut'     => StatutParcelle::class,
        ];
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }

    public function campagneEnCours(): HasOne
    {
        return $this->hasOne(Campagne::class)
            ->where('statut', StatutCampagne::EnCours);
    }
}
```

### 4.3 `Culture`

```php
class Culture extends Model
{
    use HasFactory;

    protected $fillable = ['nom', 'description', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }
}
```

### 4.4 `Campagne`

```php
class Campagne extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'parcelle_id', 'culture_id', 'nom', 'variete',
        'date_debut_prevue', 'date_fin_prevue',
        'date_debut_reelle', 'date_fin_reelle',
        'superficie_cultivee', 'statut',
    ];

    // parcelle_active_id est généré par MySQL : jamais fillable.

    protected function casts(): array
    {
        return [
            'date_debut_prevue'  => 'date',
            'date_fin_prevue'    => 'date',
            'date_debut_reelle'  => 'date',
            'date_fin_reelle'    => 'date',
            'superficie_cultivee'=> 'decimal:2',
            'statut'             => StatutCampagne::class,
        ];
    }

    public function parcelle(): BelongsTo
    {
        return $this->belongsTo(Parcelle::class);
    }

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function observations(): HasMany
    {
        return $this->hasMany(ObservationCampagne::class);
    }

    public function traitements(): HasMany
    {
        return $this->hasMany(Traitement::class);
    }

    public function recoltes(): HasMany
    {
        return $this->hasMany(Recolte::class);
    }

    public function recoltesValidees(): HasMany
    {
        return $this->hasMany(Recolte::class)
            ->where('statut', StatutRecolte::Validee);
    }

    public function previsions(): HasMany
    {
        return $this->hasMany(PrevisionRecolte::class);
    }

    public function dernierePrevision(): HasOne
    {
        return $this->hasOne(PrevisionRecolte::class)
            ->latestOfMany('numero_version');
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(CampagneUser::class);
    }

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'campagne_user')
            ->withPivot([
                'actif',
                'peut_enregistrer_activites',
                'peut_enregistrer_traitements',
                'peut_declarer_recoltes',
                'affecte_par',
                'affecte_le',
            ])
            ->withTimestamps();
    }

    public function traitementsBloquants(CarbonInterface $dateRecolte): HasMany
    {
        return $this->traitements()
            ->where('date_recolte_autorisee', '>', $dateRecolte);
    }
}
```

### 4.5 `Activite` et `ObservationCampagne`

```php
class Activite extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id',
        'type', 'description', 'date_activite', 'cout',
    ];

    protected function casts(): array
    {
        return [
            'type'          => TypeActivite::class,
            'date_activite' => 'date',
            'cout'          => 'decimal:2',
        ];
    }

    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function auteur(): BelongsTo   { return $this->belongsTo(User::class, 'user_id'); }
    public function traitement(): HasOne  { return $this->hasOne(Traitement::class); }
}
```

```php
class ObservationCampagne extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id',
        'description', 'gravite', 'date_observation',
    ];

    protected function casts(): array
    {
        return [
            'gravite'          => GraviteObservation::class,
            'date_observation' => 'date',
        ];
    }

    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function auteur(): BelongsTo   { return $this->belongsTo(User::class, 'user_id'); }
}
```

### 4.6 `Intrant`, `UniteMesure`, `Stock`, `MouvementStock`

```php
class Intrant extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'unite_id', 'nom', 'categorie', 'actif',
        'is_phytosanitaire', 'substance_active',
        'delai_avant_recolte_jours', 'photo_etiquette_path',
    ];

    protected function casts(): array
    {
        return [
            'categorie'                  => CategorieIntrant::class,
            'actif'                      => 'boolean',
            'is_phytosanitaire'          => 'boolean',
            'delai_avant_recolte_jours'  => 'integer',
        ];
    }

    public function unite(): BelongsTo   { return $this->belongsTo(UniteMesure::class); }
    public function stock(): HasOne      { return $this->hasOne(Stock::class); }
    public function traitements(): HasMany { return $this->hasMany(Traitement::class); }

    public function mouvements(): HasManyThrough
    {
        return $this->hasManyThrough(MouvementStock::class, Stock::class);
    }
}
```

```php
class UniteMesure extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom', 'symbole', 'categorie', 'unite_reference_id', 'facteur_conversion',
    ];

    protected function casts(): array
    {
        return [
            'categorie'          => CategorieUnite::class,
            'facteur_conversion' => 'decimal:6',
        ];
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(self::class, 'unite_reference_id');
    }

    public function derivees(): HasMany
    {
        return $this->hasMany(self::class, 'unite_reference_id');
    }
}
```

```php
class Stock extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'intrant_id', 'quantite_disponible', 'seuil_alerte',
    ];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:3',
            'seuil_alerte'        => 'decimal:3',
        ];
    }

    public function intrant(): BelongsTo { return $this->belongsTo(Intrant::class); }
    public function mouvements(): HasMany { return $this->hasMany(MouvementStock::class); }

    public function estCritique(): bool
    {
        return bccomp($this->quantite_disponible, $this->seuil_alerte, 3) <= 0;
    }
}
```

```php
class MouvementStock extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'stock_id', 'campagne_id', 'unite_id', 'user_id',
        'type_mouvement', 'quantite', 'date_mouvement', 'motif',
        'mouvement_origine_id',
    ];

    protected function casts(): array
    {
        return [
            'type_mouvement' => TypeMouvementStock::class,
            'quantite'       => 'decimal:3',
            'date_mouvement' => 'date',
        ];
    }

    public function stock(): BelongsTo     { return $this->belongsTo(Stock::class); }
    public function campagne(): BelongsTo  { return $this->belongsTo(Campagne::class); }
    public function unite(): BelongsTo     { return $this->belongsTo(UniteMesure::class); }
    public function auteur(): BelongsTo    { return $this->belongsTo(User::class, 'user_id'); }
    public function origine(): BelongsTo   { return $this->belongsTo(self::class, 'mouvement_origine_id'); }
    public function corrections(): HasMany { return $this->hasMany(self::class, 'mouvement_origine_id'); }

    public function sens(): int
    {
        return match ($this->type_mouvement) {
            TypeMouvementStock::Entree,
            TypeMouvementStock::AjustementPositif => 1,
            default => -1,
        };
    }
}
```

### 4.7 `Traitement` — module personnel

```php
class Traitement extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'activite_id', 'intrant_id', 'user_id',
        'produit_snapshot', 'substance_active_snapshot',
        'quantite_appliquee', 'unite_id',
        'date_traitement', 'dar_jours_snapshot', 'date_recolte_autorisee',
        'mouvement_stock_id',
    ];

    protected function casts(): array
    {
        return [
            'quantite_appliquee'   => 'decimal:3',
            'date_traitement'      => 'date',
            'date_recolte_autorisee' => 'date',
            'dar_jours_snapshot'   => 'integer',
        ];
    }

    public function campagne(): BelongsTo    { return $this->belongsTo(Campagne::class); }
    public function activite(): BelongsTo    { return $this->belongsTo(Activite::class); }
    public function intrant(): BelongsTo     { return $this->belongsTo(Intrant::class); }
    public function unite(): BelongsTo       { return $this->belongsTo(UniteMesure::class); }
    public function auteur(): BelongsTo      { return $this->belongsTo(User::class, 'user_id'); }
    public function mouvementStock(): BelongsTo
    {
        return $this->belongsTo(MouvementStock::class, 'mouvement_stock_id');
    }

    public function bloqueLaRecolte(CarbonInterface $dateRecolte): bool
    {
        return $this->date_recolte_autorisee->gt($dateRecolte);
    }

    public function scopeBloquants(Builder $query, CarbonInterface $dateRecolte): Builder
    {
        return $query->where('date_recolte_autorisee', '>', $dateRecolte);
    }
}
```

### 4.8 `Recolte` et `HistoriqueRecolte`

```php
class Recolte extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id', 'unite_id',
        'quantite', 'date_recolte', 'statut',
        'validee_par', 'validee_le', 'motif_rejet',
    ];

    protected function casts(): array
    {
        return [
            'quantite'    => 'decimal:3',
            'date_recolte'=> 'date',
            'validee_le'  => 'datetime',
            'statut'      => StatutRecolte::class,
        ];
    }

    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function unite(): BelongsTo    { return $this->belongsTo(UniteMesure::class); }
    public function auteur(): BelongsTo   { return $this->belongsTo(User::class, 'user_id'); }
    public function valideur(): BelongsTo { return $this->belongsTo(User::class, 'validee_par'); }
    public function historique(): HasMany { return $this->hasMany(HistoriqueRecolte::class); }

    public function scopeValidees(Builder $query): Builder
    {
        return $query->where('statut', StatutRecolte::Validee);
    }

    public function scopeEnAttente(Builder $query): Builder
    {
        return $query->where('statut', StatutRecolte::EnAttente);
    }

    public function estModifiablePar(User $user): bool
    {
        return $this->user_id === $user->id
            && in_array($this->statut, [
                StatutRecolte::EnAttente,
                StatutRecolte::Rejetee,
            ], true);
    }
}
```

```php
class HistoriqueRecolte extends Model
{
    use HasFactory, BelongsToExploitation;

    public $timestamps = false;

    protected $fillable = [
        'exploitation_id', 'recolte_id', 'user_id', 'action',
        'anciennes_valeurs', 'nouvelles_valeurs', 'motif', 'date_action',
    ];

    protected function casts(): array
    {
        return [
            'action'             => ActionHistoriqueRecolte::class,
            'anciennes_valeurs'  => 'array',
            'nouvelles_valeurs'  => 'array',
            'date_action'        => 'datetime',
        ];
    }

    public function recolte(): BelongsTo { return $this->belongsTo(Recolte::class); }
    public function auteur(): BelongsTo  { return $this->belongsTo(User::class, 'user_id'); }
}
```

### 4.9 `PrevisionRecolte` et `OperationFinanciere`

```php
class PrevisionRecolte extends Model
{
    use HasFactory, BelongsToExploitation;

    public $timestamps = false;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'unite_id', 'user_id',
        'numero_version', 'quantite_prevue', 'date_recolte_prevue', 'cree_le',
    ];

    protected function casts(): array
    {
        return [
            'quantite_prevue'    => 'decimal:3',
            'date_recolte_prevue'=> 'date',
            'cree_le'            => 'datetime',
            'numero_version'     => 'integer',
        ];
    }

    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function unite(): BelongsTo    { return $this->belongsTo(UniteMesure::class); }
    public function auteur(): BelongsTo   { return $this->belongsTo(User::class, 'user_id'); }
}
```

```php
class OperationFinanciere extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id',
        'type', 'categorie', 'montant', 'date_operation', 'description',
    ];

    protected function casts(): array
    {
        return [
            'type'           => TypeOperationFinanciere::class,
            'montant'        => 'decimal:2',
            'date_operation' => 'date',
        ];
    }

    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function auteur(): BelongsTo   { return $this->belongsTo(User::class, 'user_id'); }
}
```

### 4.10 `User`, `ExploitationUser`, `CampagneUser`

```php
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['nom', 'email', 'password', 'is_platform_admin', 'statut'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_platform_admin' => 'boolean',
            'statut'            => StatutUtilisateur::class,
        ];
    }

    public function membres(): HasMany
    {
        return $this->hasMany(ExploitationUser::class);
    }

    public function exploitations(): BelongsToMany
    {
        return $this->belongsToMany(Exploitation::class, 'exploitation_user')
            ->withPivot(['role', 'statut', 'date_adhesion'])
            ->withTimestamps();
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(CampagneUser::class);
    }

    public function campagnes(): BelongsToMany
    {
        return $this->belongsToMany(Campagne::class, 'campagne_user')
            ->withPivot([
                'actif',
                'peut_enregistrer_activites',
                'peut_enregistrer_traitements',
                'peut_declarer_recoltes',
            ])
            ->withTimestamps();
    }

    public function recoltes(): HasMany    { return $this->hasMany(Recolte::class, 'user_id'); }
    public function traitements(): HasMany { return $this->hasMany(Traitement::class, 'user_id'); }
    public function activites(): HasMany   { return $this->hasMany(Activite::class, 'user_id'); }

    public function estPlatformAdmin(): bool
    {
        return $this->is_platform_admin === true;
    }
}
```

```php
class ExploitationUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'exploitation_id', 'role', 'statut', 'date_adhesion',
    ];

    protected function casts(): array
    {
        return [
            'role'         => RoleExploitation::class,
            'statut'       => StatutMembre::class,
            'date_adhesion'=> 'date',
        ];
    }

    public function user(): BelongsTo        { return $this->belongsTo(User::class); }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
}
```

```php
class CampagneUser extends Model
{
    use HasFactory, BelongsToExploitation;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id',
        'affecte_par', 'affecte_le', 'actif',
        'peut_enregistrer_activites',
        'peut_enregistrer_traitements',
        'peut_declarer_recoltes',
    ];

    protected function casts(): array
    {
        return [
            'actif'                      => 'boolean',
            'peut_enregistrer_activites' => 'boolean',
            'peut_enregistrer_traitements'=> 'boolean',
            'peut_declarer_recoltes'     => 'boolean',
            'affecte_le'                 => 'datetime',
        ];
    }

    public function campagne(): BelongsTo    { return $this->belongsTo(Campagne::class); }
    public function user(): BelongsTo        { return $this->belongsTo(User::class); }
    public function affectePar(): BelongsTo  { return $this->belongsTo(User::class, 'affecte_par'); }
}
```

### 4.11 `AuditLog`

```php
class AuditLog extends Model
{
    use HasFactory, BelongsToExploitation;

    public $timestamps = false;

    protected $fillable = [
        'exploitation_id', 'user_id', 'action',
        'entite_type', 'entite_id', 'donnees',
        'ip_address', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'donnees'    => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function entite(): MorphTo { return $this->morphTo(); }
}
```

---

## 5. Scopes et filtres de requête

| Modèle | Scope | Rôle |
|---|---|---|
| `Exploitation` | `membre(User)` | exploitations dont l'utilisateur est membre actif |
| `Campagne` | `enCours()` | filtre `statut = en_cours` |
| `Campagne` | `planifiee()` | filtre `statut = planifiee` |
| `Recolte` | `validees()` | production officielle |
| `Recolte` | `enAttente()` | file de validation |
| `Traitement` | `bloquants($date)` | DAR encore actif à la date de récolte |
| `Stock` | `critiques()` | `quantite_disponible <= seuil_alerte` |
| `MouvementStock` | `duTenant()` | déjà couvert par le global scope |
| `OperationFinanciere` | `depenses()`, `recettes()` | agrégats financiers |

---

## 6. Chargement des relations (anti N+1)

Règles :

- Les listes utilisent `with()` : `Campagne::with('parcelle','culture')->...`.
- Le tableau de bord charge les agrégats en requêtes dédiées (pas de collection complète).
- Les Policies qui vérifient l'appartenance utilisent `loadMissing('campagne')` ou des requêtes `exists()`.
- `Model::preventLazyLoading()` est activé **hors production** dans `AppServiceProvider::boot()`.

---

## 7. API Resources prévues

| Resource | Champs principaux |
|---|---|
| `ExploitationResource` | id, nom, localisation, type, statut |
| `ParcelleResource` | id, code, nom, superficie, statut |
| `CampagneResource` | id, nom, variete, statut, dates, parcelle, culture |
| `TraitementResource` | id, produit_snapshot, substance_active_snapshot, dar_jours_snapshot, date_traitement, date_recolte_autorisee |
| `RecolteResource` | id, quantite, unite, date_recolte, statut, historique récent |
| `StockResource` | id, intrant, quantite_disponible, seuil_alerte, critique |

Les Resources n'exposent **jamais** `password`, `remember_token`, `created_by` inutile, ni les identifiants internes d'autres exploitations.

---

## 8. Points de vigilance

1. **`parcelle_active_id`** est généré par MySQL : ne jamais le mettre dans `$fillable`, ni l'assigner manuellement.
2. **`exploitation_id`** n'est jamais accepté depuis un formulaire : il vient du `TenantContext` ou du parent serveur.
3. **Mass assignment** : chaque modèle a une liste `$fillable` explicite ; jamais `$guarded = []`.
4. **Dates** : casts `date` / `datetime` + `CarbonImmutable` pour les calculs DAR.
5. **Montants** : casts `decimal` et calculs avec `bcmath` pour les agrégats sensibles.
6. **Global scope** : ne s'applique que si un tenant est actif ; les seeders, jobs et commandes doivent le gérer explicitement.
7. **Suppression** : les modèles métier n'exposent pas de route `destroy` ; voir D6.
