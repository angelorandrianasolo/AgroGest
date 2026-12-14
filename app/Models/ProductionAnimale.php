<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionAnimale extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'productions_animales';
    protected $fillable = ['exploitation_id','troupeau_id','user_id','unite_id','type_produit','date_production','quantite','prix_unitaire','montant_total','notes', 'photo',];
    protected function casts(): array { return ['date_production'=>'date','quantite'=>'decimal:3','prix_unitaire'=>'decimal:2','montant_total'=>'decimal:2']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function troupeau(): BelongsTo { return $this->belongsTo(Troupeau::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'unite_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
