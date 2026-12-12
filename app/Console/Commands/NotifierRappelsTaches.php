<?php

namespace App\Console\Commands;

use App\Models\TacheCulturale;
use App\Notifications\RappelTacheNotification;
use Illuminate\Console\Command;

class NotifierRappelsTaches extends Command
{
    protected $signature = 'taches:notifier-rappels';
    protected $description = 'Notifier les responsables des tâches dont le rappel est dû';

    public function handle(): int
    {
        $taches = TacheCulturale::with(['responsable','exploitation'])
            ->where('statut','planifiee')
            ->whereNotNull('rappel_le')
            ->whereDate('rappel_le','<=',now()->toDateString())
            ->get();
        $count = 0;
        foreach ($taches as $tache) {
            $user = $tache->responsable ?: $tache->exploitation?->membres()->wherePivot('role','gestionnaire')->wherePivot('statut','actif')->first();
            if (!$user) continue;
            $deja = $user->unreadNotifications()->where('type', RappelTacheNotification::class)
                ->get()->contains(fn($n) => ($n->data['tache_id'] ?? null) == $tache->id);
            if ($deja) continue;
            $user->notify(new RappelTacheNotification($tache));
            $count++;
        }
        $this->info("Notifications envoyées: {$count}");
        return self::SUCCESS;
    }
}
