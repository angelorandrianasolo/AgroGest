<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Intrant extends Model
{
    use HasFactory;

    protected $fillable = [
        'exploitation_id', 'unite_id', 'nom', 'categorie', 'actif',
        'is_phytosanitaire', 'substance_active', 'delai_avant_recolte_jours', 'photo_etiquette_path',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'is_phytosanitaire' => 'boolean',
            'delai_avant_recolte_jours' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class, 'unite_id'); }
    public function stock(): HasOne { return $this->hasOne(Stock::class); }
}
