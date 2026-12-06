<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueRecolte extends Model
{
    use HasFactory;

    protected $table = 'historique_recoltes';

    protected $fillable = [
        'exploitation_id', 'recolte_id', 'user_id', 'action',
        'anciennes_valeurs', 'nouvelles_valeurs', 'motif', 'date_action',
    ];

    protected function casts(): array
    {
        return [
            'anciennes_valeurs' => 'array',
            'nouvelles_valeurs' => 'array',
            'date_action' => 'datetime',
        ];
    }

    public function recolte(): BelongsTo { return $this->belongsTo(Recolte::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
