<?php

namespace App\Models;

use App\Enums\StatutRecolte;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recolte extends Model
{
    use HasFactory;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id', 'unite_id', 'quantite',
        'date_recolte', 'statut', 'validee_par', 'validee_le', 'motif_rejet', 'photo',];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:3',
            'date_recolte' => 'date',
            'validee_le' => 'datetime',
            'statut' => StatutRecolte::class,
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function auteur(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function validateur(): BelongsTo { return $this->belongsTo(User::class, 'validee_par'); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class, 'unite_id'); }
    public function historiques(): HasMany { return $this->hasMany(HistoriqueRecolte::class); }
}
