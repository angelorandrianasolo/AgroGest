<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMouvementStockRequest;
use App\Http\Resources\MouvementStockResource;
use App\Models\Exploitation;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        abort_unless($request->user()->estMembreActif($exploitation->id) || $request->user()->is_platform_admin, 403);

        $stocks = Stock::query()
            ->where('exploitation_id', $exploitation->id)
            ->with('intrant')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $stocks]);
    }

    public function storeMouvement(StoreMouvementStockRequest $request, Exploitation $exploitation, StockService $service)
    {
        $user = $request->user();
        abort_unless($user->estMembreActif($exploitation->id), 403);

        $data = $request->validated();
        $data['stock_id'] = $request->integer('stock_id');

        $type = $data['type_mouvement'];
        $gestionnaireSeulement = in_array($type, ['stock_initial', 'entree', 'ajustement_positif', 'ajustement_negatif', 'sortie'], true);
        if ($gestionnaireSeulement) {
            abort_unless($user->estGestionnaire($exploitation->id), 403);
        } elseif ($type === 'consommation' && $user->roleDansExploitation($exploitation->id) === 'agent' && ! $user->is_platform_admin) {
            abort_unless(!empty($data['campagne_id']) && $user->peutSurCampagne((int) $data['campagne_id'], 'peut_enregistrer_traitements'), 403);
        }

        $mouvement = $service->enregistrerMouvement($data, $user, $exploitation);

        return (new MouvementStockResource($mouvement))
            ->response()
            ->setStatusCode(201);
    }
}
