<?php

namespace App\Notifications;

use App\Models\Campagne;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RapportCampagnePretNotification extends Notification
{
    use Queueable;

    public function __construct(public Campagne $campagne, public string $path)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'rapport_campagne',
            'campagne_id' => $this->campagne->id,
            'campagne_nom' => $this->campagne->nom,
            'path' => $this->path,
            'message' => "Le rapport de la campagne « {$this->campagne->nom} » est prêt.",
        ];
    }
}
