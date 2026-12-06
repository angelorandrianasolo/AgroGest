<?php

namespace App\Notifications;

use App\Models\Stock;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StockCritiqueNotification extends Notification
{
    use Queueable;

    public function __construct(public Stock $stock)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'stock_id' => $this->stock->id,
            'intrant_id' => $this->stock->intrant_id,
            'exploitation_id' => $this->stock->exploitation_id,
            'quantite_disponible' => $this->stock->quantite_disponible,
            'seuil_alerte' => $this->stock->seuil_alerte,
            'message' => 'Le stock est critique pour l\'intrant #' . $this->stock->intrant_id,
        ];
    }
}
