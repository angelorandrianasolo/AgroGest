<?php

namespace App\Listeners;

use App\Events\StockCritical;
use App\Models\ExploitationUser;
use App\Notifications\StockCritiqueNotification;
use Illuminate\Support\Facades\Notification;

class NotifierStockCritique
{
    public function handle(StockCritical $event): void
    {
        $stock = $event->stock;
        $gestionnaires = ExploitationUser::query()
            ->where('exploitation_id', $stock->exploitation_id)
            ->where('role', 'gestionnaire')
            ->where('statut', 'actif')
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter();

        if ($gestionnaires->isNotEmpty()) {
            Notification::send($gestionnaires, new StockCritiqueNotification($stock));
        }
    }
}
