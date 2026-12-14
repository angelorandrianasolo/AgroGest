<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use App\Models\Vente;
use App\Models\UniteMesure;
use App\Models\OperationFinanciere;
use App\Services\AuditService;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VenteController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $ventes = Vente::where('exploitation_id',$exploitation->id)->with(['campagne','recolte','lot','client','auteur','unite'])->latest('date_vente')->paginate(20)->withQueryString();
        $campagnes = $exploitation->campagnes()->orderBy('nom')->get();
        $recoltes = $exploitation->recoltes()->where('statut','validee')->with('campagne')->latest('date_recolte')->get();
        $lots = \App\Models\LotRecolte::where('exploitation_id',$exploitation->id)->where('statut','stocke')->with('recolte.campagne')->latest()->get();
        $clients = $exploitation->clients()->where('actif',true)->orderBy('nom')->get();
        $unites = UniteMesure::orderBy('nom')->get();
        return view('ventes.index', compact('exploitation','ventes','campagnes','recoltes','lots','clients','unites'));
    }

    public function store(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403);
        $data = $this->validated($request);
        $data = $this->assertTenant($exploitation,$data);
        $data['exploitation_id']=$exploitation->id; $data['user_id']=$request->user()->id;
        $data['montant_total'] = $data['montant_total'] ?? ((float)$data['quantite'] * (float)($data['prix_unitaire'] ?? 0));
        if (empty($data['numero_document'])) $data['numero_document'] = $this->numero($exploitation, $data['type_document']);

        $vente = DB::transaction(function () use ($data, $exploitation, $request) {
            $vente = Vente::create($data);
            AuditService::log('vente.creation',$vente,null,$vente->toArray(),$exploitation->id);
            if ($request->boolean('enregistrer_recette') && in_array($vente->statut, ['confirmee','livree','payee'], true)) {
                $op = OperationFinanciere::create([
                    'exploitation_id' => $exploitation->id,
                    'campagne_id' => $vente->campagne_id,
                    'user_id' => $request->user()->id,
                    'type' => 'recette',
                    'categorie' => 'vente',
                    'montant' => $vente->montant_total,
                    'date_operation' => $vente->date_vente,
                    'description' => 'Vente '.$vente->numero_document.' - '.$vente->produit.($vente->client?->nom ? ' ('.$vente->client->nom.')' : ''),
                ]);
                AuditService::log('finance.creation.depuis_vente',$op,null,$op->toArray(),$exploitation->id);
            }
            CacheService::forgetDashboard();
            return $vente;
        });

        return back()->with('success','Vente enregistrée.');
    }

    public function update(Request $request, Exploitation $exploitation, Vente $vente)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($vente->exploitation_id===$exploitation->id,404);
        $data=$this->validated($request); $data = $this->assertTenant($exploitation,$data);
        $data['montant_total'] = $data['montant_total'] ?? ((float)$data['quantite'] * (float)($data['prix_unitaire'] ?? 0));
        $before=$vente->toArray(); $vente->update($data);
        AuditService::log('vente.modification',$vente,$before,$vente->toArray(),$exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success','Vente mise à jour.');
    }

    public function destroy(Request $request, Exploitation $exploitation, Vente $vente)
    {
        abort_unless($request->user()->estGestionnaire($exploitation->id),403); abort_unless($vente->exploitation_id===$exploitation->id,404);
        $before=$vente->toArray();
        $vente->update(['statut' => 'annulee']);
        $vente->delete();
        AuditService::log('vente.archivage',$vente,$before,$vente->fresh()?->toArray(),$exploitation->id);
        CacheService::forgetDashboard();
        return back()->with('success','Vente archivée (marquée annulée).');
    }

    public function print(Request $request, Exploitation $exploitation, Vente $vente)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        abort_unless($vente->exploitation_id === $exploitation->id, 404);
        $vente->load(['client','campagne.culture','recolte','lot','unite','auteur','exploitation']);
        return view('ventes.print', compact('exploitation','vente'));
    }

    public function exportCsv(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->is_platform_admin || $request->user()->estMembreActif($exploitation->id), 403);
        $rows = Vente::where('exploitation_id',$exploitation->id)->with(['client','campagne','lot','unite'])->orderByDesc('date_vente')->get();
        $filename = 'ventes-exploitation-'.$exploitation->id.'.csv';
        $headers = ['Content-Type' => 'text/csv; charset=UTF-8','Content-Disposition' => "attachment; filename=\"$filename\""];
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['numero','type','date','client','campagne','lot','produit','quantite','unite','prix_unitaire','montant_total','statut','mode_paiement']);
            foreach ($rows as $v) {
                fputcsv($out, [$v->numero_document,$v->type_document,optional($v->date_vente)->format('Y-m-d'),$v->client?->nom,$v->campagne?->nom,$v->lot?->code_lot,$v->produit,$v->quantite,$v->unite?->symbole,$v->prix_unitaire,$v->montant_total,$v->statut,$v->mode_paiement]);
            }
            fclose($out);
        }, $filename, $headers);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campagne_id'=>['nullable','integer','exists:campagnes,id'],
            'recolte_id'=>['nullable','integer','exists:recoltes,id'],
            'lot_recolte_id'=>['nullable','integer','exists:lots_recoltes,id'],
            'client_id'=>['nullable','integer','exists:clients,id'],
            'numero_document'=>['nullable','string','max:60'],
            'type_document'=>['required','in:vente,bon_livraison,facture'],
            'date_vente'=>['required','date'],
            'produit'=>['required','string','max:150'],
            'quantite'=>['required','numeric','min:0.001'],
            'unite_id'=>['nullable','integer','exists:unites_mesure,id'],
            'prix_unitaire'=>['nullable','numeric','min:0'],
            'montant_total'=>['nullable','numeric','min:0'],
            'statut'=>['required','in:brouillon,confirmee,livree,payee,annulee'],
            'mode_paiement'=>['nullable','string','max:40'],
            'notes'=>['nullable','string'],
            'enregistrer_recette'=>['nullable','boolean'],
        ]);
    }
    private function assertTenant(Exploitation $exploitation, array $data): array
    {
        if(!empty($data['campagne_id'])) abort_unless($exploitation->campagnes()->where('id',$data['campagne_id'])->exists(),422);
        if(!empty($data['recolte_id'])) abort_unless($exploitation->recoltes()->where('id',$data['recolte_id'])->exists(),422);
        if(!empty($data['lot_recolte_id'])) {
            $lot = \App\Models\LotRecolte::where('id',$data['lot_recolte_id'])->where('exploitation_id',$exploitation->id)->first();
            abort_unless($lot,422);
            $data['recolte_id'] = $data['recolte_id'] ?? $lot->recolte_id;
            $data['campagne_id'] = $data['campagne_id'] ?? $lot->campagne_id;
            if (empty($data['produit']) || $data['produit'] === '') $data['produit'] = $lot->recolte?->campagne?->culture?->nom ?? $data['produit'];
            $vendu = \App\Models\Vente::where('lot_recolte_id',$lot->id)->where('statut','!=','annulee')->sum('quantite');
            $deja = (float) $vendu;
            if (request()->route('vente')) $deja -= (float) request()->route('vente')->quantite; // update case
            $restant = (float) $lot->quantite - $deja;
            if ((float)($data['quantite'] ?? 0) > $restant + 0.0001) {
                throw \Illuminate\Validation\ValidationException::withMessages(['quantite' => 'Quantité supérieure au restant du lot (reste '.rtrim(rtrim(number_format(max($restant,0),3,'.',''),'0'),'.').').']);
            }
        }
        if(!empty($data['client_id'])) abort_unless($exploitation->clients()->where('id',$data['client_id'])->exists(),422);
        return $data;
    }
    private function numero(Exploitation $exploitation, string $type): string
    {
        $prefix = match($type){'bon_livraison'=>'BL','facture'=>'FAC',default=>'VTE'};
        $count = Vente::where('exploitation_id',$exploitation->id)->where('type_document',$type)->count()+1;
        return $prefix.'-'.now()->format('Ymd').'-'.str_pad((string)$count,4,'0',STR_PAD_LEFT);
    }
}
