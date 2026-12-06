<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UniteMesure extends Model
{
    use HasFactory;

    protected $table = 'unites_mesure';

    protected $fillable = ['nom', 'symbole', 'categorie', 'unite_reference_id', 'facteur_conversion'];

    protected function casts(): array
    {
        return ['facteur_conversion' => 'decimal:6'];
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(self::class, 'unite_reference_id');
    }

    public function intrants(): HasMany
    {
        return $this->hasMany(Intrant::class, 'unite_id');
    }
}
