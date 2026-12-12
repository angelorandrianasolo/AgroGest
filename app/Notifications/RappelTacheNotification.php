<?php

namespace App\Notifications;

use App\Models\TacheCulturale;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RappelTacheNotification extends Notification
{
    use Queueable;

    public function __construct(public TacheCulturale $tache) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tache_id' => $this->tache->id,
            'titre' => $this->tache->titre,
            'date_prevue' => optional($this->tache->date_prevue)->toDateString(),
            'rappel_le' => optional($this->tache->rappel_le)->toDateString(),
            'exploitation_id' => $this->tache->exploitation_id,
            'message' => "Rappel: la tâche \"{$this->tache->titre}\" est prévue le ".optional($this->tache->date_prevue)->format('d/m/Y').'.',
        ];
    }
}
