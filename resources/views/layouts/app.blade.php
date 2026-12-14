<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#153a2b">
    <title>@yield('title', 'AgroGest — Pilotage maraîcher')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#f2eee4; --bg-2:#ebe5d7; --paper:#fffdf8; --paper-2:#faf6ed; --paper-3:#f5f0e4;
            --ink:#17251d; --ink-2:#2c3a31; --muted:#677267; --muted-2:#8a948a;
            --line:#dcd5c5; --line-2:#eae4d6;
            --forest:#153a2b; --forest-2:#1e513b; --forest-3:#2b6b4e; --forest-soft:#e2ede5;
            --gold:#d7a03a; --gold-2:#b47f22; --gold-soft:#fbf1d8;
            --clay:#b45f3f; --clay-soft:#fbe9e1;
            --danger:#b13a35; --danger-soft:#fbe8e6;
            --ok:#2c7a55; --ok-soft:#e5f2ea;
            --info:#3f6b8f; --info-soft:#e8f0f7;
            --radius:16px; --radius-sm:11px; --radius-xs:8px;
            --shadow:0 1px 2px rgba(23,37,29,.04), 0 10px 28px -18px rgba(23,37,29,.35);
            --shadow-lg:0 18px 48px -22px rgba(23,37,29,.42);
            --ring:0 0 0 4px rgba(43,107,78,.14);
            --sidebar-w:272px; --sidebar-w-collapsed:86px; --topbar-h:70px;
            --ease:cubic-bezier(.22,.61,.36,1);
            --font-display:"Fraunces", Georgia, "Times New Roman", serif;
            --font-body:"Inter", "Segoe UI", system-ui, sans-serif;
        }
        html[data-theme="dark"]{
            --bg:#0e1813; --bg-2:#0a120e; --paper:#15231b; --paper-2:#1a2a21; --paper-3:#1e2f25;
            --ink:#edf3ee; --ink-2:#d5e1d8; --muted:#9fb0a4; --muted-2:#7e8f83;
            --line:#2a3d32; --line-2:#22352b;
            --forest:#0b2419; --forest-2:#123327; --forest-3:#2e7757; --forest-soft:#1b3a2a;
            --gold:#e5b45a; --gold-2:#c99a3e; --gold-soft:#322814;
            --clay:#d6835f; --clay-soft:#39241c;
            --danger:#e07a73; --danger-soft:#3a1e1c;
            --ok:#63b98d; --ok-soft:#173327;
            --info:#7fb0d4; --info-soft:#182a38;
            --shadow:0 1px 2px rgba(0,0,0,.25), 0 12px 32px -20px rgba(0,0,0,.7);
            --shadow-lg:0 24px 60px -24px rgba(0,0,0,.8);
            --ring:0 0 0 4px rgba(99,185,141,.18);
        }
        *,*::before,*::after{box-sizing:border-box}
        html{scroll-behavior:smooth; -webkit-text-size-adjust:100%}
        body{
            margin:0; min-height:100vh; color:var(--ink); background:var(--bg);
            font-family:var(--font-body); line-height:1.55; font-size:15px;
            -webkit-font-smoothing:antialiased; overflow-x:hidden;
            transition:background .3s var(--ease), color .3s var(--ease);
        }
        body::before{
            content:""; position:fixed; inset:0; z-index:-2; pointer-events:none;
            background:
                radial-gradient(1100px 520px at 8% -8%, rgba(215,160,58,.14), transparent 60%),
                radial-gradient(900px 520px at 100% 0%, rgba(43,107,78,.12), transparent 58%),
                linear-gradient(180deg, var(--bg-2) 0%, var(--bg) 42%);
        }
        body::after{
            content:""; position:fixed; inset:0; z-index:-1; pointer-events:none; opacity:.4;
            background-image:radial-gradient(rgba(23,37,29,.10) .6px, transparent .6px);
            background-size:19px 19px;
            mask-image:linear-gradient(180deg, rgba(0,0,0,.5), rgba(0,0,0,.08) 70%, transparent);
        }
        html[data-theme="dark"] body::after{opacity:.22}
        a{color:var(--forest-3); text-decoration:none}
        a:hover{text-decoration:underline}
        h1,h2,h3,h4{font-family:var(--font-display); font-weight:600; line-height:1.12; letter-spacing:-.015em; margin:0 0 .55em; color:var(--ink)}
        h1{font-size:clamp(1.9rem,3.1vw,2.75rem); font-weight:700}
        h2{font-size:1.6rem} h3{font-size:1.16rem; margin-bottom:.45em}
        h4{font-size:1rem}
        p{margin:0 0 .9em}
        .muted{color:var(--muted)}
        .text-muted{color:var(--muted)}
        .small{font-size:.82rem}
        ::selection{background:rgba(215,160,58,.32); color:var(--ink)}
        :focus-visible{outline:2px solid var(--forest-3); outline-offset:2px; border-radius:6px}

        /* ============ App frame ============ */
        .app-frame{display:flex; min-height:100vh}
        .sidebar{
            position:fixed; inset:0 auto 0 0; z-index:60; width:var(--sidebar-w);
            display:flex; flex-direction:column;
            color:#e9f0e9;
            background:
                radial-gradient(600px 300px at 0% 0%, rgba(215,160,58,.18), transparent 62%),
                radial-gradient(700px 420px at 110% 100%, rgba(46,119,87,.42), transparent 60%),
                linear-gradient(178deg, #14392a 0%, #0f2e21 52%, #0b2419 100%);
            border-right:1px solid rgba(255,255,255,.07);
            box-shadow:18px 0 50px -34px rgba(0,0,0,.6);
            transition:width .3s var(--ease), transform .3s var(--ease);
        }
        .sidebar::before{
            content:""; position:absolute; inset:0; pointer-events:none; opacity:.35;
            background-image:linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px),linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size:34px 34px;
            mask-image:linear-gradient(180deg, rgba(0,0,0,.8), transparent 75%);
        }
        .sidebar-head{
            position:relative; display:flex; align-items:center; gap:12px;
            padding:20px 18px 16px; min-height:var(--topbar-h);
        }
        .brand{display:flex; align-items:center; gap:12px; min-width:0; color:#f7f5ec; text-decoration:none}
        .brand:hover{text-decoration:none; color:#fff}
        .brand-mark{
            position:relative; width:42px; height:42px; flex:0 0 auto; border-radius:13px;
            display:grid; place-items:center; color:#22351c;
            background:linear-gradient(145deg,#f4cd7c 0%, #d7a03a 48%, #b47f22 100%);
            box-shadow:inset 0 1px 0 rgba(255,255,255,.55), 0 8px 20px -6px rgba(0,0,0,.5);
        }
        .brand-mark svg{width:24px; height:24px}
        .brand-text{display:flex; flex-direction:column; min-width:0; overflow:hidden; white-space:nowrap}
        .brand-name{font-family:var(--font-display); font-size:1.42rem; font-weight:700; line-height:1.05; letter-spacing:-.02em}
        .brand-tag{font-size:.65rem; font-weight:600; letter-spacing:.18em; text-transform:uppercase; color:rgba(233,240,233,.62); margin-top:3px}
        .sidebar-toggle{
            margin-left:auto; width:32px; height:32px; flex:0 0 auto; display:grid; place-items:center;
            border:1px solid rgba(255,255,255,.16); background:rgba(255,255,255,.06); color:rgba(255,255,255,.8);
            border-radius:9px; cursor:pointer; transition:.2s var(--ease);
        }
        .sidebar-toggle:hover{background:rgba(255,255,255,.14); color:#fff}
        .sidebar-toggle svg{width:16px; height:16px}

        .sidebar-scroll{position:relative; flex:1; overflow-y:auto; overflow-x:hidden; padding:6px 12px 18px; scrollbar-width:thin; scrollbar-color:rgba(255,255,255,.18) transparent}
        .sidebar-scroll::-webkit-scrollbar{width:6px}
        .sidebar-scroll::-webkit-scrollbar-thumb{background:rgba(255,255,255,.16); border-radius:99px}
        .nav-search{position:relative; margin:2px 4px 12px}
        .nav-search svg{position:absolute; left:11px; top:50%; transform:translateY(-50%); width:15px; height:15px; color:rgba(233,240,233,.5)}
        .nav-search input{
            width:100%; min-height:38px; padding:8px 10px 8px 34px; font-size:.82rem;
            color:#f2f7f2; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.11);
            border-radius:10px; outline:none; transition:.2s var(--ease);
        }
        .nav-search input::placeholder{color:rgba(233,240,233,.45)}
        .nav-search input:focus{background:rgba(255,255,255,.11); border-color:rgba(244,205,124,.55); box-shadow:0 0 0 3px rgba(244,205,124,.12)}
        .nav-section{margin:14px 0 4px}
        .nav-section-label{
            display:flex; align-items:center; gap:8px; padding:0 12px 7px;
            font-size:.63rem; font-weight:700; letter-spacing:.2em; text-transform:uppercase; color:rgba(233,240,233,.42);
        }
        .nav-section-label::after{content:""; flex:1; height:1px; background:rgba(255,255,255,.09)}
        .nav-item{
            position:relative; display:flex; align-items:center; gap:11px;
            padding:9px 12px; margin:2px 0; border-radius:10px;
            color:rgba(233,240,233,.78); font-size:.875rem; font-weight:500; text-decoration:none;
            transition:background .18s var(--ease), color .18s var(--ease), transform .18s var(--ease);
            white-space:nowrap;
        }
        .nav-item:hover{background:rgba(255,255,255,.075); color:#fff; text-decoration:none; transform:translateX(2px)}
        .nav-item.active{background:linear-gradient(90deg, rgba(244,205,124,.17), rgba(255,255,255,.06)); color:#fff; font-weight:600; box-shadow:inset 0 0 0 1px rgba(244,205,124,.16)}
        .nav-item.active::before{content:""; position:absolute; left:-12px; top:9px; bottom:9px; width:3px; border-radius:0 3px 3px 0; background:var(--gold)}
        .nav-item svg{width:18px; height:18px; flex:0 0 auto; opacity:.85}
        .nav-item.active svg{opacity:1; color:#f4cd7c}
        .nav-item .nav-label{overflow:hidden; text-overflow:ellipsis}
        .nav-item .nav-badge{
            margin-left:auto; min-width:20px; height:20px; padding:0 6px; display:inline-flex; align-items:center; justify-content:center;
            border-radius:999px; font-size:.68rem; font-weight:700; background:var(--gold); color:#2a2410;
        }
        .nav-sub{display:flex; flex-direction:column; gap:1px; margin:2px 0 4px 14px; padding-left:14px; border-left:1px dashed rgba(255,255,255,.14)}
        .nav-sub .nav-item{padding:6px 10px; font-size:.8rem; color:rgba(233,240,233,.66)}
        .nav-sub .nav-item svg{width:14px; height:14px}
        .nav-sub .nav-item:hover{color:#fff}
        .nav-sub .nav-item.active{background:rgba(255,255,255,.06); color:#fff}
        .nav-sub .nav-item.active::before{display:none}

        .sidebar-foot{position:relative; padding:12px; border-top:1px solid rgba(255,255,255,.08)}
        .sidebar-user{
            display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:12px;
            background:rgba(255,255,255,.055); border:1px solid rgba(255,255,255,.07);
        }
        .avatar{
            width:34px; height:34px; flex:0 0 auto; border-radius:50%; display:grid; place-items:center;
            font-weight:700; font-size:.78rem; color:#22351c;
            background:linear-gradient(145deg,#f4cd7c,#d7a03a); overflow:hidden;
            box-shadow:inset 0 1px 0 rgba(255,255,255,.4);
        }
        .avatar img{width:100%; height:100%; object-fit:cover}
        .avatar.lg{width:52px; height:52px; font-size:1.05rem}
        .sidebar-user-meta{min-width:0; line-height:1.25; overflow:hidden}
        .sidebar-user-meta strong{display:block; font-size:.8rem; font-weight:600; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
        .sidebar-user-meta span{display:block; font-size:.68rem; color:rgba(233,240,233,.5); white-space:nowrap; overflow:hidden; text-overflow:ellipsis}

        .app-body{flex:1; min-width:0; margin-left:var(--sidebar-w); display:flex; flex-direction:column; min-height:100vh; transition:margin-left .3s var(--ease)}

        /* Collapsed sidebar */
        body.sidebar-collapsed .sidebar{width:var(--sidebar-w-collapsed)}
        body.sidebar-collapsed .app-body{margin-left:var(--sidebar-w-collapsed)}
        body.sidebar-collapsed .brand-text,
        body.sidebar-collapsed .nav-section-label,
        body.sidebar-collapsed .nav-label,
        body.sidebar-collapsed .nav-badge,
        body.sidebar-collapsed .nav-search,
        body.sidebar-collapsed .sidebar-user-meta,
        body.sidebar-collapsed .nav-sub{display:none}
        body.sidebar-collapsed .sidebar-head{justify-content:center; padding:20px 8px 16px}
        body.sidebar-collapsed .sidebar-toggle{display:none}
        body.sidebar-collapsed .nav-item{justify-content:center; padding:11px 10px}
        body.sidebar-collapsed .nav-item.active::before{left:-8px}
        body.sidebar-collapsed .sidebar-user{justify-content:center; padding:8px}

        /* ============ Topbar ============ */
        .topbar{
            position:sticky; top:0; z-index:45; min-height:var(--topbar-h);
            display:flex; align-items:center; gap:14px; padding:11px 26px;
            background:color-mix(in srgb, var(--bg) 80%, transparent);
            backdrop-filter:blur(14px) saturate(1.1);
            border-bottom:1px solid var(--line-2);
        }
        .icon-btn{
            width:38px; height:38px; flex:0 0 auto; display:inline-grid; place-items:center;
            border:1px solid var(--line); border-radius:10px; background:var(--paper); color:var(--ink-2);
            cursor:pointer; transition:.18s var(--ease); text-decoration:none;
        }
        .icon-btn:hover{background:var(--paper-3); color:var(--ink); border-color:#c9c2b0; transform:translateY(-1px); text-decoration:none}
        .icon-btn svg{width:18px; height:18px}
        .menu-btn{display:none}
        .topbar-context{display:flex; align-items:center; gap:10px; min-width:0; flex:1}
        .context-eyebrow{font-size:.66rem; font-weight:700; letter-spacing:.16em; text-transform:uppercase; color:var(--muted-2); white-space:nowrap}
        .context-title{font-size:.92rem; font-weight:600; color:var(--ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:38vw}
        .context-sep{width:1px; height:24px; background:var(--line); flex:0 0 auto}
        .topbar-search{position:relative; width:min(320px, 30vw); flex:0 1 auto}
        .topbar-search svg{position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted-2)}
        .topbar-search input{
            width:100%; min-height:38px; padding:8px 54px 8px 36px; font-size:.84rem;
            border:1px solid var(--line); border-radius:10px; background:var(--paper); color:var(--ink);
            transition:.18s var(--ease);
        }
        .topbar-search input:focus{outline:none; border-color:var(--forest-3); box-shadow:var(--ring); background:var(--paper-2)}
        .topbar-search kbd{position:absolute; right:8px; top:50%; transform:translateY(-50%); font-family:inherit; font-size:.65rem; font-weight:600; color:var(--muted-2); border:1px solid var(--line); background:var(--paper-2); padding:2px 6px; border-radius:6px}
        .topbar-actions{display:flex; align-items:center; gap:8px; flex:0 0 auto}
        .topbar-date{display:inline-flex; align-items:center; gap:7px; font-size:.75rem; font-weight:600; color:var(--muted); padding:8px 11px; border:1px solid var(--line-2); border-radius:999px; background:var(--paper-2)}
        .topbar-date svg{width:14px; height:14px}

        /* Dropdowns */
        .dropdown{position:relative}
        .dropdown-panel{
            position:absolute; right:0; top:calc(100% + 10px); z-index:70; width:min(360px, 88vw);
            background:var(--paper); border:1px solid var(--line); border-radius:14px;
            box-shadow:var(--shadow-lg); overflow:hidden;
            opacity:0; visibility:hidden; transform:translateY(-6px) scale(.985);
            transition:.18s var(--ease);
        }
        .dropdown.open .dropdown-panel{opacity:1; visibility:visible; transform:none}
        .dropdown-head{display:flex; align-items:center; justify-content:space-between; gap:10px; padding:14px 16px 10px; border-bottom:1px solid var(--line-2)}
        .dropdown-head strong{font-size:.86rem}
        .dropdown-head a{font-size:.74rem; font-weight:600}
        .dropdown-body{max-height:380px; overflow-y:auto}
        .dropdown-item{display:flex; gap:10px; padding:11px 16px; border-bottom:1px solid var(--line-2); color:inherit; text-decoration:none; transition:background .15s}
        .dropdown-item:hover{background:var(--paper-3); text-decoration:none}
        .dropdown-item:last-child{border-bottom:0}
        .dropdown-item .dot{width:8px; height:8px; border-radius:50%; margin-top:7px; flex:0 0 auto; background:var(--gold)}
        .dropdown-item .di-title{display:block; font-size:.8rem; font-weight:600; color:var(--ink); line-height:1.35}
        .dropdown-item .di-meta{display:block; font-size:.7rem; color:var(--muted); margin-top:2px}
        .dropdown-item.unread{background:color-mix(in srgb, var(--gold-soft) 55%, transparent)}
        .dropdown-empty{padding:26px 18px; text-align:center; color:var(--muted); font-size:.82rem}
        .dropdown-foot{padding:10px; border-top:1px solid var(--line-2); text-align:center}
        .user-trigger{display:flex; align-items:center; gap:9px; padding:4px 10px 4px 4px; border:1px solid var(--line); border-radius:999px; background:var(--paper); cursor:pointer; transition:.18s var(--ease)}
        .user-trigger:hover{background:var(--paper-3); border-color:#c9c2b0}
        .user-trigger .avatar{width:30px; height:30px; font-size:.7rem}
        .user-trigger-name{max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:.8rem; font-weight:600}
        .user-trigger svg{width:14px; height:14px; color:var(--muted)}
        .user-menu{width:230px}
        .user-menu-head{padding:16px; border-bottom:1px solid var(--line-2); display:flex; gap:10px; align-items:center}
        .user-menu-head strong{display:block; font-size:.84rem}
        .user-menu-head span{display:block; font-size:.72rem; color:var(--muted)}
        .user-menu .dropdown-item{padding:10px 16px; font-size:.82rem; font-weight:500; align-items:center}
        .user-menu .dropdown-item svg{width:16px; height:16px; color:var(--muted)}
        .user-menu .dropdown-item.danger{color:var(--danger)}
        .user-menu form{margin:0}

        /* Context modules menu */
        .ctx-menu{position:relative}
        .ctx-menu summary{
            list-style:none; display:inline-flex; align-items:center; gap:7px; cursor:pointer;
            padding:8px 12px; border:1px solid var(--line); border-radius:9px; background:var(--paper);
            font-size:.78rem; font-weight:600; color:var(--ink-2); transition:.18s var(--ease); white-space:nowrap;
        }
        .ctx-menu summary::-webkit-details-marker{display:none}
        .ctx-menu summary:hover{background:var(--paper-3); border-color:#c9c2b0}
        .ctx-menu summary svg{width:15px; height:15px}
        .ctx-panel{
            position:absolute; left:0; top:calc(100% + 10px); z-index:70; width:min(680px, 92vw);
            background:var(--paper); border:1px solid var(--line); border-radius:16px; box-shadow:var(--shadow-lg);
            padding:16px; display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:14px;
        }
        .ctx-group h5{margin:0 0 7px; font-size:.64rem; letter-spacing:.16em; text-transform:uppercase; color:var(--muted-2)}
        .ctx-group a{display:flex; align-items:center; gap:7px; padding:6px 8px; border-radius:7px; font-size:.79rem; font-weight:500; color:var(--ink-2); text-decoration:none}
        .ctx-group a:hover{background:var(--paper-3); color:var(--ink); text-decoration:none}
        .ctx-group a svg{width:14px; height:14px; color:var(--forest-3)}

        /* ============ Page ============ */
        .page-wrap{width:100%; max-width:1440px; margin:0 auto; padding:28px 30px 60px; flex:1}
        .page-head{display:flex; align-items:flex-start; justify-content:space-between; gap:20px; margin-bottom:22px; flex-wrap:wrap}
        .page-head h1{margin-bottom:5px}
        .page-head p{margin:0}
        .page-kicker{
            display:inline-flex; align-items:center; gap:8px; margin-bottom:9px;
            font-size:.68rem; font-weight:700; letter-spacing:.18em; text-transform:uppercase; color:var(--forest-3);
        }
        .page-kicker::before{content:""; width:20px; height:2px; background:var(--gold); border-radius:2px}
        .back-link{display:inline-flex; align-items:center; gap:6px; font-size:.8rem; font-weight:600; color:var(--muted); margin-bottom:10px}
        .back-link:hover{color:var(--forest-3); text-decoration:none}

        /* Cards & surfaces */
        .card{
            position:relative; background:var(--paper); border:1px solid var(--line);
            border-radius:var(--radius); padding:22px 24px; margin-bottom:20px;
            box-shadow:var(--shadow);
        }
        .card-header{display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:16px; flex-wrap:wrap}
        .card-header h2,.card-header h3{margin-bottom:2px}
        .card-sub{color:var(--muted); font-size:.86rem; margin:0}
        .card.flush{padding:0; overflow:hidden}
        .card.flush .card-header{padding:20px 24px 0; margin-bottom:12px}
        .card.flush .table-wrap{padding:0 8px 8px}
        .card.accent{border-color:color-mix(in srgb, var(--forest-3) 28%, var(--line)); background:linear-gradient(180deg, color-mix(in srgb, var(--forest-soft) 52%, var(--paper)) 0%, var(--paper) 100%)}

        /* Stats */
        .stats-grid{display:grid; grid-template-columns:repeat(auto-fit, minmax(205px, 1fr)); gap:15px; margin-bottom:22px}
        .stat-card{
            position:relative; overflow:hidden; background:var(--paper); border:1px solid var(--line);
            border-radius:14px; padding:18px 18px 16px; box-shadow:var(--shadow);
            transition:transform .22s var(--ease), box-shadow .22s var(--ease), border-color .22s var(--ease);
        }
        .stat-card:hover{transform:translateY(-3px); box-shadow:var(--shadow-lg); border-color:color-mix(in srgb, var(--forest-3) 26%, var(--line))}
        .stat-card::after{content:""; position:absolute; right:-30px; top:-30px; width:90px; height:90px; border-radius:50%; background:color-mix(in srgb, var(--forest-soft) 70%, transparent); opacity:.6; pointer-events:none}
        .stat-label{display:block; font-size:.68rem; font-weight:700; letter-spacing:.09em; text-transform:uppercase; color:var(--muted); margin-bottom:9px; padding-right:42px}
        .stat-value{font-family:var(--font-display); font-size:1.95rem; font-weight:700; line-height:1; color:var(--ink); font-variant-numeric:tabular-nums; letter-spacing:-.02em}
        .stat-value .unit{font-family:var(--font-body); font-size:.8rem; font-weight:600; color:var(--muted); margin-left:4px; letter-spacing:0}
        .stat-icon{position:absolute; top:15px; right:15px; width:36px; height:36px; border-radius:10px; display:grid; place-items:center; background:var(--forest-soft); color:var(--forest-3); z-index:1}
        .stat-icon svg{width:18px; height:18px}
        .stat-icon.gold{background:var(--gold-soft); color:var(--gold-2)}
        .stat-icon.clay{background:var(--clay-soft); color:var(--clay)}
        .stat-card.accent{border-color:color-mix(in srgb, var(--forest-3) 32%, var(--line)); background:linear-gradient(180deg, color-mix(in srgb, var(--forest-soft) 60%, var(--paper)) 0%, var(--paper) 100%)}
        .stat-card.accent .stat-value{color:var(--forest-3)}
        .stat-trend{display:inline-flex; align-items:center; gap:5px; margin-top:9px; font-size:.72rem; font-weight:600; color:var(--ok)}
        .stat-trend.down{color:var(--danger)}
        .stat-trend svg{width:13px; height:13px}

        /* Grids */
        .grid{display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:16px}
        .grid-2{display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:20px}
        .grid-3{display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:20px}
        .span-2{grid-column:span 2}

        /* Module cards */
        .module-card{
            position:relative; display:flex; gap:14px; align-items:flex-start;
            background:var(--paper); border:1px solid var(--line); border-radius:14px;
            padding:17px 18px; box-shadow:var(--shadow); color:inherit; text-decoration:none;
            transition:transform .2s var(--ease), box-shadow .2s var(--ease), border-color .2s var(--ease);
            overflow:hidden;
        }
        .module-card:hover{transform:translateY(-3px); box-shadow:var(--shadow-lg); border-color:color-mix(in srgb, var(--forest-3) 30%, var(--line)); text-decoration:none}
        .module-card::after{content:""; position:absolute; inset:auto 0 0 0; height:2px; background:linear-gradient(90deg, var(--gold), transparent); opacity:0; transition:opacity .2s}
        .module-card:hover::after{opacity:1}
        .module-icon{width:42px; height:42px; flex:0 0 auto; border-radius:11px; background:var(--forest-soft); color:var(--forest-3); display:grid; place-items:center}
        .module-icon svg{width:21px; height:21px}
        .module-card h3{font-family:var(--font-body); font-size:.95rem; font-weight:700; margin:0 0 3px; color:var(--ink)}
        .module-card p{margin:0; font-size:.8rem; color:var(--muted); line-height:1.42}
        .module-arrow{margin-left:auto; color:var(--muted-2); align-self:center; transition:transform .2s var(--ease), color .2s}
        .module-card:hover .module-arrow{color:var(--forest-3); transform:translateX(3px)}

        /* Buttons */
        .btn{
            display:inline-flex; align-items:center; gap:8px; justify-content:center;
            padding:10px 17px; border-radius:10px; border:1px solid transparent;
            background:var(--forest); color:#f8f7f0; font-family:var(--font-body);
            font-size:.85rem; font-weight:600; cursor:pointer; text-decoration:none;
            transition:transform .16s var(--ease), background .16s var(--ease), box-shadow .16s var(--ease), border-color .16s;
            white-space:nowrap; line-height:1.2; min-height:40px;
        }
        .btn:hover{background:var(--forest-2); color:#fff; text-decoration:none; transform:translateY(-1px); box-shadow:0 8px 18px -10px rgba(21,58,43,.7)}
        .btn:active{transform:translateY(0)}
        .btn svg{width:16px; height:16px}
        .btn.secondary{background:var(--paper); color:var(--ink); border-color:var(--line)}
        .btn.secondary:hover{background:var(--paper-3); color:var(--ink); box-shadow:none}
        .btn.ghost{background:transparent; color:var(--ink-2); border-color:var(--line)}
        .btn.ghost:hover{background:var(--paper-3); color:var(--ink); box-shadow:none}
        .btn.danger{background:var(--danger-soft); color:var(--danger); border-color:color-mix(in srgb, var(--danger) 22%, var(--line))}
        .btn.danger:hover{background:var(--danger); color:#fff; box-shadow:none}
        .btn.gold{background:linear-gradient(145deg, #e8bb62, #d7a03a); color:#2a2410}
        .btn.gold:hover{background:linear-gradient(145deg, #efc674, #c98f2a); color:#241f0c}
        .btn.sm{padding:7px 11px; font-size:.76rem; border-radius:8px; min-height:32px}
        .btn.sm svg{width:14px; height:14px}
        .btn.lg{padding:13px 22px; font-size:.94rem; min-height:48px}
        .btn.block{width:100%}
        .btn-ghost{background:transparent; color:rgba(246,247,243,.9); border:1px solid rgba(255,255,255,.25); padding:8px 14px}
        .btn-ghost:hover{background:rgba(255,255,255,.1); color:#fff; border-color:rgba(255,255,255,.4)}
        button.btn{appearance:none; font-family:var(--font-body)}
        .actions-cell{display:flex; gap:7px; align-items:center; flex-wrap:wrap}
        .inline-form{display:inline; margin:0}

        /* Forms */
        label{display:block; font-size:.78rem; font-weight:600; color:var(--ink-2); margin:0 0 6px; letter-spacing:.01em}
        input[type="text"],input[type="email"],input[type="password"],input[type="number"],input[type="date"],input[type="datetime-local"],input[type="time"],input[type="file"],input[type="search"],select,textarea{
            width:100%; padding:10px 12px; border-radius:9px; border:1px solid var(--line);
            background:var(--paper-2); color:var(--ink); font:inherit; font-size:.88rem;
            transition:border-color .16s var(--ease), box-shadow .16s var(--ease), background .16s var(--ease);
            min-height:42px;
        }
        input:hover,select:hover,textarea:hover{border-color:color-mix(in srgb, var(--forest-3) 28%, var(--line))}
        input:focus,select:focus,textarea:focus{outline:none; border-color:var(--forest-3); box-shadow:var(--ring); background:var(--paper)}
        textarea{min-height:92px; resize:vertical}
        input::placeholder,textarea::placeholder{color:var(--muted-2)}
        input[type="checkbox"],input[type="radio"]{min-height:auto; accent-color:var(--forest-3)}
        select{appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23677267' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 11px center; padding-right:32px}
        html[data-theme="dark"] select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%239fb0a4' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E")}
        .form-row{margin-bottom:12px; min-width:0}
        .form-group{margin-bottom:14px}
        .form-actions{margin-top:16px; display:flex; gap:10px; align-items:center; flex-wrap:wrap}
        .form-hint{font-size:.75rem; color:var(--muted); margin-top:5px}
        .field-check{display:flex; align-items:flex-start; gap:9px; margin:8px 0; font-size:.85rem}
        .field-check input[type="checkbox"]{width:17px; height:17px; margin-top:2px; flex:0 0 auto}
        .field-check label{margin:0; font-weight:500; color:var(--ink-2)}
        .filters-bar{display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:16px; padding:14px 16px; background:var(--paper-2); border:1px solid var(--line-2); border-radius:12px}
        .filters-bar .form-row{margin:0; min-width:150px; flex:1}
        .filters-bar .form-actions{margin:0}
        .js-filter-input{max-width:340px}
        .table-tools{display:flex; justify-content:space-between; gap:12px; align-items:center; margin:0 0 12px; flex-wrap:wrap}
        .count-pill{font-size:.72rem; font-weight:600; color:var(--muted); background:var(--paper-3); padding:6px 11px; border-radius:999px; border:1px solid var(--line-2)}
        .input-icon-wrap{position:relative}
        .input-icon-wrap svg{position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted-2); pointer-events:none}
        .input-icon-wrap input{padding-left:36px}

        /* Tables */
        .table-wrap{overflow-x:auto; -webkit-overflow-scrolling:touch; border-radius:10px}
        table{width:100%; border-collapse:separate; border-spacing:0; font-size:.85rem}
        th,td{padding:12px 14px; text-align:left; vertical-align:middle}
        th{
            font-size:.65rem; font-weight:700; letter-spacing:.1em; text-transform:uppercase;
            color:var(--muted); border-bottom:1px solid var(--line); background:var(--paper-3);
            white-space:nowrap; position:sticky; top:0; z-index:1;
        }
        td{border-bottom:1px solid var(--line-2); color:var(--ink-2)}
        tbody tr{transition:background .14s}
        tbody tr:hover{background:color-mix(in srgb, var(--paper-3) 55%, transparent)}
        tbody tr:last-child td{border-bottom:none}
        .table-empty{color:var(--muted); padding:34px 14px; text-align:center; font-size:.85rem}
        .thumb{width:72px; height:52px; object-fit:cover; border-radius:9px; border:1px solid var(--line); background:var(--paper-3); display:block}
        .clickable-row{cursor:pointer}
        .row-actions{display:flex; gap:6px; align-items:center; flex-wrap:wrap}

        /* Pagination */
        nav[role="navigation"]{margin-top:12px}
        nav[role="navigation"] svg{width:15px; height:15px}
        nav[role="navigation"] > div:first-child{display:none}
        nav[role="navigation"] .flex{display:flex; gap:5px; flex-wrap:wrap; align-items:center}
        nav[role="navigation"] span, nav[role="navigation"] a{
            display:inline-flex; align-items:center; justify-content:center; min-width:33px; min-height:33px;
            padding:5px 9px; border-radius:8px; border:1px solid var(--line); background:var(--paper); color:var(--ink-2); font-size:.78rem; text-decoration:none;
        }
        nav[role="navigation"] span[aria-current="page"] span{background:var(--forest); color:#fff; border-color:var(--forest)}
        nav[role="navigation"] a:hover{background:var(--paper-3); text-decoration:none}

        /* Hero */
        .hero-banner{
            position:relative; border-radius:18px; overflow:hidden; min-height:230px;
            display:flex; align-items:flex-end; margin-bottom:24px; border:1px solid rgba(255,255,255,.08);
            box-shadow:var(--shadow-lg); background:#506b56;
        }
        .hero-banner img{position:absolute; inset:0; width:100%; height:100%; object-fit:cover; filter:saturate(.85) contrast(.98) brightness(.78); transform:scale(1.01); transition:transform 8s var(--ease)}
        .hero-banner:hover img{transform:scale(1.045)}
        .hero-banner::after{content:""; position:absolute; inset:0; background:linear-gradient(180deg, rgba(11,36,25,.05) 0%, rgba(11,36,25,.3) 38%, rgba(11,36,25,.82) 100%)}
        .hero-content{position:relative; z-index:2; padding:28px 30px 26px; color:#f7f6ef; max-width:780px}
        .hero-content .page-kicker{color:rgba(247,246,239,.84)}
        .hero-content .page-kicker::before{background:#f0c35a}
        .hero-content h1{color:#fbfaf4; margin-bottom:7px; font-size:clamp(1.9rem,3.4vw,2.9rem)}
        .hero-content p{color:rgba(247,246,239,.9); margin:0; max-width:640px; font-size:.96rem}
        .hero-meta{display:flex; gap:8px; flex-wrap:wrap; margin-top:15px}
        .hero-pill{background:rgba(255,255,255,.13); border:1px solid rgba(255,255,255,.22); color:#fff; padding:6px 11px; border-radius:999px; font-size:.72rem; font-weight:600; backdrop-filter:blur(6px)}

        /* Badges */
        .badge{
            display:inline-flex; align-items:center; gap:5px; padding:4px 9px; border-radius:999px;
            font-size:.68rem; font-weight:700; letter-spacing:.01em; white-space:nowrap;
            background:var(--paper-3); color:var(--muted); border:1px solid var(--line);
        }
        .badge::before{content:""; width:5px; height:5px; border-radius:50%; background:currentColor; opacity:.75}
        .badge.ok,.badge.validee,.badge.actif,.badge.confirmee,.badge.payee,.badge.faite,.badge.resolu,.badge.realise{background:var(--ok-soft); color:var(--ok); border-color:color-mix(in srgb, var(--ok) 24%, var(--line))}
        .badge.warn,.badge.en_attente,.badge.planifiee,.badge.brouillon,.badge.sous_surveillance,.badge.moyenne{background:var(--gold-soft); color:var(--gold-2); border-color:color-mix(in srgb, var(--gold-2) 26%, var(--line))}
        .badge.danger,.badge.rejetee,.badge.annulee,.badge.inactif,.badge.detruit,.badge.haute{background:var(--danger-soft); color:var(--danger); border-color:color-mix(in srgb, var(--danger) 24%, var(--line))}
        .badge.info,.badge.en_cours,.badge.livree,.badge.stocke,.badge.vendu,.badge.ouvert,.badge.basse{background:var(--info-soft); color:var(--info); border-color:color-mix(in srgb, var(--info) 24%, var(--line))}
        .badge.clay{background:var(--clay-soft); color:var(--clay); border-color:color-mix(in srgb, var(--clay) 24%, var(--line))}

        /* Alerts */
        .alert{padding:13px 16px; border-radius:12px; margin-bottom:18px; font-size:.86rem; border:1px solid transparent; display:flex; align-items:flex-start; gap:10px; animation:slideIn .35s var(--ease) both}
        .alert strong{font-weight:700}
        .alert ul{margin:6px 0 0; padding-left:18px}
        .alert.ok{background:var(--ok-soft); color:var(--ok); border-color:color-mix(in srgb, var(--ok) 25%, var(--line))}
        .alert.err{background:var(--danger-soft); color:var(--danger); border-color:color-mix(in srgb, var(--danger) 25%, var(--line))}
        .alert.info{background:var(--info-soft); color:var(--info); border-color:color-mix(in srgb, var(--info) 25%, var(--line))}

        /* Details, meta, notes */
        details{border:1px solid var(--line-2); border-radius:10px; padding:10px 13px; background:var(--paper-2); margin:7px 0}
        details summary{cursor:pointer; font-weight:600; font-size:.82rem; color:var(--forest-3); list-style:none}
        details summary::-webkit-details-marker{display:none}
        details summary::before{content:"+"; display:inline-grid; place-items:center; width:17px; height:17px; margin-right:7px; border-radius:5px; background:var(--forest-soft); font-size:.8rem; vertical-align:-3px; transition:transform .2s}
        details[open] summary::before{content:"−"}
        details[open] summary{margin-bottom:10px}
        details form{margin-top:8px}
        .meta-list{display:grid; grid-template-columns:repeat(auto-fit, minmax(170px,1fr)); gap:14px 24px}
        .meta-item .k{display:block; font-size:.64rem; font-weight:700; text-transform:uppercase; letter-spacing:.09em; color:var(--muted); margin-bottom:3px}
        .meta-item .v{font-size:.92rem; color:var(--ink); font-weight:500}
        .note{padding:12px 14px; background:var(--paper-3); border:1px solid var(--line-2); border-radius:10px; font-size:.82rem; color:var(--muted)}
        .divider{height:1px; background:var(--line-2); margin:18px 0; border:0}
        .stack{display:flex; flex-direction:column; gap:16px}
        .overflow-note{font-size:.75rem; color:var(--muted); margin-top:10px}
        .kbd{font-size:.7rem; color:var(--muted); border:1px solid var(--line); background:var(--paper-3); padding:2px 6px; border-radius:5px}

        /* Empty state */
        .empty-state{text-align:center; padding:34px 18px; color:var(--muted)}
        .empty-state svg{width:38px; height:38px; color:var(--muted-2); margin-bottom:10px; opacity:.7}
        .empty-state strong{display:block; color:var(--ink-2); font-size:.9rem; margin-bottom:3px}

        /* Timeline */
        .timeline{position:relative; margin:0; padding:2px 0 2px 20px; list-style:none}
        .timeline::before{content:""; position:absolute; left:5px; top:6px; bottom:6px; width:2px; background:linear-gradient(var(--line), transparent); border-radius:2px}
        .timeline li{position:relative; padding:0 0 15px 10px}
        .timeline li::before{content:""; position:absolute; left:-20px; top:5px; width:9px; height:9px; border-radius:50%; background:var(--paper); border:2px solid var(--forest-3); box-shadow:0 0 0 3px var(--forest-soft)}
        .timeline li:last-child{padding-bottom:0}
        .timeline .t-title{font-size:.84rem; font-weight:600; color:var(--ink)}
        .timeline .t-meta{font-size:.72rem; color:var(--muted); margin-top:1px}

        /* Photo */
        .photo-strip{display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-top:16px}
        .photo-card{position:relative; border-radius:12px; overflow:hidden; min-height:140px; border:1px solid var(--line); box-shadow:var(--shadow)}
        .photo-card img{position:absolute; inset:0; width:100%; height:100%; object-fit:cover; transition:transform .4s var(--ease), filter .4s; filter:saturate(.85) brightness(.9)}
        .photo-card:hover img{transform:scale(1.04); filter:saturate(1) brightness(.98)}
        .photo-card span{position:absolute; left:12px; bottom:12px; z-index:2; color:#fff; font-weight:600; font-size:.82rem; text-shadow:0 1px 10px rgba(0,0,0,.45)}
        .photo-card::after{content:""; position:absolute; inset:0; background:linear-gradient(180deg, transparent 35%, rgba(11,36,25,.66) 100%)}
        .photo-preview{margin-top:10px; display:flex; align-items:center; gap:12px}
        .photo-preview img{width:74px; height:74px; object-fit:cover; border-radius:50%; border:2px solid var(--paper); box-shadow:var(--shadow)}

        /* Auth pages */
        .auth-shell{min-height:100vh; display:grid; grid-template-columns:1.05fr .95fr; background:var(--bg)}
        .auth-visual{
            position:relative; display:flex; flex-direction:column; justify-content:space-between;
            padding:42px 48px; overflow:hidden; color:#f5f4ec;
            background:
                linear-gradient(180deg, rgba(9,30,20,.18) 0%, rgba(9,30,20,.82) 100%),
                url("https://images.unsplash.com/photo-1464226184884-fa280b87c399?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat,
                #244d39;
        }
        .auth-visual::before{content:""; position:absolute; inset:0; background:radial-gradient(700px 380px at 12% 0%, rgba(215,160,58,.28), transparent 62%); pointer-events:none}
        .auth-visual > *{position:relative}
        .auth-brand{display:flex; align-items:center; gap:12px; color:#fff; text-decoration:none}
        .auth-brand:hover{color:#fff; text-decoration:none}
        .auth-brand .brand-mark{width:44px; height:44px}
        .auth-brand-name{font-family:var(--font-display); font-size:1.5rem; font-weight:700}
        .auth-brand-tag{display:block; font-size:.64rem; font-weight:600; letter-spacing:.18em; text-transform:uppercase; color:rgba(245,244,236,.62); margin-top:2px}
        .auth-visual-body{max-width:500px; margin:40px 0}
        .auth-eyebrow{display:inline-flex; align-items:center; gap:10px; font-size:.68rem; font-weight:700; letter-spacing:.18em; text-transform:uppercase; color:rgba(245,244,236,.76); margin-bottom:18px}
        .auth-eyebrow::before{content:""; width:22px; height:2px; background:#e6c06a}
        .auth-visual h1{color:#fbfaf4; font-size:clamp(2.2rem,3.7vw,3.5rem); line-height:1.05; margin-bottom:16px}
        .auth-visual p{color:rgba(245,244,236,.82); font-size:1rem; line-height:1.7; max-width:430px}
        .auth-features{display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 18px; margin-top:30px}
        .auth-feature{display:flex; align-items:flex-start; gap:9px; font-size:.82rem; color:rgba(245,244,236,.82)}
        .auth-feature svg{width:17px; height:17px; color:#e6c06a; flex:0 0 auto; margin-top:1px}
        .auth-visual-foot{font-size:.72rem; color:rgba(245,244,236,.5)}
        .auth-panel{display:flex; align-items:center; justify-content:center; padding:44px 30px; background:linear-gradient(180deg, var(--paper-2), var(--bg))}
        .auth-card{width:100%; max-width:420px; background:var(--paper); border:1px solid var(--line); border-radius:20px; padding:34px 32px; box-shadow:var(--shadow-lg)}
        .auth-card h2{font-size:1.85rem; margin-bottom:5px}
        .auth-card .sub{color:var(--muted); margin-bottom:22px; font-size:.88rem}
        .auth-card .form-row{margin-bottom:14px}
        .auth-card .btn{width:100%}
        .auth-foot{margin-top:18px; text-align:center; font-size:.8rem; color:var(--muted)}
        .auth-foot a{font-weight:600}
        .demo-box{margin-top:18px; padding:13px 15px; background:var(--paper-3); border:1px solid var(--line-2); border-radius:11px; font-size:.76rem; color:var(--muted)}
        .demo-box strong{display:block; color:var(--ink-2); margin-bottom:5px; font-size:.72rem; text-transform:uppercase; letter-spacing:.08em}
        .demo-box code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:.72rem; background:var(--paper); padding:1px 5px; border-radius:4px; border:1px solid var(--line-2); color:var(--ink)}
        .password-field{position:relative}
        .password-field input{padding-right:42px}
        .password-toggle{position:absolute; right:6px; top:50%; transform:translateY(-50%); width:32px; height:32px; display:grid; place-items:center; border:0; background:transparent; color:var(--muted); cursor:pointer; border-radius:7px}
        .password-toggle:hover{background:var(--paper-3); color:var(--ink)}
        .password-toggle svg{width:17px; height:17px}
        .auth-divider{display:flex; align-items:center; gap:12px; color:var(--muted); font-size:.7rem; margin:18px 0}
        .auth-divider::before,.auth-divider::after{content:""; flex:1; height:1px; background:var(--line-2)}

        /* Command palette */
        .cmdk{position:fixed; inset:0; z-index:120; display:grid; place-items:start center; padding:12vh 16px 16px; background:rgba(9,24,17,.55); backdrop-filter:blur(5px); opacity:0; visibility:hidden; transition:.18s var(--ease)}
        .cmdk.open{opacity:1; visibility:visible}
        .cmdk-box{width:min(620px,100%); background:var(--paper); border:1px solid var(--line); border-radius:16px; box-shadow:0 30px 80px -20px rgba(0,0,0,.6); overflow:hidden; transform:translateY(-8px) scale(.985); transition:.18s var(--ease)}
        .cmdk.open .cmdk-box{transform:none}
        .cmdk-input{display:flex; align-items:center; gap:10px; padding:14px 16px; border-bottom:1px solid var(--line-2)}
        .cmdk-input svg{width:19px; height:19px; color:var(--muted)}
        .cmdk-input input{flex:1; border:0; background:transparent; min-height:auto; padding:0; font-size:.95rem; box-shadow:none!important}
        .cmdk-input input:focus{box-shadow:none}
        .cmdk-input kbd{font-family:inherit; font-size:.65rem; color:var(--muted); border:1px solid var(--line); background:var(--paper-3); padding:2px 6px; border-radius:5px}
        .cmdk-list{max-height:min(56vh,420px); overflow-y:auto; padding:8px}
        .cmdk-item{display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:9px; color:var(--ink-2); text-decoration:none; font-size:.86rem; cursor:pointer}
        .cmdk-item svg{width:17px; height:17px; color:var(--muted); flex:0 0 auto}
        .cmdk-item .cmdk-hint{margin-left:auto; font-size:.68rem; color:var(--muted-2)}
        .cmdk-item.active,.cmdk-item:hover{background:var(--forest-soft); color:var(--ink); text-decoration:none}
        .cmdk-item.active svg,.cmdk-item:hover svg{color:var(--forest-3)}
        .cmdk-empty{padding:24px; text-align:center; color:var(--muted); font-size:.84rem}
        .cmdk-foot{display:flex; gap:14px; padding:9px 14px; border-top:1px solid var(--line-2); font-size:.68rem; color:var(--muted); background:var(--paper-2)}

        /* Toast */
        .toast-stack{position:fixed; right:18px; bottom:18px; z-index:130; display:flex; flex-direction:column; gap:8px; width:min(360px, calc(100vw - 36px))}
        .toast{display:flex; align-items:flex-start; gap:10px; padding:12px 14px; border-radius:11px; background:var(--paper); border:1px solid var(--line); box-shadow:var(--shadow-lg); font-size:.82rem; color:var(--ink-2); animation:toastIn .3s var(--ease) both}
        .toast.leaving{animation:toastOut .25s var(--ease) both}
        .toast .toast-icon{width:22px; height:22px; border-radius:50%; display:grid; place-items:center; flex:0 0 auto; background:var(--ok-soft); color:var(--ok)}
        .toast .toast-icon svg{width:13px; height:13px}
        .toast.err .toast-icon{background:var(--danger-soft); color:var(--danger)}
        .toast button{margin-left:auto; border:0; background:transparent; color:var(--muted); cursor:pointer; font-size:1rem; line-height:1; padding:0 2px}

        /* Confirm dialog */
        dialog.confirm{
            width:min(430px, calc(100vw - 32px)); border:1px solid var(--line); border-radius:16px;
            padding:0; background:var(--paper); color:var(--ink); box-shadow:0 30px 80px -20px rgba(0,0,0,.6);
        }
        dialog.confirm::backdrop{background:rgba(9,24,17,.55); backdrop-filter:blur(4px)}
        .confirm-body{padding:24px 24px 8px}
        .confirm-icon{width:44px; height:44px; border-radius:12px; display:grid; place-items:center; background:var(--danger-soft); color:var(--danger); margin-bottom:14px}
        .confirm-icon svg{width:22px; height:22px}
        .confirm-body h3{margin-bottom:6px}
        .confirm-body p{margin:0; color:var(--muted); font-size:.87rem}
        .confirm-actions{display:flex; justify-content:flex-end; gap:9px; padding:18px 24px 22px}

        /* Skeleton */
        .skeleton{background:linear-gradient(90deg, var(--paper-3) 25%, var(--paper-2) 50%, var(--paper-3) 75%); background-size:200% 100%; animation:shimmer 1.4s infinite; border-radius:7px; color:transparent!important}

        /* Scroll reveal */
        .reveal{opacity:0; transform:translateY(14px); transition:opacity .55s var(--ease), transform .55s var(--ease)}
        .reveal.in{opacity:1; transform:none}
        .delay-1{transition-delay:.06s} .delay-2{transition-delay:.12s} .delay-3{transition-delay:.18s} .delay-4{transition-delay:.24s}
        @media (prefers-reduced-motion: reduce){
            .reveal{opacity:1; transform:none}
            *,*::before,*::after{animation-duration:.001ms!important; animation-iteration-count:1!important; transition-duration:.001ms!important; scroll-behavior:auto!important}
        }
        @keyframes slideIn{from{opacity:0; transform:translateY(-6px)} to{opacity:1; transform:none}}
        @keyframes toastIn{from{opacity:0; transform:translateX(18px)} to{opacity:1; transform:none}}
        @keyframes toastOut{to{opacity:0; transform:translateX(18px)}}
        @keyframes shimmer{to{background-position:-200% 0}}
        @keyframes pulseDot{0%,100%{box-shadow:0 0 0 0 rgba(44,122,85,.35)} 50%{box-shadow:0 0 0 5px rgba(44,122,85,0)}}

        /* ============ Responsive ============ */
        @media (max-width:1180px){
            .topbar-date{display:none}
            .topbar-search{width:min(260px,26vw)}
        }
        @media (max-width:1024px){
            .sidebar{transform:translateX(-100%); width:min(var(--sidebar-w), 86vw); box-shadow:30px 0 80px -20px rgba(0,0,0,.6)}
            body.nav-open .sidebar{transform:translateX(0)}
            .app-body, body.sidebar-collapsed .app-body{margin-left:0}
            .menu-btn{display:inline-grid}
            .topbar{padding:10px 18px}
            .page-wrap{padding:24px 22px 54px}
            .grid-3{grid-template-columns:repeat(2,minmax(0,1fr))}
            body.nav-open::before{content:""; position:fixed; inset:0; z-index:55; background:rgba(9,24,17,.45); backdrop-filter:blur(3px)}
            .nav-scrim{position:fixed; inset:0; z-index:55; background:rgba(9,24,17,.45); display:none}
            body.nav-open .nav-scrim{display:block}
            .sidebar-toggle{display:none}
            .ctx-panel{position:fixed; left:12px; right:12px; top:auto; width:auto; grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media (max-width:820px){
            .grid-2,.grid-3{grid-template-columns:1fr}
            .span-2{grid-column:auto}
            .auth-shell{grid-template-columns:1fr}
            .auth-visual{min-height:300px; padding:28px 24px}
            .auth-visual-body{margin:26px 0 0}
            .auth-visual h1{font-size:2rem}
            .auth-visual p{font-size:.9rem}
            .auth-features{grid-template-columns:1fr 1fr; gap:8px 12px; margin-top:18px}
            .auth-visual-foot{display:none}
            .auth-panel{padding:28px 16px 44px}
            .topbar-search{display:none}
            .topbar-context{flex:1}
            .context-title{max-width:52vw}
            .context-eyebrow{display:none}
            .context-sep{display:none}
            .topbar-date{display:none}
            .user-trigger-name{display:none}
            .user-trigger{padding:4px}
        }
        @media (max-width:620px){
            .page-wrap{padding:20px 14px 46px}
            .stats-grid{grid-template-columns:1fr 1fr; gap:10px}
            .stat-card{padding:14px}
            .stat-value{font-size:1.55rem}
            .stat-label{font-size:.62rem; padding-right:34px}
            .stat-icon{width:30px; height:30px; top:12px; right:12px}
            .stat-icon svg{width:15px; height:15px}
            .card{padding:17px 15px; border-radius:13px}
            .card.flush .card-header{padding:16px 15px 0}
            th,td{padding:10px 9px}
            .hero-banner{min-height:210px}
            .hero-content{padding:20px 17px}
            .page-head{gap:12px}
            .photo-strip{grid-template-columns:1fr}
            .ctx-panel{grid-template-columns:1fr; max-height:70vh; overflow-y:auto}
            .topbar{gap:8px}
            .topbar-actions{gap:5px}
            .icon-btn{width:34px; height:34px}
            .auth-card{padding:26px 20px}
            .toast-stack{right:10px; bottom:10px}
        }
        @media (max-width:420px){
            .stats-grid{grid-template-columns:1fr}
            .brand-tag{display:none}
            .hero-meta .hero-pill:nth-child(n+3){display:none}
        }
    </style>
    @stack('head')
</head>
<body class="{{ auth()->check() ? 'has-app' : 'is-guest' }}">

@php
    $navIcons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'farm' => '<path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M15 10h.01"/>',
        'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'leaf' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'ruler' => '<path d="M21 3 3 21"/><path d="M8 8l2 2"/><path d="M13 3l2 2"/><path d="M3 13l2 2"/><path d="M16 16l2 2"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.41M17.66 6.34l1.41-1.41"/>',
        'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'sprout' => '<path d="M7 20h10"/><path d="M12 20v-8"/><path d="M12 12c-2.5 0-5-2-5.5-5.5C10 6.5 12 8 12 12Z"/><path d="M12 12c2.8 0 5.8-2.2 6.5-6.2C14.5 5.2 12 7.8 12 12Z"/>',
        'drop' => '<path d="M12 2.7 6.7 8a7.5 7.5 0 1 0 10.6 0Z"/>',
        'flask' => '<path d="M9 3h6"/><path d="M10 3v6l-5.5 9.2A2 2 0 0 0 6.2 21h11.6a2 2 0 0 0 1.7-2.8L14 9V3"/><path d="M8 15h8"/>',
        'bug' => '<circle cx="12" cy="13" r="4"/><path d="M12 9V6M8.5 10.5 6 8M15.5 10.5 18 8M8 15H4M20 15h-4M8.5 17.5 6 20M15.5 17.5 18 20"/>',
        'tractor' => '<path d="M4 17h16"/><circle cx="7" cy="17" r="3"/><circle cx="18" cy="18" r="2"/><path d="M10 17V9H5l-1-4h6l1 4h4l3 5"/>',
        'package' => '<path d="m21 8-9-5-9 5v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
        'truck' => '<path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-5l-3-4h-5"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
        'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'warehouse' => '<path d="M3 21V8l9-5 9 5v13"/><path d="M7 21v-8h10v8"/><path d="M7 17h10"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2"/><path d="M9 10h6M9 14h6M9 18h4"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'layers' => '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/>',
        'map' => '<path d="M9 18 3 21V6l6-3 6 3 6-3v15l-6 3-6-3Z"/><path d="M9 3v15M15 6v15"/>',
        'wallet' => '<path d="M20 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h15v14H5a2 2 0 0 1-2-2V5"/><path d="M16 12h4v4h-4a2 2 0 0 1 0-4Z"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="m20 6-11 11-5-5"/>',
        'alert' => '<path d="M10.3 3.9 2.3 18a2 2 0 0 0 1.7 3h16a2 2 0 0 0 1.7-3l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'print' => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'filter' => '<path d="M22 3H2l8 9.46V19l4 2v-8.54Z"/>',
        'archive' => '<rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v13h16V8"/><path d="M10 12h4"/>',
    ];
    $icon = function (string $name, string $class = '') use ($navIcons) {
        return '<svg class="'.$class.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($navIcons[$name] ?? $navIcons['grid']).'</svg>';
    };

    $authUser = auth()->user();
    $routeExploitation = request()->route('exploitation');
    if (! $routeExploitation instanceof \App\Models\Exploitation) { $routeExploitation = null; }

    $unreadCount = $authUser ? $authUser->unreadNotifications()->count() : 0;
    $recentNotifications = $authUser ? $authUser->notifications()->latest()->limit(6)->get() : collect();

    $sidebarExploitations = collect();
    if ($authUser) {
        $sidebarExploitations = $authUser->is_platform_admin
            ? \App\Models\Exploitation::query()->orderBy('nom')->limit(6)->get()
            : $authUser->exploitations()->wherePivot('statut', 'actif')->orderBy('nom')->limit(6)->get();
    }

    $initials = $authUser ? mb_strtoupper(mb_substr($authUser->nom ?? 'U', 0, 1).mb_substr((string) strrchr(' '.($authUser->nom ?? ''), ' '), 1, 1)) : '?';
    $photoUrl = $authUser && $authUser->photo_profil && $authUser->photo_profil !== 'default-avatar.png'
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($authUser->photo_profil)
        : null;

    $currentLabel = match (true) {
        request()->routeIs('dashboard') => 'Tableau de bord',
        request()->routeIs('recherche.*') => 'Recherche',
        request()->routeIs('exploitations.index') => 'Exploitations',
        request()->routeIs('exploitations.create') => 'Nouvelle exploitation',
        request()->routeIs('exploitations.show') => 'Vue d’ensemble',
        request()->routeIs('exploitations.edit') => 'Modifier l’exploitation',
        request()->routeIs('parcelles.*') => 'Parcelles',
        request()->routeIs('campagnes.*') => 'Campagnes',
        request()->routeIs('activites.*') => 'Activités',
        request()->routeIs('observations.*') => 'Observations',
        request()->routeIs('traitements.*') => 'Traitements & DAR',
        request()->routeIs('stocks.*') => 'Stocks & intrants',
        request()->routeIs('recoltes.*') => 'Récoltes',
        request()->routeIs('previsions.*') => 'Prévisions',
        request()->routeIs('finances.*') => 'Finances',
        request()->routeIs('membres.*') => 'Membres',
        request()->routeIs('varietes.*') => 'Variétés',
        request()->routeIs('taches.*') => 'Tâches culturales',
        request()->routeIs('sanitaire.*') => 'Surveillance sanitaire',
        request()->routeIs('irrigations.*') => 'Irrigations',
        request()->routeIs('fertilisations.*') => 'Fertilisations',
        request()->routeIs('materiel.*') => 'Matériel & carburant',
        request()->routeIs('clients.*') => 'Clients',
        request()->routeIs('fournisseurs.*') => 'Fournisseurs',
        request()->routeIs('ventes.*') => 'Ventes & documents',
        request()->routeIs('lots.*') => 'Lots & traçabilité',
        request()->routeIs('assolements.*') => 'Assolements',
        request()->routeIs('elevage.*') => 'Élevage',
        request()->routeIs('composts.*') => 'Compostage',
        request()->routeIs('rapports.*') => 'Rapport de campagne',
        request()->routeIs('audit.*') => 'Journal d’audit',
        request()->routeIs('notifications.*') => 'Notifications',
        request()->routeIs('profil.*') => 'Mon profil',
        request()->routeIs('admin.users.*') => 'Utilisateurs',
        request()->routeIs('cultures.*') => 'Cultures',
        request()->routeIs('unites.*') => 'Unités de mesure',
        default => 'AgroGest',
    };

    $moduleGroups = [
        'Production' => [
            ['parcelles.index', 'Parcelles', 'map'],
            ['campagnes.index', 'Campagnes', 'sprout'],
            ['varietes.index', 'Variétés', 'leaf'],
            ['assolements.index', 'Assolements', 'layers'],
        ],
        'Suivi cultural' => [
            ['activites.index', 'Activités', 'clipboard'],
            ['observations.index', 'Observations', 'eye'],
            ['traitements.index', 'Traitements', 'flask'],
            ['taches.index', 'Tâches', 'check'],
            ['sanitaire.index', 'Sanitaire', 'bug'],
            ['irrigations.index', 'Irrigations', 'drop'],
            ['fertilisations.index', 'Fertilisations', 'sprout'],
        ],
        'Ressources' => [
            ['stocks.index', 'Stocks', 'warehouse'],
            ['materiel.index', 'Matériel', 'tractor'],
            ['fournisseurs.index', 'Fournisseurs', 'truck'],
        ],
        'Commercial' => [
            ['recoltes.index', 'Récoltes', 'package'],
            ['lots.index', 'Lots', 'archive'],
            ['ventes.index', 'Ventes', 'receipt'],
            ['clients.index', 'Clients', 'users'],
        ],
        'Pilotage' => [
            ['previsions.index', 'Prévisions', 'chart'],
            ['finances.index', 'Finances', 'wallet'],
            ['rapports.index', 'Rapports', 'chart'],
            ['elevage.index', 'Élevage', 'users'],
            ['composts.index', 'Compostage', 'leaf'],
            ['membres.index', 'Membres', 'users'],
            ['audit.index', 'Audit', 'shield'],
        ],
    ];
@endphp

@auth
<div class="app-frame">
    <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
        <div class="sidebar-head">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">{!! $icon('sprout') !!}</span>
                <span class="brand-text">
                    <span class="brand-name">AgroGest</span>
                    <span class="brand-tag">Pilotage maraîcher</span>
                </span>
            </a>
            <button class="sidebar-toggle" type="button" data-sidebar-collapse aria-label="Réduire le menu" title="Réduire le menu">
                {!! $icon('chevron-left') !!}
            </button>
        </div>

        <div class="sidebar-scroll">
            <div class="nav-search">
                {!! $icon('search') !!}
                <input type="search" placeholder="Filtrer le menu…" data-nav-filter aria-label="Filtrer le menu">
            </div>

            <div class="nav-section" data-nav-section>
                <div class="nav-section-label">Pilotage</div>
                <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    {!! $icon('dashboard') !!}<span class="nav-label">Tableau de bord</span>
                </a>
                <a class="nav-item {{ request()->routeIs('recherche.*') ? 'active' : '' }}" href="{{ route('recherche.index') }}">
                    {!! $icon('search') !!}<span class="nav-label">Recherche globale</span>
                </a>
            </div>

            <div class="nav-section" data-nav-section>
                <div class="nav-section-label">Gestion</div>
                <a class="nav-item {{ request()->routeIs('exploitations.*') && !request()->routeIs('exploitations.show') ? 'active' : '' }}" href="{{ route('exploitations.index') }}">
                    {!! $icon('farm') !!}<span class="nav-label">Exploitations</span>
                </a>
                <a class="nav-item {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                    {!! $icon('bell') !!}<span class="nav-label">Notifications</span>
                    @if($unreadCount > 0)<span class="nav-badge">{{ $unreadCount }}</span>@endif
                </a>
                @if($sidebarExploitations->isNotEmpty())
                    <div class="nav-sub">
                        @foreach($sidebarExploitations as $se)
                            <a class="nav-item {{ $routeExploitation && $routeExploitation->id === $se->id ? 'active' : '' }}" href="{{ route('exploitations.show', $se) }}" title="{{ $se->nom }}">
                                {!! $icon('leaf') !!}<span class="nav-label">{{ $se->nom }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="nav-section" data-nav-section>
                <div class="nav-section-label">Référentiels</div>
                <a class="nav-item {{ request()->routeIs('cultures.*') ? 'active' : '' }}" href="{{ route('cultures.index') }}">
                    {!! $icon('leaf') !!}<span class="nav-label">Cultures</span>
                </a>
                <a class="nav-item {{ request()->routeIs('unites.*') ? 'active' : '' }}" href="{{ route('unites.index') }}">
                    {!! $icon('ruler') !!}<span class="nav-label">Unités de mesure</span>
                </a>
            </div>

            @if($authUser->is_platform_admin)
            <div class="nav-section" data-nav-section>
                <div class="nav-section-label">Administration</div>
                <a class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                    {!! $icon('users') !!}<span class="nav-label">Utilisateurs</span>
                </a>
            </div>
            @endif
        </div>

        <div class="sidebar-foot">
            <div class="sidebar-user">
                <span class="avatar">
                    @if($photoUrl)<img src="{{ $photoUrl }}" alt="">@else{{ $initials }}@endif
                </span>
                <span class="sidebar-user-meta">
                    <strong>{{ $authUser->nom }}</strong>
                    <span>{{ $authUser->is_platform_admin ? 'Administrateur plateforme' : 'Compte agricole' }}</span>
                </span>
            </div>
        </div>
    </aside>
    <div class="nav-scrim" data-nav-close></div>

    <div class="app-body">
        <header class="topbar">
            <button class="icon-btn menu-btn" type="button" data-nav-open aria-label="Ouvrir le menu">{!! $icon('menu') !!}</button>

            <div class="topbar-context">
                @if($routeExploitation)
                    <a class="icon-btn" href="{{ route('exploitations.show', $routeExploitation) }}" title="Retour à l’exploitation" aria-label="Retour à l’exploitation">{!! $icon('chevron-left') !!}</a>
                    <div style="min-width:0">
                        <div class="context-eyebrow">{{ $routeExploitation->nom }}</div>
                        <div class="context-title">{{ $currentLabel }}</div>
                    </div>
                    <details class="ctx-menu" data-ctx-menu>
                        <summary>{!! $icon('grid') !!} Modules {!! $icon('chevron-down') !!}</summary>
                        <div class="ctx-panel">
                            @foreach($moduleGroups as $group => $links)
                                <div class="ctx-group">
                                    <h5>{{ $group }}</h5>
                                    @foreach($links as [$rname, $label, $ic])
                                        <a href="{{ route($rname, $routeExploitation) }}">{!! $icon($ic) !!} {{ $label }}</a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </details>
                @else
                    <div style="min-width:0">
                        <div class="context-eyebrow">{{ now()->translatedFormat('l d F Y') }}</div>
                        <div class="context-title">{{ $currentLabel }}</div>
                    </div>
                @endif
            </div>

            <form class="topbar-search" method="GET" action="{{ route('recherche.index') }}" role="search">
                {!! $icon('search') !!}
                <input type="search" name="q" value="{{ request()->routeIs('recherche.*') ? request('q') : '' }}" placeholder="Rechercher parcelle, campagne…" aria-label="Recherche globale" data-search-input>
                <kbd>Ctrl K</kbd>
            </form>

            <div class="topbar-actions">
                <span class="topbar-date">{!! $icon('calendar') !!} {{ now()->translatedFormat('d M Y') }}</span>
                <button class="icon-btn" type="button" data-theme-toggle title="Changer de thème" aria-label="Changer de thème">
                    <span data-theme-icon-light>{!! $icon('moon') !!}</span>
                    <span data-theme-icon-dark style="display:none">{!! $icon('sun') !!}</span>
                </button>

                <div class="dropdown" data-dropdown>
                    <button class="icon-btn" type="button" data-dropdown-trigger title="Notifications" aria-label="Notifications" style="position:relative">
                        {!! $icon('bell') !!}
                        @if($unreadCount > 0)
                            <span style="position:absolute;top:-4px;right:-4px;min-width:17px;height:17px;padding:0 4px;border-radius:999px;background:var(--gold);color:#2a2410;font-size:.62rem;font-weight:800;display:grid;place-items:center;border:2px solid var(--bg)">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-panel">
                        <div class="dropdown-head">
                            <strong>Notifications</strong>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('notifications.readAll') }}" class="inline-form">@csrf<button class="btn sm ghost" type="submit">Tout lire</button></form>
                            @endif
                        </div>
                        <div class="dropdown-body">
                            @forelse($recentNotifications as $notification)
                                @php $data = $notification->data ?? []; @endphp
                                <a class="dropdown-item {{ $notification->read_at ? '' : 'unread' }}" href="{{ route('notifications.index') }}">
                                    <span class="dot"></span>
                                    <span>
                                        <span class="di-title">{{ $data['message'] ?? $data['titre'] ?? 'Notification' }}</span>
                                        <span class="di-meta">{{ $notification->created_at?->diffForHumans() }}</span>
                                    </span>
                                </a>
                            @empty
                                <div class="dropdown-empty">Aucune notification pour le moment.</div>
                            @endforelse
                        </div>
                        <div class="dropdown-foot"><a href="{{ route('notifications.index') }}" class="btn sm secondary">Voir tout</a></div>
                    </div>
                </div>

                <div class="dropdown" data-dropdown>
                    <button class="user-trigger" type="button" data-dropdown-trigger aria-label="Menu utilisateur">
                        <span class="avatar">@if($photoUrl)<img src="{{ $photoUrl }}" alt="">@else{{ $initials }}@endif</span>
                        <span class="user-trigger-name">{{ $authUser->nom }}</span>
                        {!! $icon('chevron-down') !!}
                    </button>
                    <div class="dropdown-panel user-menu">
                        <div class="user-menu-head">
                            <span class="avatar lg">@if($photoUrl)<img src="{{ $photoUrl }}" alt="">@else{{ $initials }}@endif</span>
                            <span style="min-width:0">
                                <strong>{{ $authUser->nom }}</strong>
                                <span>{{ $authUser->email }}</span>
                            </span>
                        </div>
                        <a class="dropdown-item" href="{{ route('profil.edit') }}">{!! $icon('user') !!} Mon profil</a>
                        <a class="dropdown-item" href="{{ route('notifications.index') }}">{!! $icon('bell') !!} Notifications @if($unreadCount > 0)<span class="nav-badge" style="margin-left:auto;background:var(--gold);color:#2a2410;border-radius:999px;padding:1px 7px;font-size:.65rem;font-weight:700">{{ $unreadCount }}</span>@endif</a>
                        @if($authUser->is_platform_admin)
                            <a class="dropdown-item" href="{{ route('admin.users.index') }}">{!! $icon('users') !!} Utilisateurs</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item danger" type="submit" style="width:100%;border:0;background:transparent;cursor:pointer;text-align:left">{!! $icon('logout') !!} Déconnexion</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="page-wrap">
            @if(session('success'))
                <div class="alert ok reveal">
                    {!! $icon('check') !!}
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @if(session('error'))
                <div class="alert err reveal">
                    {!! $icon('alert') !!}
                    <div>{{ session('error') }}</div>
                </div>
            @endif
            @if($errors->any())
                <div class="alert err reveal">
                    {!! $icon('alert') !!}
                    <div>
                        <strong>Veuillez corriger les points suivants :</strong>
                        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif
            @if(session('status'))
                <div class="alert info reveal">{!! $icon('info') !!}<div>{{ session('status') }}</div></div>
            @endif

            @yield('content')
        </main>

        <footer style="padding:18px 30px 26px; font-size:.72rem; color:var(--muted); display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; border-top:1px solid var(--line-2)">
            <span>AgroGest — plateforme de pilotage maraîcher · {{ now()->year }}</span>
            <span>Données isolées par exploitation · Traçabilité DAR</span>
        </footer>
    </div>
</div>
@else
    @yield('content')
@endauth

<div class="toast-stack" id="toastStack" aria-live="polite"></div>

<div class="cmdk" id="commandPalette" aria-hidden="true">
    <div class="cmdk-box" role="dialog" aria-modal="true" aria-label="Palette de commandes">
        <div class="cmdk-input">
            {!! $icon('search') !!}
            <input type="text" placeholder="Aller à une page, un module…" data-cmdk-input autocomplete="off">
            <kbd>Échap</kbd>
        </div>
        <div class="cmdk-list" data-cmdk-list>
            @auth
                <a class="cmdk-item" href="{{ route('dashboard') }}" data-cmdk-item data-label="tableau de bord dashboard accueil">{!! $icon('dashboard') !!} Tableau de bord <span class="cmdk-hint">Pilotage</span></a>
                <a class="cmdk-item" href="{{ route('recherche.index') }}" data-cmdk-item data-label="recherche globale chercher">{!! $icon('search') !!} Recherche globale <span class="cmdk-hint">Pilotage</span></a>
                <a class="cmdk-item" href="{{ route('exploitations.index') }}" data-cmdk-item data-label="exploitations fermes">{!! $icon('farm') !!} Exploitations <span class="cmdk-hint">Gestion</span></a>
                <a class="cmdk-item" href="{{ route('notifications.index') }}" data-cmdk-item data-label="notifications alertes">{!! $icon('bell') !!} Notifications <span class="cmdk-hint">Gestion</span></a>
                <a class="cmdk-item" href="{{ route('cultures.index') }}" data-cmdk-item data-label="cultures référentiel">{!! $icon('leaf') !!} Cultures <span class="cmdk-hint">Référentiels</span></a>
                <a class="cmdk-item" href="{{ route('unites.index') }}" data-cmdk-item data-label="unités mesure référentiel">{!! $icon('ruler') !!} Unités de mesure <span class="cmdk-hint">Référentiels</span></a>
                @if($routeExploitation)
                    @foreach($moduleGroups as $group => $links)
                        @foreach($links as [$rname, $label, $ic])
                            <a class="cmdk-item" href="{{ route($rname, $routeExploitation) }}" data-cmdk-item data-label="{{ strtolower($label) }} {{ strtolower($group) }}">{{ $icon($ic) }} {{ $label }} <span class="cmdk-hint">{{ $group }}</span></a>
                        @endforeach
                    @endforeach
                @endif
                <a class="cmdk-item" href="{{ route('profil.edit') }}" data-cmdk-item data-label="profil compte mon profil">{!! $icon('user') !!} Mon profil <span class="cmdk-hint">Compte</span></a>
                @if($authUser->is_platform_admin)
                    <a class="cmdk-item" href="{{ route('admin.users.index') }}" data-cmdk-item data-label="utilisateurs admin">{!! $icon('users') !!} Utilisateurs <span class="cmdk-hint">Administration</span></a>
                @endif
            @endauth
        </div>
        <div class="cmdk-foot"><span>↑ ↓ naviguer</span><span>↵ ouvrir</span><span>Échap fermer</span></div>
    </div>
</div>

<dialog class="confirm" id="confirmDialog">
    <div class="confirm-body">
        <div class="confirm-icon">{!! $icon('alert') !!}</div>
        <h3 id="confirmTitle">Confirmer l’action</h3>
        <p id="confirmMessage">Cette action est irréversible.</p>
    </div>
    <div class="confirm-actions">
        <button class="btn ghost" type="button" data-confirm-cancel>Annuler</button>
        <button class="btn danger" type="button" data-confirm-ok>Confirmer</button>
    </div>
</dialog>

  <dialog id="imgLightbox" style="border:none;border-radius:16px;padding:10px;max-width:min(980px,96vw);background:#fff;box-shadow:var(--shadow-lg);">
    <div style="display:flex;justify-content:flex-end;margin-bottom:8px;"><button class="icon-btn" type="button" id="imgLightboxClose" aria-label="Fermer">✕</button></div>
    <img id="imgLightboxImg" src="" alt="Aperçu" style="width:100%;max-height:78vh;object-fit:contain;border-radius:14px;background:#0c1512;display:block;"/>
    <p id="imgLightboxCap" class="muted" style="margin:10px 4px 2px;"></p>
  </dialog>

<script>
(function(){
    const root = document.documentElement;
    const body = document.body;
    const isAuth = body.classList.contains('has-app');

    /* ---------- Theme ---------- */
    const themeKey = 'agrogest-theme';
    const storedTheme = localStorage.getItem(themeKey);
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const initialTheme = storedTheme || (prefersDark ? 'dark' : 'light');
    setTheme(initialTheme, false);
    function setTheme(theme, persist){
        root.setAttribute('data-theme', theme);
        const light = document.querySelector('[data-theme-icon-light]');
        const dark = document.querySelector('[data-theme-icon-dark]');
        if (light && dark) {
            light.style.display = theme === 'dark' ? 'none' : '';
            dark.style.display = theme === 'dark' ? '' : 'none';
        }
        if (persist) localStorage.setItem(themeKey, theme);
    }
    document.querySelectorAll('[data-theme-toggle]').forEach(function(btn){
        btn.addEventListener('click', function(){
            setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark', true);
        });
    });

    /* ---------- Sidebar ---------- */
    const sidebarKey = 'agrogest-sidebar-collapsed';
    if (isAuth && localStorage.getItem(sidebarKey) === '1' && window.innerWidth > 1024) body.classList.add('sidebar-collapsed');
    document.querySelectorAll('[data-sidebar-collapse]').forEach(function(btn){
        btn.addEventListener('click', function(){
            body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(sidebarKey, body.classList.contains('sidebar-collapsed') ? '1' : '0');
        });
    });
    document.querySelectorAll('[data-nav-open]').forEach(function(btn){ btn.addEventListener('click', ()=>body.classList.add('nav-open')); });
    document.querySelectorAll('[data-nav-close]').forEach(function(el){ el.addEventListener('click', ()=>body.classList.remove('nav-open')); });

    /* Sidebar menu filter */
    const navFilter = document.querySelector('[data-nav-filter]');
    if (navFilter) {
        navFilter.addEventListener('input', function(){
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('.nav-item').forEach(function(item){
                if (item.closest('.nav-sub')) return;
                item.style.display = (!q || item.textContent.toLowerCase().includes(q)) ? '' : 'none';
            });
            document.querySelectorAll('[data-nav-section]').forEach(function(section){
                const visible = Array.from(section.querySelectorAll('.nav-item')).some(i => i.style.display !== 'none');
                section.style.display = visible ? '' : 'none';
            });
        });
    }

    /* ---------- Dropdowns ---------- */
    document.querySelectorAll('[data-dropdown]').forEach(function(dd){
        const trigger = dd.querySelector('[data-dropdown-trigger]');
        if (!trigger) return;
        trigger.addEventListener('click', function(e){
            e.stopPropagation();
            const open = dd.classList.contains('open');
            closeAllDropdowns();
            if (!open) dd.classList.add('open');
        });
    });
    function closeAllDropdowns(){ document.querySelectorAll('[data-dropdown].open').forEach(d=>d.classList.remove('open')); }
    document.addEventListener('click', closeAllDropdowns);
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeAllDropdowns(); });

    /* Context menu close on outside */
    document.querySelectorAll('[data-ctx-menu]').forEach(function(det){
        document.addEventListener('click', function(e){ if (!det.contains(e.target)) det.removeAttribute('open'); });
    });

    /* ---------- Toasts ---------- */
    window.agroToast = function(message, type){
        const stack = document.getElementById('toastStack');
        if (!stack) return;
        const el = document.createElement('div');
        el.className = 'toast' + (type === 'err' ? ' err' : '');
        el.innerHTML = '<span class="toast-icon">' + (type === 'err'
            ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 6 6 18M6 6l12 12"/></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m20 6-11 11-5-5"/></svg>') + '</span><span>' + message + '</span><button type="button" aria-label="Fermer">×</button>';
        el.querySelector('button').addEventListener('click', ()=>removeToast(el));
        stack.appendChild(el);
        setTimeout(()=>removeToast(el), 4800);
    };
    function removeToast(el){
        if (!el || el.classList.contains('leaving')) return;
        el.classList.add('leaving');
        setTimeout(()=>el.remove(), 260);
    }
    document.querySelectorAll('.alert.ok').forEach(function(alert){
        setTimeout(function(){
            alert.style.transition = 'opacity .4s, transform .4s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(()=>alert.remove(), 420);
        }, 5200);
    });

    /* ---------- Confirm dialog ---------- */

    // Image lightbox (photos preuves/terrain)
    (function(){
      const dlg = document.getElementById('imgLightbox');
      const img = document.getElementById('imgLightboxImg');
      const cap = document.getElementById('imgLightboxCap');
      const close = document.getElementById('imgLightboxClose');
      if(!dlg) return;
      document.addEventListener('click', function(e){
        const t = e.target.closest('[data-lightbox]');
        if (t) {
          e.preventDefault();
          const src = t.getAttribute('data-lightbox') || t.getAttribute('href') || t.getAttribute('src');
          if(!src) return;
          img.src = src; cap.textContent = t.getAttribute('data-caption') || t.getAttribute('alt') || '';
          if (dlg.showModal) dlg.showModal(); else window.open(src,'_blank');
        }
      });
      close?.addEventListener('click', ()=>dlg.close());
      dlg.addEventListener('click', function(e){ if(e.target===dlg) dlg.close(); });
    })();
    // Image preview on file inputs
    document.addEventListener('change', function(e){
      const input = e.target;
      if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.matches('[data-preview]')) return;
      const img = input.parentElement?.querySelector('[data-preview-img]');
      const file = input.files && input.files[0];
      if (!img) return;
      if (!file) { img.style.display='none'; img.removeAttribute('src'); return; }
      img.src = URL.createObjectURL(file); img.style.display='block';
    });
    const confirmDialog = document.getElementById('confirmDialog');
    let pendingForm = null;
    document.addEventListener('submit', function(e){
        const form = e.target;
        if (!form.matches('[data-confirm]') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        pendingForm = form;
        const title = document.getElementById('confirmTitle');
        const msg = document.getElementById('confirmMessage');
        if (title) title.textContent = form.getAttribute('data-confirm-title') || 'Confirmer l’action';
        if (msg) msg.textContent = form.getAttribute('data-confirm') || 'Cette action est irréversible.';
        if (confirmDialog && confirmDialog.showModal) confirmDialog.showModal();
        else if (window.confirm(form.getAttribute('data-confirm') || 'Confirmer ?')) { form.dataset.confirmed = '1'; form.submit(); }
    });
    if (confirmDialog) {
        confirmDialog.querySelector('[data-confirm-cancel]')?.addEventListener('click', ()=>confirmDialog.close());
        confirmDialog.querySelector('[data-confirm-ok]')?.addEventListener('click', function(){
            if (pendingForm) { pendingForm.dataset.confirmed = '1'; HTMLFormElement.prototype.submit.call(pendingForm); }
            confirmDialog.close();
        });
        confirmDialog.addEventListener('click', function(e){
            const rect = confirmDialog.getBoundingClientRect();
            if (e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom) confirmDialog.close();
        });
    }

    /* ---------- Table filter ---------- */
    document.querySelectorAll('[data-table-filter]').forEach(function(input){
        const table = document.querySelector(input.getAttribute('data-table-filter'));
        if (!table) return;
        const counter = input.getAttribute('data-count-target') ? document.querySelector(input.getAttribute('data-count-target')) : null;
        const empty = table.querySelector('.table-empty');
        input.addEventListener('input', function(){
            const q = input.value.toLowerCase().trim();
            let visible = 0;
            table.querySelectorAll('tbody tr').forEach(function(tr){
                if (tr.querySelector('.table-empty')) return;
                const ok = !q || tr.textContent.toLowerCase().indexOf(q) !== -1;
                tr.style.display = ok ? '' : 'none';
                if (ok) visible++;
            });
            if (empty) empty.parentElement.style.display = visible ? 'none' : '';
            if (counter) counter.textContent = visible + ' résultat(s)';
        });
    });

    /* ---------- Scroll reveal ---------- */
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(function(entries){
            entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('in'); io.unobserve(entry.target); } });
        }, { threshold: .08, rootMargin: '0px 0px -30px 0px' });
        reveals.forEach(el => io.observe(el));
    } else {
        reveals.forEach(el => el.classList.add('in'));
    }

    /* ---------- Animated counters ---------- */
    document.querySelectorAll('[data-counter]').forEach(function(el){
        const target = parseFloat(el.getAttribute('data-counter'));
        if (!isFinite(target)) return;
        const decimals = parseInt(el.getAttribute('data-counter-decimals') || '0', 10);
        const suffix = el.getAttribute('data-counter-suffix') || '';
        const prefix = el.getAttribute('data-counter-prefix') || '';
        const duration = 850;
        const start = performance.now();
        function frame(now){
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            const value = target * eased;
            el.textContent = prefix + value.toLocaleString('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
            if (p < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    });

    /* ---------- Command palette ---------- */
    const cmdk = document.getElementById('commandPalette');
    if (cmdk) {
        const input = cmdk.querySelector('[data-cmdk-input]');
        const items = Array.from(cmdk.querySelectorAll('[data-cmdk-item]'));
        let active = 0;
        function openPalette(){
            cmdk.classList.add('open'); cmdk.setAttribute('aria-hidden', 'false');
            input.value = ''; filter(''); active = 0; updateActive();
            setTimeout(()=>input.focus(), 40);
        }
        function closePalette(){ cmdk.classList.remove('open'); cmdk.setAttribute('aria-hidden', 'true'); }
        function filter(q){
            q = q.toLowerCase().trim();
            items.forEach(function(item){
                const label = (item.dataset.label || item.textContent).toLowerCase();
                item.style.display = (!q || label.includes(q)) ? '' : 'none';
            });
            active = 0;
            updateActive();
        }
        function visibleItems(){ return items.filter(i => i.style.display !== 'none'); }
        function updateActive(){
            const vis = visibleItems();
            items.forEach(i=>i.classList.remove('active'));
            if (vis[active]) { vis[active].classList.add('active'); vis[active].scrollIntoView({block:'nearest'}); }
        }
        input.addEventListener('input', ()=>filter(input.value));
        input.addEventListener('keydown', function(e){
            const vis = visibleItems();
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, vis.length - 1); updateActive(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); updateActive(); }
            if (e.key === 'Enter') { e.preventDefault(); if (vis[active]) vis[active].click(); }
        });
        document.addEventListener('keydown', function(e){
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); cmdk.classList.contains('open') ? closePalette() : openPalette(); }
            if (e.key === 'Escape') closePalette();
        });
        cmdk.addEventListener('click', function(e){ if (e.target === cmdk) closePalette(); });
        document.querySelectorAll('[data-search-input]').forEach(function(inp){
            inp.addEventListener('focus', function(){ if (window.innerWidth <= 820) { e.preventDefault(); } });
            inp.addEventListener('keydown', function(e){ if (e.key === '/' ) { e.preventDefault(); openPalette(); } });
        });
        document.querySelectorAll('[data-open-cmdk]').forEach(b=>b.addEventListener('click', openPalette));
    }

    /* ---------- Password visibility ---------- */
    document.querySelectorAll('[data-password-toggle]').forEach(function(btn){
        btn.addEventListener('click', function(){
            const input = document.getElementById(btn.getAttribute('data-password-toggle'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            btn.classList.toggle('is-visible', show);
        });
    });

    /* ---------- Copy lot links ---------- */
    document.querySelectorAll('[data-copy]').forEach(function(btn){
        btn.addEventListener('click', function(){
            const value = btn.getAttribute('data-copy');
            if (navigator.clipboard) navigator.clipboard.writeText(value).then(()=>agroToast('Copié dans le presse-papiers.'));
            else agroToast('Copie non disponible.', 'err');
        });
    });
})();
</script>
@yield('scripts')
</body>
</html>
