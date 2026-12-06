<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Traitement extends Model
{
    use HasFactory;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'activite_id', 'intrant_id', 'user_id',
        'produit_snapshot', 'substance_active_snapshot', 'quantite_appliquee', 'unite_id',
        'date_traitement', 'dar_jours_snapshot', 'date_recolte_autorisee', 'mouvement_stock_id', 'photo_preuve_path',
    ];

    protected function casts(): array
    {
        return [
            'date_traitement' => 'date',
            'date_recolte_autorisee' => 'date',
            'quantite_appliquee' => 'decimal:3',
            'dar_jours_snapshot' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function activite(): BelongsTo { return $this->belongsTo(Activite::class); }
    public function intrant(): BelongsTo { return $this->belongsTo(Intrant::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class, 'unite_id'); }
    public function mouvementStock(): BelongsTo { return $this->belongsTo(MouvementStock::class); }
}
