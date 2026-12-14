<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AlimentationAnimal extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'alimentations_animaux';
    protected $fillable = ['exploitation_id','troupeau_id','intrant_id','stock_mouvement_id','user_id','unite_id','date_alimentation','quantite','cout','notes', 'photo',];
    protected function casts(): array { return ['date_alimentation'=>'date','quantite'=>'decimal:3','cout'=>'decimal:2']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function troupeau(): BelongsTo { return $this->belongsTo(Troupeau::class); }
    public function intrant(): BelongsTo { return $this->belongsTo(Intrant::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class,'unite_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
