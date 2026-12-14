<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parcelle extends Model
{
    use HasFactory;

    protected $fillable = [
        'exploitation_id', 'code', 'nom', 'type_unite', 'superficie', 'localisation', 'statut', 'photo',];

    protected function casts(): array
    {
        return ['superficie' => 'decimal:2'];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function campagnes(): HasMany
    {
        return $this->hasMany(Campagne::class);
    }

    public function assolements(): HasMany
    {
        return $this->hasMany(Assolement::class);
    }

    public function irrigations(): HasMany
    {
        return $this->hasMany(Irrigation::class);
    }

    public function fertilisations(): HasMany
    {
        return $this->hasMany(Fertilisation::class);
    }
}
