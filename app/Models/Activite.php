<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activite extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id', 'type', 'description', 'date_activite', 'cout', 'photo',];

    protected function casts(): array
    {
        return [
            'date_activite' => 'date',
            'cout' => 'decimal:2',
        ];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
