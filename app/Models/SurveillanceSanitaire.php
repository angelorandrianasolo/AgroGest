<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveillanceSanitaire extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'surveillances_sanitaires';
    protected $fillable = ['exploitation_id','campagne_id','parcelle_id','user_id','date_observation','type_probleme','organisme_nuisible','niveau_gravite','seuil_depasse','stade_culture','symptomes','photo','protocole_recommande','action_menee','statut'];
    protected function casts(): array { return ['date_observation'=>'date','seuil_depasse'=>'boolean']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function parcelle(): BelongsTo { return $this->belongsTo(Parcelle::class); }
    public function auteur(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
}
