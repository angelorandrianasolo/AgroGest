<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotRecolte extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'lots_recoltes';
    protected $fillable = ['exploitation_id','recolte_id','campagne_id','code_lot','date_conditionnement','quantite','unite_id','calibre','qualite','quantite_ecartee','motif_ecart','statut','notes', 'photo',];
    protected function casts(): array { return ['date_conditionnement'=>'date','quantite'=>'decimal:3','quantite_ecartee'=>'decimal:3']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function recolte(): BelongsTo { return $this->belongsTo(Recolte::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'unite_id'); }
}
