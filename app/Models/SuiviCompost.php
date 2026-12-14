<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuiviCompost extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'suivi_composts';
    protected $fillable = ['exploitation_id','compost_id','user_id','date_releve','temperature','humidite','action','photo','notes'];
    protected function casts(): array { return ['date_releve'=>'date','temperature'=>'decimal:2','humidite'=>'decimal:2']; }

    public function exploitation(): BelongsTo { return $this->belongsTo(Exploitation::class); }
    public function compost(): BelongsTo { return $this->belongsTo(Compost::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
