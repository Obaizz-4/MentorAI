@php
    $role    = session('role');
    $uname   = session('name', 'User');
    $isAdmin = $role === 'admin';
    $isTutor = $role === 'tutor';
    $theme = $isAdmin
        ? ['a1' => '#e11d48', 'a2' => '#f97316', 'soft' => '#ffe4e6', 'ink' => '#9f1239', 'rgb' => '225,29,72']
        : ($isTutor
            ? ['a1' => '#0d9488', 'a2' => '#0891b2', 'soft' => '#ccfbf1', 'ink' => '#115e59', 'rgb' => '13,148,136']
            : ['a1' => '#4f46e5', 'a2' => '#7c3aed', 'soft' => '#eef2ff', 'ink' => '#3730a3', 'rgb' => '79,70,229']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Complaints') | MentorAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root { --a1: {{ $theme['a1'] }}; --a2: {{ $theme['a2'] }}; --soft: {{ $theme['soft'] }}; --ink: {{ $theme['ink'] }}; --rgb: {{ $theme['rgb'] }};
                --grad: linear-gradient(135deg, var(--a1), var(--a2)); --line: #e8ecf4; --muted: #64748b; --dark: #0f172a; }
        * { font-family: 'Inter', sans-serif; }
        .display-font, .cmp-no { font-family: 'Space Grotesk', 'Inter', sans-serif; }
        body { background: #f4f6fb; background-image: radial-gradient(circle at 12% 8%, rgba(var(--rgb),.07), transparent 40%), radial-gradient(circle at 92% 2%, rgba(var(--rgb),.06), transparent 35%); overflow-x: hidden; }
        .dashboard-wrapper { display: flex; min-height: 100vh; }

        /* ===== Sidebar ===== */
        .sidebar { width: 280px; background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%); position: fixed; height: 100vh; overflow-y: auto; z-index: 1000; transition: transform .3s ease; }
        .sidebar::-webkit-scrollbar { width: 4px; } .sidebar::-webkit-scrollbar-thumb { background: var(--grad); border-radius: 10px; }
        .sidebar .nav-link { font-weight: 500; padding: .72rem 1.4rem; border-radius: 12px; margin: .25rem 1rem; color: #cbd5e1; transition: all .25s; font-size: .94rem; }
        .sidebar .nav-link i { width: 28px; font-size: 1.15rem; color: var(--a2); }
        .sidebar .nav-link:hover { background: rgba(var(--rgb),.16); color: #fff; transform: translateX(4px); }
        .sidebar .nav-link.active { background: var(--grad); color: #fff; box-shadow: 0 8px 18px rgba(var(--rgb),.35); }
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: #fff; }
        .sidebar-brand { background: linear-gradient(135deg,#fff,#c4b5fd); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-size: 1.25rem; font-weight: 800; }
        .profile-sidebar-card { background: rgba(255,255,255,.05); border-radius: 22px; }
        .main-content { margin-left: 280px; flex: 1; padding: 1.8rem 2rem 3rem; width: calc(100% - 280px); }
        .mobile-top-bar { display: none; background: rgba(255,255,255,.95); backdrop-filter: blur(10px); padding: 12px 20px; border-bottom: 1px solid var(--line); position: sticky; top: 0; z-index: 1020; align-items: center; justify-content: space-between; margin: -1rem -1rem 1rem; }
        .overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 1040; } .overlay.show { display: block; }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); z-index: 1050; } .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; } .mobile-top-bar { display: flex; }
        }

        /* ===== Hero ===== */
        .hero { position: relative; overflow: hidden; border-radius: 28px; padding: 2.1rem 2.2rem; color: #fff; background: var(--grad); box-shadow: 0 18px 40px rgba(var(--rgb),.28); }
        .hero h1, .hero h2 { font-family: 'Space Grotesk', sans-serif; font-weight: 700; letter-spacing: -.5px; margin-bottom: .35rem; }
        .hero p { opacity: .92; margin: 0; max-width: 560px; }
        .hero .blob { position: absolute; border-radius: 50%; background: rgba(255,255,255,.13); animation: floaty 9s ease-in-out infinite; }
        .hero .b1 { width: 240px; height: 240px; right: -70px; top: -90px; }
        .hero .b2 { width: 130px; height: 130px; right: 150px; bottom: -60px; animation-delay: -3s; }
        .hero .b3 { width: 70px; height: 70px; left: 46%; top: 18px; animation-delay: -6s; background: rgba(255,255,255,.1); }
        @keyframes floaty { 0%,100% { transform: translateY(0) scale(1); } 50% { transform: translateY(14px) scale(1.06); } }
        .hero-badge { display: inline-flex; align-items: center; gap: .4rem; padding: .3rem .85rem; border-radius: 50px; background: rgba(255,255,255,.18); font-weight: 600; font-size: .78rem; backdrop-filter: blur(6px); }
        .btn-hero { background: #fff; color: var(--a1); font-weight: 700; border-radius: 50px; padding: .7rem 1.5rem; border: 0; box-shadow: 0 8px 20px rgba(0,0,0,.15); transition: .2s; }
        .btn-hero:hover { transform: translateY(-2px); color: var(--ink); background: #fff; }

        /* ===== Buttons / chips ===== */
        .btn-grad { background: var(--grad); color: #fff; border: 0; font-weight: 600; border-radius: 50px; padding: .62rem 1.5rem; transition: .2s; }
        .btn-grad:hover { color: #fff; transform: translateY(-1px); box-shadow: 0 10px 22px rgba(var(--rgb),.3); }
        .btn-ghost { border: 1.5px solid rgba(var(--rgb),.3); color: var(--a1); background: #fff; border-radius: 50px; font-weight: 600; padding: .55rem 1.25rem; }
        .btn-ghost:hover { background: var(--soft); color: var(--ink); }
        .pill { display: inline-flex; align-items: center; gap: .35rem; padding: .28rem .8rem; border-radius: 50px; font-size: .74rem; font-weight: 700; white-space: nowrap; }
        .chip { display: inline-flex; align-items: center; gap: .3rem; padding: .25rem .65rem; border-radius: 10px; font-size: .74rem; font-weight: 600; background: #f1f5f9; color: #475569; }

        /* ===== Panels / stats ===== */
        .panel { background: #fff; border-radius: 24px; border: 1px solid var(--line); box-shadow: 0 6px 24px rgba(15,23,42,.05); }
        .panel-head { padding: 1.05rem 1.4rem; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: .5rem; flex-wrap: wrap; }
        .panel-head h5 { margin: 0; font-weight: 700; color: var(--dark); font-size: 1.02rem; display: flex; align-items: center; gap: .5rem; }
        .panel-head h5 i { color: var(--a1); }
        .panel-body { padding: 1.4rem; }
        .stat { background: #fff; border-radius: 22px; padding: 1.1rem 1.25rem; border: 1px solid var(--line); box-shadow: 0 4px 18px rgba(15,23,42,.045); display: flex; align-items: center; gap: .95rem; height: 100%; transition: .25s; text-decoration: none; color: inherit; }
        a.stat:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(var(--rgb),.14); color: inherit; }
        .stat.active { border-color: var(--a1); box-shadow: 0 0 0 3px rgba(var(--rgb),.14); }
        .stat-ico { width: 46px; height: 46px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0; }
        .stat-num { font-family: 'Space Grotesk', sans-serif; font-size: 1.75rem; font-weight: 700; line-height: 1; color: var(--dark); }
        .stat-lbl { font-size: .78rem; color: var(--muted); font-weight: 500; }
        .ring { --p: 0; width: 56px; height: 56px; border-radius: 50%; background: conic-gradient(var(--a1) calc(var(--p) * 1%), #e8ecf4 0); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .ring span { width: 42px; height: 42px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .8rem; color: var(--ink); }

        /* ===== Class ticket card ===== */
        .tcard { position: relative; display: flex; background: #fff; border-radius: 22px; border: 1px solid var(--line); box-shadow: 0 6px 22px rgba(15,23,42,.05); margin-bottom: 1rem; overflow: hidden; transition: .25s; }
        .tcard:hover { transform: translateY(-3px); box-shadow: 0 16px 34px rgba(var(--rgb),.14); }
        .tcard .ribbon { width: 6px; flex-shrink: 0; }
        .tcard .stub { width: 104px; flex-shrink: 0; padding: 1rem .5rem; text-align: center; background: var(--soft); position: relative; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .tcard .stub::after { content: ''; position: absolute; right: -1px; top: 10px; bottom: 10px; border-right: 2px dashed rgba(var(--rgb),.25); }
        .tcard .stub .m { font-size: .72rem; font-weight: 800; letter-spacing: 1.5px; color: var(--a1); text-transform: uppercase; }
        .tcard .stub .d { font-family: 'Space Grotesk', sans-serif; font-size: 2.1rem; font-weight: 700; line-height: 1; color: var(--ink); }
        .tcard .stub .w { font-size: .72rem; color: var(--muted); font-weight: 600; }
        .tcard .body { flex: 1; padding: 1rem 1.3rem; min-width: 0; }
        .tcard .go { display: flex; align-items: center; padding-right: 1.2rem; }
        @media (max-width: 640px) { .tcard { flex-wrap: wrap; } .tcard .stub { width: 100%; flex-direction: row; gap: .6rem; padding: .6rem; } .tcard .stub::after { display: none; } .tcard .go { padding: 0 1.2rem 1rem; } .tcard .ribbon { width: 100%; height: 5px; } }

        /* ===== Journey stepper ===== */
        .journey { display: flex; justify-content: space-between; position: relative; margin: .4rem 0; }
        .journey::before { content: ''; position: absolute; top: 20px; left: 10%; right: 10%; height: 4px; background: #e8ecf4; border-radius: 4px; }
        .journey .fill { position: absolute; top: 20px; left: 10%; height: 4px; background: var(--grad); border-radius: 4px; transition: width .5s; }
        .jstep { flex: 1; text-align: center; position: relative; z-index: 1; }
        .jstep .dot { width: 44px; height: 44px; border-radius: 50%; background: #fff; border: 3px solid #e8ecf4; display: inline-flex; align-items: center; justify-content: center; color: #a3aec2; font-size: 1.1rem; }
        .jstep.done .dot { background: var(--grad); border-color: transparent; color: #fff; }
        .jstep.now .dot { animation: pulse 1.8s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(var(--rgb),.45); } 70% { box-shadow: 0 0 0 12px rgba(var(--rgb),0); } 100% { box-shadow: 0 0 0 0 rgba(var(--rgb),0); } }
        .jstep .lbl { font-size: .76rem; font-weight: 700; margin-top: .45rem; color: #a3aec2; } .jstep.done .lbl { color: var(--dark); }
        .journey.mini::before, .journey.mini .fill { top: 10px; height: 3px; } .journey.mini .dot { width: 24px; height: 24px; font-size: .62rem; border-width: 2px; } .journey.mini .lbl { font-size: .64rem; margin-top: .2rem; } .journey.mini .jstep.now .dot { animation: none; }

        /* ===== Chat timeline ===== */
        .chat { display: flex; flex-direction: column; gap: .9rem; }
        .sys { align-self: center; text-align: center; font-size: .76rem; color: var(--muted); background: #f1f5f9; padding: .35rem .9rem; border-radius: 50px; max-width: 92%; }
        .msg { display: flex; gap: .6rem; max-width: 88%; } .msg.me { align-self: flex-end; flex-direction: row-reverse; }
        .avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--grad); color: #fff; font-weight: 700; font-size: .8rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .avatar.admin { background: linear-gradient(135deg,#e11d48,#f97316); } .avatar.other { background: linear-gradient(135deg,#64748b,#334155); }
        .bubble { background: #f1f5f9; border-radius: 4px 18px 18px 18px; padding: .7rem 1rem; }
        .msg.me .bubble { background: var(--soft); border-radius: 18px 4px 18px 18px; }
        .bubble.internal { background: #fffbeb; border: 1px dashed #f59e0b; }
        .bubble .who { font-size: .72rem; font-weight: 700; color: var(--ink); } .bubble .when { font-size: .68rem; color: #94a3b8; }

        .form-control, .form-select { border-radius: 14px; border: 1.5px solid var(--line); padding: .7rem .95rem; }
        .form-control:focus, .form-select:focus { border-color: var(--a1); box-shadow: 0 0 0 4px rgba(var(--rgb),.12); }
        .alert-soft { border: 0; border-radius: 16px; padding: .9rem 1.2rem; font-weight: 500; }
        .alert-soft.ok { background: #d1fae5; color: #065f46; } .alert-soft.bad { background: #fee2e2; color: #991b1b; }
        .empty { text-align: center; padding: 3.2rem 1rem; color: #94a3b8; }
        .empty .orb { width: 96px; height: 96px; border-radius: 50%; background: var(--soft); color: var(--a1); display: inline-flex; align-items: center; justify-content: center; font-size: 2.6rem; margin-bottom: .8rem; }
        @yield('css')
    </style>
</head>
<body>
<div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
<div class="dashboard-wrapper">
        @if($isAdmin)
            @include('partials.sidebar-admin')
        @elseif($isTutor)
            @include('partials.sidebar-tutor')
        @else
            @include('partials.sidebar-student')
        @endif

    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <span class="fw-bold" style="color:var(--a1);">MentorAI</span>
        </div>

        @if(session('success'))<div class="alert-soft ok mb-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert-soft bad mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif
        @if($errors->any())
            <div class="alert-soft bad mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Please fix the following:</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        @yield('content')
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); document.getElementById('mobileOverlay').classList.toggle('show'); }
</script>
@stack('scripts')
</body>
</html>