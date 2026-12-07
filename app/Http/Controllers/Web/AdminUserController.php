<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->is_platform_admin, 403);
        $q = User::query()->orderBy('nom');
        if ($request->filled('q')) {
            $term = $request->string('q');
            $q->where(fn($qq) => $qq->where('nom','like',"%$term%")->orWhere('email','like',"%$term%"));
        }
        $sort = in_array($request->string('sort')->toString(), ['nom','email','statut','created_at']) ? $request->string('sort')->toString() : 'nom';
        $dir = $request->string('dir')->toString() === 'desc' ? 'desc' : 'asc';
        $users = $q->orderBy($sort,$dir)->paginate(20)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'nom' => ['required','string','max:255'],
            'email' => ['required','email','max:255','unique:users,email'],
            'password' => ['required', Password::min(8)],
            'is_platform_admin' => ['nullable','boolean'],
            'statut' => ['required','in:actif,inactif'],
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['is_platform_admin'] = (bool)($data['is_platform_admin'] ?? false);
        User::create($data);
        return back()->with('success', 'Utilisateur créé.');
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->is_platform_admin, 403);
        $data = $request->validate([
            'nom' => ['required','string','max:255'],
            'email' => ['required','email','max:255','unique:users,email,'.$user->id],
            'is_platform_admin' => ['nullable','boolean'],
            'statut' => ['required','in:actif,inactif'],
            'password' => ['nullable', Password::min(8)],
        ]);
        if (!empty($data['password'])) $data['password'] = Hash::make($data['password']); else unset($data['password']);
        $data['is_platform_admin'] = (bool)($data['is_platform_admin'] ?? false);
        $user->update($data);
        return back()->with('success', 'Utilisateur mis à jour.');
    }
}
