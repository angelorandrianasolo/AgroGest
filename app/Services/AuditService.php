<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public static function log(string $action, ?Model $entity = null, ?array $old = null, ?array $new = null, ?int $exploitationId = null): void
    {
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'exploitation_id' => $exploitationId ?? (is_object($entity) && isset($entity->exploitation_id) ? $entity->exploitation_id : null),
                'entite_type' => $entity ? $entity->getMorphClass() : 'systeme',
                'entite_id' => $entity?->getKey(),
                'action' => $action,
                'anciennes_valeurs' => $old,
                'nouvelles_valeurs' => $new,
                'ip_address' => Request::ip(),
            ]);
        } catch (\Throwable $e) {
            // Le journal d'audit ne doit pas bloquer le flux métier.
            report($e);
        }
    }
}
