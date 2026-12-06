<?php

namespace App\Models;

use App\Enums\RoleExploitation;
use App\Enums\StatutMembre;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nom',
        'email',
        'password',
        'is_platform_admin',
        'statut',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
        ];
    }

    public function exploitations(): BelongsToMany
    {
        return $this->belongsToMany(Exploitation::class, 'exploitation_user')
            ->withPivot(['role', 'statut', 'date_adhesion'])
            ->withTimestamps();
    }

    public function exploitationMembres(): HasMany
    {
        return $this->hasMany(ExploitationUser::class);
    }

    public function campagnesAffectees(): BelongsToMany
    {
        return $this->belongsToMany(Campagne::class, 'campagne_user')
            ->withPivot([
                'affecte_par',
                'affecte_le',
                'actif',
                'peut_enregistrer_activites',
                'peut_enregistrer_traitements',
                'peut_declarer_recoltes',
            ])
            ->withTimestamps();
    }

    public function estMembreActif(int $exploitationId): bool
    {
        return $this->exploitationMembres()
            ->where('exploitation_id', $exploitationId)
            ->where('statut', StatutMembre::Actif->value)
            ->exists();
    }

    public function estGestionnaire(int $exploitationId): bool
    {
        return $this->exploitationMembres()
            ->where('exploitation_id', $exploitationId)
            ->where('role', RoleExploitation::Gestionnaire->value)
            ->where('statut', StatutMembre::Actif->value)
            ->exists();
    }

    public function roleDansExploitation(int $exploitationId): ?string
    {
        $membre = $this->exploitationMembres()
            ->where('exploitation_id', $exploitationId)
            ->where('statut', StatutMembre::Actif->value)
            ->first();

        return $membre?->role;
    }
}
