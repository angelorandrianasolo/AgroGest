<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Compost extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['exploitation_id','nom','type_dechet','methode','date_debut','date_maturite_prevue','statut','volume','unite_id','localisation','photo','notes'];
    protected function casts(): array { return ['date_debut'=>'date','date_maturite_prevue'=>'date','volume'=>'decimal:2']; }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'unite_id'); }
    public function suivis(): HasMany { return $this->hasMany(SuiviCompost::class); }
}
