<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assolement;
use App\Models\Culture;
use App\Models\Exploitation;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssolementController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $assolements = Assolement::where('exploitation_id',$exploitation->id)->with(['parcelle','culturePrecedente','cultureSuivante'])->orderByDesc('annee')->paginate(20)->withQueryString();
        $parcelles = $exploitation->parcelles()->orderBy('nom')->get();
        $cultures = Culture::orderBy('nom')->get();
        $alertes = $this->alertesRotation($exploitation);
        return view('assolements.index', compact('exploitation','assolements','parcelles','cultures','alertes'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403);
        $data = $request->validate([
            'parcelle_id'=>['required','integer','exists:parcelles,id'],
            'culture_precedente_id'=>['nullable','integer','exists:cultures,id'],
            'culture_suivante_id'=>['required','integer','exists:cultures,id'],
            'annee'=>['nullable','integer','min:2000','max:2100'],
            'statut'=>['required','in:planifie,realise'],
            'notes'=>['nullable','string'],
        ]);
        abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(),422);
        $this->verifierRotation($exploitation, $data);
        $data['exploitation_id']=$exploitation->id;
        $a=Assolement::create($data);
        AuditService::log('assolement.creation',$a,null,$a->toArray(),$exploitation->id);
        return back()->with('success','Assolement enregistré.');
    }

    public function update(Request $request, Exploitation $exploitation, Assolement $assolement)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($assolement->exploitation_id===$exploitation->id,404);
        $data = $request->validate([
            'parcelle_id'=>['required','integer','exists:parcelles,id'],
            'culture_precedente_id'=>['nullable','integer','exists:cultures,id'],
            'culture_suivante_id'=>['required','integer','exists:cultures,id'],
            'annee'=>['nullable','integer','min:2000','max:2100'],
            'statut'=>['required','in:planifie,realise'],
            'notes'=>['nullable','string'],
        ]);
        abort_unless($exploitation->parcelles()->where('id',$data['parcelle_id'])->exists(),422);
        $this->verifierRotation($exploitation, $data, $assolement->id);
        $before=$assolement->toArray(); $assolement->update($data);
        AuditService::log('assolement.modification',$assolement,$before,$assolement->toArray(),$exploitation->id);
        return back()->with('success','Assolement mis à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Assolement $assolement)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($assolement->exploitation_id===$exploitation->id,404);
        $before=$assolement->toArray(); $assolement->delete();
        AuditService::log('assolement.suppression',$assolement,$before,null,$exploitation->id);
        return back()->with('success','Assolement supprimé.');
    }

    private function verifierRotation(Exploitation $exploitation, array $data, ?int $ignoreId = null): void
    {
        if (!empty($data['culture_precedente_id']) && (int)$data['culture_precedente_id'] === (int)$data['culture_suivante_id']) {
            throw ValidationException::withMessages(['culture_suivante_id'=>'Rotation déconseillée : la culture suivante est identique à la précédente sur la même parcelle.']);
        }

        $annee = !empty($data['annee']) ? (int) $data['annee'] : null;

        // Règle simple 1: même culture sur même parcelle l'année précédente (année explicite).
        if ($annee) {
            $exists = Assolement::where('exploitation_id',$exploitation->id)
                ->where('parcelle_id',$data['parcelle_id'])
                ->where('culture_suivante_id',$data['culture_suivante_id'])
                ->where('annee', $annee - 1)
                ->when($ignoreId, fn($q)=>$q->where('id','!=',$ignoreId))
                ->exists();
            if ($exists) {
                throw ValidationException::withMessages(['culture_suivante_id'=>'Rotation non conforme : cette culture a déjà été réalisée sur la même parcelle l\'année précédente.']);
            }
        }

        // Règle simple 2: dernier assolement connu de la parcelle (ordre année puis id) ne doit pas avoir la même culture.
        $dernier = Assolement::where('exploitation_id',$exploitation->id)
            ->where('parcelle_id',$data['parcelle_id'])
            ->when($ignoreId, fn($q)=>$q->where('id','!=',$ignoreId))
            ->when($annee, fn($q)=>$q->where(function($qq) use ($annee){ $qq->whereNull('annee')->orWhere('annee','<=',$annee); }))
            ->orderByRaw('annee is null') // années connues d'abord
            ->orderByDesc('annee')
            ->orderByDesc('id')
            ->first();
        if ($dernier && (int)$dernier->culture_suivante_id === (int)$data['culture_suivante_id']) {
            throw ValidationException::withMessages(['culture_suivante_id'=>'Rotation non conforme : la dernière culture enregistrée sur cette parcelle est identique.']);
        }
    }

    private function alertesRotation(Exploitation $exploitation): array
    {
        $items = [];
        $assolements = Assolement::where('exploitation_id',$exploitation->id)->with(['parcelle','cultureSuivante'])->orderBy('parcelle_id')->orderBy('annee')->get();
        $byParcelle = $assolements->groupBy('parcelle_id');
        foreach ($byParcelle as $rows) {
            $prev = null;
            foreach ($rows as $row) {
                if ($prev && $prev->culture_suivante_id === $row->culture_suivante_id) {
                    $items[] = "Parcelle {$row->parcelle?->nom}: même culture ({$row->cultureSuivante?->nom}) répétée ".($prev->annee ?: '?')." → ".($row->annee ?: '?').".";
                }
                $prev = $row;
            }
        }
        return $items;
    }
}
