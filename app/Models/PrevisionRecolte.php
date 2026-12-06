<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrevisionRecolte extends Model
{
    use HasFactory;

    protected $table = 'previsions_recolte';

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'unite_id', 'user_id',
        'numero_version', 'quantite_prevue', 'date_recolte_prevue', 'cree_le',
    ];

    protected function casts(): array
    {
        return [
            'quantite_prevue' => 'decimal:3',
            'date_recolte_prevue' => 'date',
            'cree_le' => 'datetime',
            'numero_version' => 'integer',
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class, 'unite_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
