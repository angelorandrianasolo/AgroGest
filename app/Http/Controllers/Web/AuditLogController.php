<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Exploitation;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request, Exploitation $exploitation)
    {
        $user = $request->user();
        abort_unless($user->is_platform_admin || $user->estGestionnaire($exploitation->id), 403);

        $q = AuditLog::query()
            ->where('exploitation_id', $exploitation->id)
            ->with('user')
            ->latest();

        if ($request->filled('action')) {
            $q->where('action', 'like', '%' . $request->string('action') . '%');
        }
        if ($request->filled('entite_type')) {
            $q->where('entite_type', 'like', '%' . $request->string('entite_type') . '%');
        }
        if ($request->filled('user')) {
            $q->whereHas('user', fn($uq) => $uq->where('nom', 'like', '%' . $request->string('user') . '%'));
        }

        $logs = $q->paginate(20)->withQueryString();
        return view('audit.index', compact('exploitation', 'logs'));
    }
}
