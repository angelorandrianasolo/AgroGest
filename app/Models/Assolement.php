<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assolement extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['exploitation_id','parcelle_id','culture_precedente_id','culture_suivante_id','annee','statut','notes'];
    protected function casts(): array { return ['annee'=>'integer']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function parcelle(): BelongsTo { return $this->belongsTo(Parcelle::class); }
    public function culturePrecedente(): BelongsTo { return $this->belongsTo(Culture::class,'culture_precedente_id'); }
    public function cultureSuivante(): BelongsTo { return $this->belongsTo(Culture::class,'culture_suivante_id'); }
}
