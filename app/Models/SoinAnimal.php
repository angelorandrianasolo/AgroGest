<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoinAnimal extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'soins_animaux';
    protected $fillable = ['exploitation_id','troupeau_id','user_id','type_soin','produit','date_soin','veterinaire','cout','delai_retrait_jours','date_fin_retrait','photo','notes'];
    protected function casts(): array { return ['date_soin'=>'date','date_fin_retrait'=>'date','cout'=>'decimal:2','delai_retrait_jours'=>'integer']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function troupeau(): BelongsTo { return $this->belongsTo(Troupeau::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
