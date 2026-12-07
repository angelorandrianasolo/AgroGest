<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'AgroGest') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#f4f1ea; --bg-warm:#efe9dc; --paper:#fbf9f4; --paper-2:#fffdf9;
            --ink:#1f2b22; --ink-muted:#5f6a61; --line:#d9d6cc; --line-light:#e7e4da;
            --moss:#1f4d36; --moss-2:#2f6a4a; --moss-soft:#e7efe9;
            --harvest:#d89b2b; --harvest-soft:#fbf3df;
            --clay:#b85c38; --clay-soft:#fdeee8;
            --danger:#b83f3a; --danger-soft:#fdebea;
            --ok:#2f7a57; --ok-soft:#e8f3ee;
            --radius:14px; --radius-sm:10px;
            --shadow:0 1px 2px rgba(31,43,34,.04), 0 8px 24px rgba(31,43,34,.06);
            --shadow-lg:0 10px 30px rgba(31,43,34,.10);
        }
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{
            margin:0; color:var(--ink); background:var(--bg);
            font-family:"Instrument Sans", "Segoe UI", sans-serif; line-height:1.45;
            min-height:100vh; overflow-x:hidden;
        }
        body::before{
            content:""; position:fixed; inset:0; z-index:-2; pointer-events:none;
            background:
                radial-gradient(1200px 500px at 10% -10%, rgba(216,155,43,.16), transparent 60%),
                radial-gradient(900px 500px at 90% 0%, rgba(47,106,74,.13), transparent 55%),
                linear-gradient(180deg, #f6f3ec 0%, var(--bg) 100%);
        }
        body::after{
            content:""; position:fixed; inset:0; z-index:-1; pointer-events:none; opacity:.35;
            background-image:radial-gradient(rgba(31,43,34,.055) .7px, transparent .7px);
            background-size:18px 18px;
            mask-image:linear-gradient(180deg, rgba(0,0,0,.6), rgba(0,0,0,.15));
        }
        a{color:var(--moss); text-decoration:none}
        a:hover{text-decoration:underline}
        h1,h2,h3,h4{font-family:"Fraunces", Georgia, serif; font-weight:700; line-height:1.15; letter-spacing:-.01em; margin:0 0 .6em; color:#18251d}
        h1{font-size:clamp(1.8rem,3.2vw,2.6rem); margin-bottom:.35em}
        h2{font-size:1.55rem} h3{font-size:1.15rem; margin-bottom:.5em}
        p{margin:0 0 .9em}
        .muted{color:var(--ink-muted)}

        /* Header */
        .site-header{
            position:sticky; top:0; z-index:40;
            background:rgba(31,77,54,.96); color:#f6f7f3;
            border-bottom:1px solid rgba(255,255,255,.08);
            backdrop-filter:blur(8px);
        }
        .header-inner{
            max-width:1280px; margin:0 auto; padding:14px 24px;
            display:flex; align-items:center; justify-content:space-between; gap:20px;
        }
        .brand{display:flex; align-items:center; gap:12px; color:#f7f6f1; text-decoration:none}
        .brand:hover{text-decoration:none; color:#fff}
        .brand-mark{
            width:38px; height:38px; border-radius:11px; flex:0 0 auto;
            background:linear-gradient(135deg, #f0c35a 0%, #d89b2b 45%, #c07a2a 100%);
            display:grid; place-items:center; color:#2a3a1f;
            box-shadow:inset 0 1px 0 rgba(255,255,255,.45), 0 4px 10px rgba(0,0,0,.15);
        }
        .brand-mark svg{width:22px; height:22px; display:block}
        .brand-name{font-family:"Fraunces", Georgia, serif; font-size:1.45rem; font-weight:700; line-height:1; letter-spacing:-.01em}
        .brand-tag{display:block; font-family:"Instrument Sans", sans-serif; font-size:.68rem; font-weight:600; letter-spacing:.14em; text-transform:uppercase; color:rgba(246,247,243,.72); margin-top:4px}
        .main-nav{display:flex; align-items:center; gap:6px; flex-wrap:wrap}
        .nav-link{
            color:rgba(246,247,243,.86); padding:9px 14px; border-radius:9px;
            font-size:.9rem; font-weight:600; text-decoration:none; transition:all .18s ease;
        }
        .nav-link:hover{background:rgba(255,255,255,.1); color:#fff; text-decoration:none}
        .nav-link.active{background:rgba(255,255,255,.14); color:#fff}
        .nav-user{display:flex; align-items:center; gap:14px; margin-left:10px; padding-left:16px; border-left:1px solid rgba(255,255,255,.18)}
        .user-chip{font-size:.84rem; color:rgba(246,247,243,.78); white-space:nowrap}
        .user-chip strong{color:#fff; font-weight:600}

        /* Layout */
        .page-wrap{max-width:1280px; margin:0 auto; padding:32px 24px 56px}
        .page-head{display:flex; align-items:flex-start; justify-content:space-between; gap:20px; margin-bottom:24px; flex-wrap:wrap}
        .page-head h1{margin-bottom:4px}
        .page-kicker{
            display:inline-flex; align-items:center; gap:8px; margin-bottom:10px;
            font-size:.72rem; font-weight:700; letter-spacing:.16em; text-transform:uppercase; color:var(--moss-2);
        }
        .page-kicker::before{content:""; width:18px; height:2px; background:var(--harvest); border-radius:2px}

        /* Cards */
        .card{
            background:var(--paper); border:1px solid var(--line);
            border-radius:var(--radius); padding:22px 24px; margin-bottom:20px;
            box-shadow:var(--shadow);
        }
        .card-header{display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:16px; flex-wrap:wrap}
        .card-header h2,.card-header h3{margin-bottom:2px}
        .card-sub{color:var(--ink-muted); font-size:.9rem; margin:0}
        .card.flush{padding:0; overflow:hidden}
        .card.flush .card-header{padding:20px 24px 0; margin-bottom:0}
        .card.flush .table-wrap{padding:0 8px 8px}

        /* Stats */
        .stats-grid{display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:16px; margin-bottom:24px}
        .stat-card{
            background:var(--paper); border:1px solid var(--line); border-radius:var(--radius);
            padding:20px 20px 18px; box-shadow:var(--shadow);
            transition:transform .18s ease, box-shadow .18s ease;
            position:relative; overflow:hidden;
        }
        .stat-card:hover{transform:translateY(-2px); box-shadow:var(--shadow-lg)}
        .stat-label{font-size:.74rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--ink-muted); margin-bottom:10px; display:block}
        .stat-value{font-family:"Fraunces", Georgia, serif; font-size:2rem; font-weight:700; line-height:1; color:var(--ink); font-variant-numeric:tabular-nums}
        .stat-value .unit{font-size:.95rem; font-weight:500; color:var(--ink-muted); font-family:"Instrument Sans", sans-serif; margin-left:4px}
        .stat-icon{
            position:absolute; top:16px; right:16px; width:36px; height:36px; border-radius:10px;
            display:grid; place-items:center; background:var(--moss-soft); color:var(--moss);
        }
        .stat-icon svg{width:18px; height:18px}
        .stat-icon.gold{background:var(--harvest-soft); color:#a86810}
        .stat-icon.clay{background:var(--clay-soft); color:var(--clay)}
        .stat-card.accent{border-color:#cfe0d4; background:linear-gradient(180deg,#f7fbf8 0%, var(--paper) 100%)}
        .stat-card.accent .stat-value{color:var(--moss)}

        /* Grid */
        .grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:16px}
        .grid-2{display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:20px}

        /* Module nav cards */
        .module-card{
            display:flex; gap:16px; align-items:flex-start;
            background:var(--paper); border:1px solid var(--line); border-radius:var(--radius);
            padding:20px; box-shadow:var(--shadow); color:inherit; text-decoration:none;
            transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .module-card:hover{transform:translateY(-2px); box-shadow:var(--shadow-lg); border-color:#bfd0c3; text-decoration:none}
        .module-icon{
            width:44px; height:44px; flex:0 0 auto; border-radius:12px;
            background:var(--moss-soft); color:var(--moss); display:grid; place-items:center;
        }
        .module-icon svg{width:22px; height:22px}
        .module-card h3{font-family:"Instrument Sans", sans-serif; font-size:1rem; font-weight:700; margin:0 0 4px; color:var(--ink)}
        .module-card p{margin:0; font-size:.86rem; color:var(--ink-muted); line-height:1.45}
        .module-arrow{margin-left:auto; color:#9aaa9f; align-self:center}
        .module-card:hover .module-arrow{color:var(--moss)}

        /* Buttons */
        .btn{
            display:inline-flex; align-items:center; gap:8px; justify-content:center;
            padding:10px 18px; border-radius:10px; border:1px solid transparent;
            background:var(--moss); color:#f7f8f5; font-family:"Instrument Sans", sans-serif;
            font-size:.88rem; font-weight:700; cursor:pointer; text-decoration:none;
            transition:all .18s ease; white-space:nowrap; line-height:1.2;
        }
        .btn:hover{background:var(--moss-2); color:#fff; text-decoration:none; transform:translateY(-1px)}
        .btn:active{transform:translateY(0)}
        .btn.secondary{background:#f3f1eb; color:var(--ink); border-color:var(--line)}
        .btn.secondary:hover{background:#ebe8e0; color:var(--ink)}
        .btn.danger{background:var(--danger-soft); color:var(--danger); border-color:#f2d6d4}
        .btn.danger:hover{background:#f9ddda}
        .btn.sm{padding:7px 12px; font-size:.8rem; border-radius:8px}
        .btn-ghost{background:transparent; color:rgba(246,247,243,.9); border:1px solid rgba(255,255,255,.25); padding:8px 14px}
        .btn-ghost:hover{background:rgba(255,255,255,.1); color:#fff; border-color:rgba(255,255,255,.4)}
        button.btn{appearance:none}

        /* Forms */
        label{display:block; font-size:.82rem; font-weight:600; color:#3f4a43; margin:10px 0 6px}
        input[type="text"],input[type="email"],input[type="password"],input[type="number"],input[type="date"],input[type="datetime-local"],input[type="file"],select,textarea{
            width:100%; padding:11px 13px; border-radius:10px; border:1px solid #cdcfc6;
            background:#fffdfa; color:var(--ink); font:inherit; font-size:.92rem;
            transition:border-color .15s ease, box-shadow .15s ease; min-height:44px;
        }
        input:focus,select:focus,textarea:focus{
            outline:none; border-color:#7da68a; box-shadow:0 0 0 4px rgba(47,106,74,.08);
        }
        textarea{min-height:96px; resize:vertical}
        input::placeholder,textarea::placeholder{color:#9aa39b}
        .form-row{margin-bottom:4px}
        .form-actions{margin-top:18px; display:flex; gap:10px; align-items:center; flex-wrap:wrap}
        .form-hint{font-size:.8rem; color:var(--ink-muted); margin-top:6px}
        .field-check{display:flex; align-items:flex-start; gap:10px; margin:8px 0; font-size:.9rem}
        .field-check input[type="checkbox"]{width:18px; height:18px; margin-top:2px; min-height:auto; accent-color:var(--moss)}
        .field-check label{margin:0; font-weight:500}

        /* Tables */
        .table-wrap{overflow-x:auto; -webkit-overflow-scrolling:touch}
        table{width:100%; border-collapse:separate; border-spacing:0; font-size:.9rem}
        th,td{padding:13px 14px; text-align:left; vertical-align:middle}
        th{
            font-size:.72rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
            color:var(--ink-muted); border-bottom:1px solid #cfd5cb; background:#f7f6f1;
            white-space:nowrap;
        }
        td{border-bottom:1px solid var(--line-light); color:#2a352d}
        tbody tr:hover{background:#f8f9f6}
        tbody tr:last-child td{border-bottom:none}
        .table-empty{color:var(--ink-muted); padding:28px 14px; text-align:center}

        /* Photo / hero */
        .hero-banner{
            position:relative; border-radius:18px; overflow:hidden; min-height:240px;
            display:flex; align-items:flex-end; margin-bottom:24px; border:1px solid #cfd8c9;
            box-shadow:var(--shadow-lg); background:#6a7f5f;
        }
        .hero-banner img{position:absolute; inset:0; width:100%; height:100%; object-fit:cover; filter:saturate(.82) contrast(.96) brightness(.82);}
        .hero-banner::after{content:""; position:absolute; inset:0; background:linear-gradient(180deg, rgba(24,35,24,.10) 0%, rgba(24,35,24,.25) 35%, rgba(24,35,24,.72) 100%);}
        .hero-content{position:relative; z-index:2; padding:28px 28px 24px; color:#f7f6f1; max-width:760px;}
        .hero-content .page-kicker{color:rgba(247,246,241,.82);} .hero-content .page-kicker::before{background:#f0c35a;}
        .hero-content h1{color:#fbfaf6; margin-bottom:8px; font-size:clamp(1.9rem,3.6vw,3rem);}
        .hero-content p{color:rgba(247,246,241,.88); margin:0; max-width:640px;}
        .hero-meta{display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;}
        .hero-pill{background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.22); color:#fff; padding:7px 12px; border-radius:999px; font-size:.78rem; font-weight:600; backdrop-filter:blur(4px);}

        /* Interactive */
        .filters-bar{display:flex; gap:12px; align-items:end; flex-wrap:wrap;}
        .filters-bar .form-row{margin:0; min-width:160px; flex:1;}
        .filters-bar .form-actions{margin:0;}
        .js-filter-input{max-width:320px;}
        .table-tools{display:flex; justify-content:space-between; gap:12px; align-items:center; margin:0 0 12px; flex-wrap:wrap;}
        .count-pill{font-size:.78rem; color:var(--ink-muted); background:#f3f1eb; padding:7px 10px; border-radius:999px; border:1px solid var(--line-light);}
        /* Pagination (Laravel default markup) */
        nav[role="navigation"]{margin-top:8px}
        nav[role="navigation"] svg{width:16px;height:16px}
        nav[role="navigation"] > div:first-child{display:none}
        nav[role="navigation"] .flex{display:flex; gap:6px; flex-wrap:wrap; align-items:center}
        nav[role="navigation"] span, nav[role="navigation"] a{
            display:inline-flex; align-items:center; justify-content:center; min-width:34px; min-height:34px;
            padding:6px 10px; border-radius:8px; border:1px solid var(--line); background:#fffdf9; color:var(--ink); font-size:.82rem; text-decoration:none;
        }
        nav[role="navigation"] span[aria-current="page"] span{background:var(--moss); color:#fff; border-color:var(--moss);}
        nav[role="navigation"] a:hover{background:#f3f1eb; text-decoration:none}
        nav[role="navigation"] span[aria-disabled="true"] span{color:#9aa39b; background:#f7f6f2;}

        .kbd{font-size:.72rem; color:var(--ink-muted);}
        .clickable-row{cursor:pointer;}
        .thumb{width:72px; height:52px; object-fit:cover; border-radius:10px; border:1px solid var(--line); background:#e8ebe4; display:block;}
        .photo-strip{display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-top:16px;}
        .photo-card{position:relative; border-radius:14px; overflow:hidden; min-height:140px; border:1px solid var(--line); box-shadow:var(--shadow);}
        .photo-card img{position:absolute; inset:0; width:100%; height:100%; object-fit:cover; transition:transform .35s ease, filter .35s ease; filter:saturate(.8) brightness(.88);}
        .photo-card:hover img{transform:scale(1.03); filter:saturate(.9) brightness(.95);}
        .photo-card span{position:absolute; left:12px; bottom:12px; z-index:2; color:#fff; font-weight:700; font-size:.86rem; text-shadow:0 1px 8px rgba(0,0,0,.35);}
        .photo-card::after{content:""; position:absolute; inset:0; background:linear-gradient(180deg, transparent 35%, rgba(20,30,20,.62) 100%);}

        /* Alerts */
        .alert{padding:14px 16px; border-radius:12px; margin-bottom:20px; font-size:.92rem; border:1px solid transparent}
        .alert.ok{background:var(--ok-soft); color:#1f5c40; border-color:#cfe3d8}
        .alert.err{background:var(--danger-soft); color:#8a2e2a; border-color:#f1d4d2}
        .alert ul{margin:6px 0 0; padding-left:18px}

        /* Badges */
        .badge{
            display:inline-flex; align-items:center; padding:5px 10px; border-radius:999px;
            font-size:.72rem; font-weight:700; letter-spacing:.02em; white-space:nowrap;
            background:#eef0ea; color:#556258; border:1px solid #dde2d8;
        }
        .badge.ok,.badge.validee,.badge.actif{background:#e8f2ec; color:#246147; border-color:#cfe2d7}
        .badge.warn,.badge.en_attente,.badge.planifiee{background:#fbf3df; color:#8a6514; border-color:#f0e2b8}
        .badge.danger,.badge.rejetee,.badge.annulee{background:#fdebea; color:#a13a36; border-color:#f2d4d2}
        .badge.info,.badge.en_cours{background:#eaf1f8; color:#3f6488; border-color:#d6e4f0}

        /* Details */
        details{border:1px solid var(--line-light); border-radius:10px; padding:10px 12px; background:#fcfcf9; margin:6px 0}
        details summary{cursor:pointer; font-weight:600; font-size:.84rem; color:var(--moss)}
        details[open] summary{margin-bottom:10px}
        details form{margin-top:8px}

        /* Misc */
        .stack{display:flex; flex-direction:column; gap:16px}
        .inline-form{display:inline}
        .actions-cell{display:flex; gap:8px; align-items:center; flex-wrap:wrap}
        .back-link{display:inline-flex; align-items:center; gap:6px; font-size:.86rem; font-weight:600; color:var(--ink-muted); margin-bottom:10px}
        .back-link:hover{color:var(--moss); text-decoration:none}
        .divider{height:1px; background:var(--line-light); margin:20px 0}
        .meta-list{display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:14px 24px}
        .meta-item .k{display:block; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.07em; color:var(--ink-muted); margin-bottom:4px}
        .meta-item .v{font-size:.98rem; color:var(--ink); font-weight:500}
        .note{padding:12px 14px; background:#f6f7f3; border:1px solid var(--line-light); border-radius:10px; font-size:.86rem; color:var(--ink-muted)}

        /* Auth */
        .auth-wrap{min-height:calc(100vh - 76px); display:grid; grid-template-columns:1.1fr .9fr; gap:0; margin:-32px -24px -56px}
        .auth-visual{
            padding:56px 48px; display:flex; flex-direction:column; justify-content:flex-end;
            background:
                linear-gradient(180deg, rgba(24,52,38,.18) 0%, rgba(24,52,38,.72) 100%),
                linear-gradient(135deg, #4a7a56 0%, #2f5f43 35%, #7a8a52 70%, #c9a45a 100%);
            color:#f5f4ee; position:relative; overflow:hidden; min-height:560px;
        }
        .auth-visual::before{
            content:""; position:absolute; inset:0; opacity:.18;
            background-image:repeating-linear-gradient(135deg, transparent, transparent 18px, rgba(255,255,255,.08) 18px, rgba(255,255,255,.08) 19px);
        }
        .auth-visual-inner{position:relative; max-width:520px}
        .auth-eyebrow{font-size:.74rem; font-weight:700; letter-spacing:.18em; text-transform:uppercase; color:rgba(245,244,238,.78); margin-bottom:18px; display:flex; align-items:center; gap:10px}
        .auth-eyebrow::before{content:""; width:22px; height:2px; background:#e6c06a}
        .auth-visual h1{color:#f8f7f2; font-size:clamp(2.2rem,4vw,3.6rem); margin-bottom:16px; line-height:1.08}
        .auth-visual p{font-size:1.02rem; color:rgba(245,244,238,.84); max-width:420px; line-height:1.7}
        .auth-features{display:flex; gap:18px 28px; flex-wrap:wrap; margin-top:36px}
        .auth-feature{font-size:.82rem; color:rgba(245,244,238,.8); display:flex; align-items:center; gap:8px}
        .auth-feature::before{content:""; width:6px; height:6px; background:#e6c06a; border-radius:50%}
        .auth-panel{display:flex; align-items:center; justify-content:center; padding:48px 24px; background:linear-gradient(180deg,#f8f6f1,#f2eee6)}
        .auth-card{width:100%; max-width:440px; background:var(--paper); border:1px solid var(--line); border-radius:20px; padding:36px 32px; box-shadow:var(--shadow-lg)}
        .auth-card h2{font-size:1.9rem; margin-bottom:6px}
        .auth-card .sub{color:var(--ink-muted); margin-bottom:24px; font-size:.94rem}
        .demo-box{margin-top:22px; padding:14px 16px; background:#f6f5f0; border:1px solid var(--line-light); border-radius:12px; font-size:.8rem; color:var(--ink-muted)}
        .demo-box strong{color:var(--ink); display:block; margin-bottom:6px; font-size:.78rem}

        /* Animations */
        @keyframes rise{from{opacity:0; transform:translateY(10px)} to{opacity:1; transform:translateY(0)}}
        .reveal{animation:rise .55s ease both}
        .delay-1{animation-delay:.06s} .delay-2{animation-delay:.12s} .delay-3{animation-delay:.18s} .delay-4{animation-delay:.24s}

        /* Responsive */
        @media (max-width: 1000px){
            .stats-grid{grid-template-columns:repeat(2, minmax(0,1fr))}
            .grid-2{grid-template-columns:1fr}
            .auth-wrap{grid-template-columns:1fr; margin:-24px -16px -40px}
            .auth-visual{min-height:320px; padding:40px 24px}
            .auth-panel{padding:28px 16px 40px}
        }
        @media (max-width: 720px){
            .header-inner{padding:14px 16px; flex-wrap:wrap}
            .nav-user{margin-left:0; padding-left:0; border-left:0; width:100%; justify-content:space-between}
            .main-nav{width:100%; order:3}
            .page-wrap{padding:24px 16px 40px}
            .stats-grid{grid-template-columns:1fr 1fr; gap:12px}
            .stat-card{padding:16px}
            .stat-value{font-size:1.7rem}
            .card{padding:18px 16px}
            .page-head{flex-direction:column; align-items:flex-start}
            .auth-card{padding:28px 22px}
            th,td{padding:11px 10px}
            .hero-banner{min-height:200px;} .hero-content{padding:22px 18px;}
            .photo-strip{grid-template-columns:1fr;}
        }
        @media (max-width: 480px){
            .stats-grid{grid-template-columns:1fr}
            .brand-tag{display:none}
        }
        @media (prefers-reduced-motion: reduce){
            *,*::before,*::after{animation:none !important; transition:none !important; scroll-behavior:auto !important}
        }
    </style>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20V10"/><path d="M12 10c-2.5 0-5-2-5.5-5.5C10 4 12 6 12 10Z"/><path d="M12 13c2.8 0 5.8-2.2 6.5-6.2C14.5 6.2 12 8.8 12 13Z"/><path d="M7 20h10"/>
                </svg>
            </span>
            <span>
                <span class="brand-name">AgroGest</span>
                <span class="brand-tag">Gestion maraîchère</span>
            </span>
        </a>
        <nav class="main-nav">
            @auth
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Tableau de bord</a>
                <a class="nav-link {{ request()->routeIs('exploitations.*') ? 'active' : '' }}" href="{{ route('exploitations.index') }}">Exploitations</a>
                <a class="nav-link {{ request()->routeIs('recherche.*') ? 'active' : '' }}" href="{{ route('recherche.index') }}">Recherche</a>
                <a class="nav-link {{ request()->routeIs('cultures.*') ? 'active' : '' }}" href="{{ route('cultures.index') }}">Cultures</a>
                <a class="nav-link {{ request()->routeIs('unites.*') ? 'active' : '' }}" href="{{ route('unites.index') }}">Unités</a>
                @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">Notifications @if($unread>0)<span class="badge warn" style="margin-left:4px;">{{ $unread }}</span>@endif</a>
                @if(auth()->user()->is_platform_admin)
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Utilisateurs</a>
                @endif
                <div class="nav-user">
                    <a class="user-chip" href="{{ route('profil.edit') }}" style="text-decoration:none;">Connecté : <strong>{{ auth()->user()->nom }}</strong></a>
                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button class="btn btn-ghost sm" type="submit">Déconnexion</button>
                    </form>
                </div>
            @else
                <a class="nav-link active" href="{{ route('login') }}">Connexion</a>
            @endauth
        </nav>
    </div>
</header>

<main class="page-wrap">
    @if(session('success'))
        <div class="alert ok reveal">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert err reveal">
            <strong>Veuillez corriger les points suivants :</strong>
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</main>
<script>
(function(){
  // Confirmation on destructive actions
  document.addEventListener('submit', function(e){
    const f = e.target;
    if (f.matches('[data-confirm]')) {
      if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    }
  });
  // Simple client-side table filter
  document.querySelectorAll('[data-table-filter]').forEach(function(input){
    const table = document.querySelector(input.getAttribute('data-table-filter'));
    if(!table) return;
    const counter = input.getAttribute('data-count-target') ? document.querySelector(input.getAttribute('data-count-target')) : null;
    input.addEventListener('input', function(){
      const q = input.value.toLowerCase().trim();
      let visible = 0;
      table.querySelectorAll('tbody tr').forEach(function(tr){
        if (tr.querySelector('.table-empty')) return;
        const ok = !q || tr.textContent.toLowerCase().indexOf(q) !== -1;
        tr.style.display = ok ? '' : 'none';
        if (ok) visible++;
      });
      if (counter) counter.textContent = visible + ' résultat(s)';
    });
  });
  // Auto-hide success alerts
  const ok = document.querySelector('.alert.ok');
  if (ok) setTimeout(function(){ ok.style.transition='opacity .4s'; ok.style.opacity='0'; setTimeout(()=>ok.remove(), 400); }, 4500);
})();
</script>
</body>
</html>
