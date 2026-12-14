<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['exploitation_id','nom','type','telephone','email','adresse','notes','actif'];
    protected function casts(): array { return ['actif'=>'boolean']; }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function ventes(): HasMany { return $this->hasMany(Vente::class); }
}
