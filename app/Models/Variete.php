<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variete extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['culture_id','exploitation_id','nom','cycle_jours','description','actif','photo'];
    protected function casts(): array { return ['actif' => 'boolean']; }
    public function culture(): BelongsTo { return $this->belongsTo(Culture::class); }
    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function campagnes(): HasMany { return $this->hasMany(Campagne::class); }
}
