<?php

namespace App\Jobs;

use App\Models\Campagne;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenererRapportCampagne implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $campagneId)
    {
    }

    public function handle(): void
    {
        $campagne = Campagne::with(['recoltes', 'traitements', 'activites'])->find($this->campagneId);
        if (! $campagne) {
            return;
        }

        // Job simple : trace un résumé (démonstration queue)
        Log::info('Rapport campagne généré', [
            'campagne_id' => $campagne->id,
            'recoltes' => $campagne->recoltes->count(),
            'traitements' => $campagne->traitements->count(),
            'activites' => $campagne->activites->count(),
        ]);
    }
}
