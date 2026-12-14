<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageMateriel extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'usages_materiel';
    protected $fillable = ['exploitation_id','campagne_id','activite_id','user_id','materiel_nom','date_utilisation','duree_heures','carburant_quantite','carburant_unite_id','cout','remarque', 'photo',];
    protected function casts(): array { return ['date_utilisation'=>'date','duree_heures'=>'decimal:2','carburant_quantite'=>'decimal:3','cout'=>'decimal:2']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function activite(): BelongsTo { return $this->belongsTo(Activite::class); }
    public function auteur(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
    public function carburantUnite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'carburant_unite_id'); }
}
