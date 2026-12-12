<?php

namespace App\Models;

use App\Enums\StatutCampagne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campagne extends Model
{
    use HasFactory;

    protected $fillable = [
        'exploitation_id', 'parcelle_id', 'culture_id', 'variete_id', 'nom', 'variete',
        'date_debut_prevue', 'date_fin_prevue', 'date_debut_reelle', 'date_fin_reelle',
        'superficie_cultivee', 'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_debut_prevue' => 'date',
            'date_fin_prevue' => 'date',
            'date_debut_reelle' => 'date',
            'date_fin_reelle' => 'date',
            'superficie_cultivee' => 'decimal:2',
            'statut' => StatutCampagne::class,
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function parcelle(): BelongsTo { return $this->belongsTo(Parcelle::class); }
    public function culture(): BelongsTo { return $this->belongsTo(Culture::class); }
    public function varieteRef(): BelongsTo { return $this->belongsTo(Variete::class, 'variete_id'); }
    public function taches(): HasMany { return $this->hasMany(TacheCulturale::class); }
    public function irrigations(): HasMany { return $this->hasMany(Irrigation::class); }
    public function fertilisations(): HasMany { return $this->hasMany(Fertilisation::class); }
    public function surveillancesSanitaires(): HasMany { return $this->hasMany(SurveillanceSanitaire::class); }
    public function ventes(): HasMany { return $this->hasMany(Vente::class); }
    public function lotsRecoltes(): HasMany { return $this->hasMany(LotRecolte::class); }
    public function activites(): HasMany { return $this->hasMany(Activite::class); }
    public function observations(): HasMany { return $this->hasMany(ObservationCampagne::class); }
    public function traitements(): HasMany { return $this->hasMany(Traitement::class); }
    public function recoltes(): HasMany { return $this->hasMany(Recolte::class); }
    public function previsions(): HasMany { return $this->hasMany(PrevisionRecolte::class); }

    public function agentsAffectes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'campagne_user')
            ->withPivot(['affecte_par', 'affecte_le', 'actif', 'peut_enregistrer_activites', 'peut_enregistrer_traitements', 'peut_declarer_recoltes'])
            ->withTimestamps();
    }
}
