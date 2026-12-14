<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fertilisation extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['exploitation_id','campagne_id','parcelle_id','intrant_id','user_id','unite_id','date_fertilisation','type_fertilisation','produit','dose','methode','cout','remarque', 'photo',];
    protected function casts(): array { return ['date_fertilisation'=>'date','dose'=>'decimal:3','cout'=>'decimal:2']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function parcelle(): BelongsTo { return $this->belongsTo(Parcelle::class); }
    public function intrant(): BelongsTo { return $this->belongsTo(Intrant::class); }
    public function auteur(): BelongsTo { return $this->belongsTo(User::class,'user_id'); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'unite_id'); }
}
