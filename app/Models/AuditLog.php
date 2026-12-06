<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id', 'exploitation_id', 'entite_type', 'entite_id', 'action',
        'anciennes_valeurs', 'nouvelles_valeurs', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'anciennes_valeurs' => 'array',
            'nouvelles_valeurs' => 'array',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
}
