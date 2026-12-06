<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = ['exploitation_id', 'intrant_id', 'quantite_disponible', 'seuil_alerte'];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:3',
            'seuil_alerte' => 'decimal:3',
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function intrant(): BelongsTo { return $this->belongsTo(Intrant::class); }
    public function mouvements(): HasMany { return $this->hasMany(MouvementStock::class); }
}
