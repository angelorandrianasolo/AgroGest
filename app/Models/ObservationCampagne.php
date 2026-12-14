<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObservationCampagne extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'observations_campagne';

    protected $fillable = [
        'exploitation_id', 'campagne_id', 'user_id', 'description', 'photo', 'gravite', 'date_observation',
    ];

    protected function casts(): array
    {
        return ['date_observation' => 'date'];
    }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagne(): BelongsTo { return $this->belongsTo(Campagne::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
