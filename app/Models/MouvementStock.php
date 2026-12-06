<?php

namespace App\Models;

use App\Enums\TypeMouvementStock;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementStock extends Model
{
    use HasFactory;

    protected $table = 'mouvements_stock';

    protected $fillable = [
        'exploitation_id', 'stock_id', 'campagne_id', 'unite_id', 'user_id',
        'type_mouvement', 'quantite', 'date_mouvement', 'motif', 'mouvement_origine_id',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:3',
            'date_mouvement' => 'datetime',
            'type_mouvement' => TypeMouvementStock::class,
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function stock(): BelongsTo { return $this->belongsTo(Stock::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function unite(): BelongsTo { return $this->belongsTo(UniteMesure::class, 'unite_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function origine(): BelongsTo { return $this->belongsTo(self::class, 'mouvement_origine_id'); }
}
