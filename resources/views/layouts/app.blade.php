<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'AgroGest') }}</title>
    <style>
        body{font-family:Arial,sans-serif;margin:0;background:#f6f8f5;color:#1f2d1f}
        header{background:#2f6b3a;color:#fff;padding:12px 20px}
        header a{color:#fff;margin-right:12px;text-decoration:none;font-weight:bold}
        .container{max-width:1100px;margin:20px auto;padding:0 16px}
        .card{background:#fff;border:1px solid #dbe5d8;border-radius:8px;padding:16px;margin-bottom:16px}
        table{width:100%;border-collapse:collapse} th,td{padding:8px;border-bottom:1px solid #e5e9e2;text-align:left}
        .btn{display:inline-block;padding:8px 12px;background:#2f6b3a;color:#fff;border:none;border-radius:6px;text-decoration:none;cursor:pointer}
        .btn.secondary{background:#6b7280}.btn.danger{background:#b91c1c}
        input,select,textarea{width:100%;padding:8px;border:1px solid #cfd8c9;border-radius:6px;margin:4px 0 10px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
        .alert{padding:10px;border-radius:6px;margin-bottom:12px}.alert.ok{background:#e8f5e9}.alert.err{background:#fdecea;color:#8a1f17}
        nav form{display:inline}
    </style>
</head>
<body>
<header>
    <div class="container" style="margin:0 auto;padding:0 16px;display:flex;justify-content:space-between;align-items:center;">
        <div><strong>AgroGest</strong> — {{ config('app.name') }}</div>
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">Tableau de bord</a>
                <a href="{{ route('exploitations.index') }}">Exploitations</a>
                <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf <button class="btn secondary" type="submit">Déconnexion</button></form>
            @else
                <a href="{{ route('login') }}">Connexion</a>
            @endauth
        </nav>
    </div>
</header>
<div class="container">
    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert err">
            <ul style="margin:0;padding-left:18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</div>
</body>
</html>
