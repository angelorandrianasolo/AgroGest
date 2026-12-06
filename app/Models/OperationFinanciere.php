<?php

namespace App\Models;

use App\Enums\TypeOperationFinanciere;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationFinanciere extends Model
{
    use HasFactory;

    protected $table = 'operations_financieres';

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id', 'type', 'categorie', 'montant', 'date_operation', 'description',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'date_operation' => 'date',
            'type' => TypeOperationFinanciere::class,
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
