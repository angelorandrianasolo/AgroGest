<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TacheCulturale extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'taches_culturales';
    protected $fillable = ['exploitation_id','campagne_id','parcelle_id','responsable_id','cree_par','titre','type','date_prevue','date_realisation','statut','priorite','rappel_le','notes', 'photo',];
    protected function casts(): array { return ['date_prevue'=>'date','date_realisation'=>'date','rappel_le'=>'date']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function parcelle(): BelongsTo { return $this->belongsTo(Parcelle::class); }
    public function responsable(): BelongsTo { return $this->belongsTo(User::class,'responsable_id'); }
    public function createur(): BelongsTo { return $this->belongsTo(User::class,'cree_par'); }
}
