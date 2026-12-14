<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Troupeau extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'troupeaux';

    protected $fillable = ['exploitation_id','nom','espece','race','effectif','date_entree','statut','photo','notes'];
    protected function casts(): array { return ['date_entree'=>'date','effectif'=>'integer']; }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function soins(): HasMany { return $this->hasMany(SoinAnimal::class); }
    public function alimentations(): HasMany { return $this->hasMany(AlimentationAnimal::class); }
    public function productions(): HasMany { return $this->hasMany(ProductionAnimale::class); }
}
