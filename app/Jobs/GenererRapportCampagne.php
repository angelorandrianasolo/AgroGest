<?php

namespace App\Jobs;

use App\Models\Activite;
use App\Models\Campagne;
use App\Models\MouvementStock;
use App\Models\OperationFinanciere;
use App\Models\Recolte;
use App\Models\Traitement;
use App\Models\User;
use App\Notifications\RapportCampagnePretNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenererRapportCampagne implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $campagneId, public ?int $requestedBy = null)
    {
    }

    public function handle(): void
    {
        $campagne = Campagne::with(['exploitation', 'parcelle', 'culture', 'varieteRef'])->find($this->campagneId);
        if (! $campagne) {
            return;
        }

        $rows = [
            ['Section', 'Indicateur', 'Valeur'],
            ['Campagne', 'Nom', $campagne->nom],
            ['Campagne', 'Exploitation', $campagne->exploitation?->nom],
            ['Campagne', 'Parcelle', $campagne->parcelle?->nom],
            ['Campagne', 'Culture', $campagne->culture?->nom],
            ['Campagne', 'Variété', $campagne->varieteRef?->nom ?? $campagne->variete],
            ['Campagne', 'Statut', $campagne->statut?->value ?? (string) $campagne->statut],
            ['Activités', 'Nombre', Activite::where('campagne_id', $campagne->id)->count()],
            ['Traitements', 'Nombre', Traitement::where('campagne_id', $campagne->id)->count()],
            ['Récoltes', 'Quantité validée', Recolte::where('campagne_id', $campagne->id)->where('statut', 'validee')->sum('quantite')],
            ['Récoltes', 'Quantité en attente', Recolte::where('campagne_id', $campagne->id)->where('statut', 'en_attente')->sum('quantite')],
            ['Finances', 'Recettes', OperationFinanciere::where('campagne_id', $campagne->id)->where('type', 'recette')->sum('montant')],
            ['Finances', 'Dépenses', OperationFinanciere::where('campagne_id', $campagne->id)->where('type', 'depense')->sum('montant')],
            ['Stocks', 'Mouvements liés', MouvementStock::where('campagne_id', $campagne->id)->count()],
        ];

        $dir = 'rapports';
        $name = sprintf('rapport-campagne-%d-%s.csv', $campagne->id, now()->format('Ymd_His'));
        $path = $dir.'/'.$name;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v), $row));
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        Storage::disk('local')->put($path, $csv);

        Log::info('Rapport campagne généré', [
            'campagne_id' => $campagne->id,
            'path' => $path,
            'requested_by' => $this->requestedBy,
        ]);

        $user = $this->requestedBy ? User::find($this->requestedBy) : null;
        if ($user) {
            $user->notify(new RapportCampagnePretNotification($campagne, $path));
        }
    }
}
