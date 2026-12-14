<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vente extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['exploitation_id','campagne_id','recolte_id','lot_recolte_id','client_id','user_id','numero_document','type_document','date_vente','produit','quantite','unite_id','prix_unitaire','montant_total','statut','mode_paiement','notes', 'photo',];
    protected function casts(): array { return ['date_vente'=>'date','quantite'=>'decimal:3','prix_unitaire'=>'decimal:2','montant_total'=>'decimal:2']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function recolte(): BelongsTo { return $this->belongsTo(Recolte::class); }
    public function lot(): BelongsTo { return $this->belongsTo(LotRecolte::class, 'lot_recolte_id'); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function auteur(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'unite_id'); }
}
