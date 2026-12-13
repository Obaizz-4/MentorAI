{{-- resources/views/Tutor/tutor_profiles.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Manage Tutor Profiles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f4f7fc; overflow-x: hidden; }
        
        /* Sidebar Styles (matching original) */
        .dashboard-wrapper { display: flex; min-height: 100vh; }
        .sidebar {
            width: 280px;
            background: #0c1427;
            border-right: 1px solid rgba(255,255,255,0.08);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: #1e2538; }
        .sidebar::-webkit-scrollbar-thumb { background: #4f46e5; border-radius: 10px; }
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }
        .mobile-top-bar { display: none; background: white; padding: 12px 20px; border-bottom: 1px solid #eef2ff; position: sticky; top: 0; z-index: 1020; }
        
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); position: fixed; z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1.2rem; }
            .mobile-top-bar { display: flex; align-items: center; justify-content: space-between; }
            .overlay { position: fixed; top:0;left:0;width:100%;height:100%; background: rgba(0,0,0,0.4); z-index: 1040; display: none; }
            .overlay.active { display: block; }
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 14px;
            margin: 0.3rem 1rem;
            color: #ccd9f0;
            transition: all 0.2s;
        }
        .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: rgba(79, 70, 229, 0.2);
            color: white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: white; }
        .sidebar-brand { color: white !important; font-weight: 700; }
        
        .dashboard-card {
            background: white;
            border-radius: 28px;
            border: none;
            box-shadow: 0 10px 25px -12px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 30px -14px rgba(79,70,229,0.12);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 60px;
            box-shadow: 0 6px 14px -6px rgba(79,70,229,0.4);
            transition: all 0.2s;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); background: linear-gradient(135deg, #4338ca, #6d28d9); }
        .btn-outline-custom {
            border: 1.5px solid #4f46e5;
            background: transparent;
            color: #1f2b48;
            border-radius: 60px;
            font-weight: 500;
        }
        .btn-outline-custom:hover { background: #4f46e5; color: white; }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-pending { background: #fed7aa; color: #92400e; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        

        :root { --brand1:#4f46e5; --brand2:#7c3aed; --brand3:#06b6d4; --ink:#1f2b48; }

        /* ===== Page hero ===== */
        .page-hero {
            position: relative; overflow: hidden; border-radius: 32px; padding: 2rem 2.2rem; margin-bottom: 1.6rem;
            background: radial-gradient(circle at 85% 20%, rgba(6,182,212,.35), transparent 45%),
                        linear-gradient(135deg, #312e81 0%, #4f46e5 50%, #7c3aed 100%);
            color: #fff; box-shadow: 0 24px 40px -22px rgba(79,70,229,.7);
        }
        .page-hero::after { content:''; position:absolute; right:-60px; bottom:-80px; width:240px; height:240px; border-radius:50%; background:rgba(255,255,255,.08); }
        .page-hero h2 { font-weight: 800; letter-spacing: -.5px; }
        .page-hero p { color: rgba(255,255,255,.8); max-width: 520px; }
        .btn-hero {
            background:#fff; color: var(--brand1); font-weight:700; border:none; border-radius:60px; padding:.75rem 1.6rem;
            box-shadow: 0 10px 22px -10px rgba(0,0,0,.45); transition: all .2s; position:relative; z-index:2;
        }
        .btn-hero:hover { transform: translateY(-3px) scale(1.02); color: var(--brand2); }

        /* ===== Stat tiles ===== */
        .stat-tile { background:#fff; border-radius:24px; padding:1.1rem 1.3rem; display:flex; align-items:center; gap:1rem;
            box-shadow: 0 10px 25px -14px rgba(31,43,72,.25); border:1px solid #eef2ff; transition: transform .2s; }
        .stat-tile:hover { transform: translateY(-4px); }
        .stat-tile .ico { width:52px; height:52px; border-radius:16px; display:grid; place-items:center; font-size:1.4rem; color:#fff; }
        .ico-total { background: linear-gradient(135deg,#6366f1,#8b5cf6); }
        .ico-pending { background: linear-gradient(135deg,#f59e0b,#f97316); }
        .ico-approved { background: linear-gradient(135deg,#10b981,#06b6d4); }
        .stat-tile .num { font-size:1.9rem; font-weight:800; line-height:1; color:var(--ink); }
        .stat-tile .lbl { font-size:.78rem; color:#6b7a99; text-transform:uppercase; letter-spacing:.6px; font-weight:600; }

        .dashboard-card { background:#fff; border-radius:28px; border:none; box-shadow:0 10px 25px -12px rgba(0,0,0,.05); }
        .search-pill { border-radius:60px; padding:.55rem 1.1rem .55rem 2.4rem; border:1.5px solid #e0e7ff; background:#f8faff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%236b7a99' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z'/%3E%3C/svg%3E") no-repeat 14px center; min-width:240px; }
        .search-pill:focus { outline:none; border-color:var(--brand1); box-shadow:0 0 0 4px rgba(79,70,229,.12); }

        .btn-primary-custom { background:linear-gradient(135deg,var(--brand1),var(--brand2)); border:none; color:#fff; font-weight:600; border-radius:60px; box-shadow:0 6px 14px -6px rgba(79,70,229,.5); transition:all .2s; }
        .btn-primary-custom:hover:not(:disabled) { transform:translateY(-2px); color:#fff; background:linear-gradient(135deg,#4338ca,#6d28d9); }
        .btn-primary-custom:disabled { opacity:.7; cursor:not-allowed; transform:none; }
        .btn-outline-custom { border:1.5px solid var(--brand1); background:transparent; color:var(--ink); border-radius:60px; font-weight:500; }
        .btn-outline-custom:hover { background:var(--brand1); color:#fff; }

        .status-badge { padding:.28rem .8rem; border-radius:30px; font-size:.72rem; font-weight:700; letter-spacing:.3px; }
        .status-approved { background:#d1fae5; color:#065f46; }
        .status-pending { background:#fed7aa; color:#92400e; }
        .status-rejected { background:#fee2e2; color:#991b1b; }

        /* ===== Profile cards ===== */
        .pcard { position:relative; background:#fff; border-radius:26px; overflow:hidden; height:100%; border:1px solid #eef2ff;
            box-shadow:0 12px 28px -18px rgba(31,43,72,.35); transition: transform .25s, box-shadow .25s; display:flex; flex-direction:column; }
        .pcard:hover { transform: translateY(-6px); box-shadow:0 26px 40px -20px rgba(79,70,229,.35); }
        .pcard-banner { height:84px; background:linear-gradient(135deg,#4f46e5,#7c3aed 60%,#06b6d4); position:relative; z-index:1; }
        .pcard-banner.st-approved { background:linear-gradient(135deg,#059669,#10b981 60%,#34d399); }
        .pcard-banner.st-pending { background:linear-gradient(135deg,#f59e0b,#f97316); }
        .pcard-banner.st-rejected { background:linear-gradient(135deg,#ef4444,#be123c); }
        .pcard-banner .status-badge { background:#fff; position:absolute; top:14px; right:14px; box-shadow:0 4px 10px rgba(0,0,0,.15); }
        .pcard-avatar { position:relative; z-index:3; display:block; width:76px; height:76px; border-radius:22px; object-fit:cover; border:4px solid #fff; margin-top:-38px; margin-left:20px; box-shadow:0 10px 20px -8px rgba(0,0,0,.3); background:#fff; }
        .pcard-body { padding:.6rem 1.3rem 1.2rem; flex:1; display:flex; flex-direction:column; }
        .subject-chip { display:inline-block; background:#eef2ff; color:var(--brand1); font-size:.72rem; font-weight:700; padding:.2rem .7rem; border-radius:20px; }
        .mini-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:.5rem; margin:.9rem 0; }
        .mini-stats div { background:#f8faff; border-radius:14px; padding:.5rem .3rem; text-align:center; }
        .mini-stats b { display:block; font-size:.95rem; color:var(--ink); }
        .mini-stats span { font-size:.66rem; color:#6b7a99; text-transform:uppercase; letter-spacing:.4px; }
        .time-badge { display:inline-flex; align-items:center; gap:.4rem; background:linear-gradient(135deg,#eef2ff,#ecfeff); padding:.35rem .85rem; border-radius:20px; font-size:.78rem; font-weight:600; color:var(--brand1); border:1px solid #e0e7ff; }
        .time-badge.not-set { color:#94a3b8; background:#f8fafc; border-color:#e2e8f0; }
        .pcard-actions { display:flex; gap:.5rem; margin-top:auto; padding-top:.9rem; }
        .pcard-actions .btn { border-radius:60px; }

        /* ===== Modal (unique split design) ===== */
        .modal-content.pm { border:none; border-radius:32px; overflow:hidden; box-shadow:0 40px 80px -30px rgba(15,23,42,.6); }
        .modal-dialog.pm-dialog { margin-top:1rem; margin-bottom:1rem; }
        .modal-content.pm > .row { height:calc(100vh - 2rem); max-height:760px; flex-wrap:nowrap; }
        .pm-side { overflow-y:auto; }
        .pm-main { display:flex; flex-direction:column; min-height:0; padding:0 !important; }
        .pm-main form { display:flex; flex-direction:column; flex:1; min-height:0; }
        .pm-scroll { flex:1; overflow-y:auto; padding:1.8rem 2rem 1rem; min-height:0; }
        .pm-scroll::-webkit-scrollbar { width:6px; }
        .pm-scroll::-webkit-scrollbar-thumb { background:#c7d2fe; border-radius:10px; }
        .pm-main .pm-footer { margin:0; padding:1rem 2rem; background:#fff; border-top:1px solid #eef2ff; box-shadow:0 -10px 20px -14px rgba(31,43,72,.25); flex-shrink:0; }
        .pm-side { background:linear-gradient(160deg,#312e81 0%,#4f46e5 55%,#7c3aed 100%); color:#fff; padding:2rem 1.6rem; position:relative; overflow:hidden; }
        .pm-side::before { content:''; position:absolute; width:220px; height:220px; border-radius:50%; background:rgba(255,255,255,.08); top:-70px; right:-70px; }
        .pm-side::after { content:''; position:absolute; width:180px; height:180px; border-radius:50%; background:rgba(6,182,212,.25); bottom:-60px; left:-50px; }
        .pm-side > * { position:relative; z-index:1; }
        .pm-side h4 { font-weight:800; }
        .pm-side p.sub { color:rgba(255,255,255,.75); font-size:.88rem; }
        .live-preview { background:rgba(255,255,255,.14); backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,.22); border-radius:22px; padding:1.1rem; margin-top:1.3rem; }
        .live-preview img { width:64px; height:64px; border-radius:18px; object-fit:cover; border:3px solid rgba(255,255,255,.7); background:#fff; }
        .live-preview .lp-name { font-weight:700; font-size:1.05rem; word-break:break-word; }
        .live-preview .lp-sub { font-size:.8rem; opacity:.85; }
        .lp-row { display:flex; justify-content:space-between; font-size:.82rem; padding:.35rem 0; border-top:1px dashed rgba(255,255,255,.25); }
        .lp-row:first-of-type { margin-top:.8rem; }
        .pm-tips { list-style:none; padding:0; margin:1.2rem 0 0; font-size:.8rem; color:rgba(255,255,255,.8); }
        .pm-tips li { margin-bottom:.4rem; display:flex; gap:.5rem; }
        .pm-main { background:#fff; }
        .pm-section { display:flex; align-items:center; gap:.6rem; font-weight:700; color:var(--ink); margin:1.3rem 0 .8rem; font-size:.92rem; }
        .pm-section:first-child { margin-top:0; }
        .pm-section .num { width:26px; height:26px; border-radius:9px; background:linear-gradient(135deg,var(--brand1),var(--brand2)); color:#fff; display:grid; place-items:center; font-size:.75rem; }
        .pm-section::after { content:''; flex:1; height:1px; background:#e8edfb; }
        .modal-form-label { font-weight:600; font-size:.8rem; margin-bottom:.3rem; color:#475569; }
        .pm-main .form-control, .pm-main .form-select { border-radius:14px; border:1.5px solid #e5eaf7; padding:.6rem .9rem; background:#fbfcff; transition:all .2s; }
        .pm-main .form-control:focus, .pm-main .form-select:focus { border-color:var(--brand1); background:#fff; box-shadow:0 0 0 4px rgba(79,70,229,.12); }
        .time-card { background:linear-gradient(135deg,#f5f3ff,#ecfeff); border:1.5px dashed #c7d2fe; border-radius:18px; padding:1rem; }
        .time-card .form-control { background:#fff; font-weight:600; text-align:center; }
        .time-hint { font-size:.74rem; color:#6b7a99; margin-top:.5rem; }
        .time-hint.err { color:#dc2626; font-weight:600; }
        .drop-zone { position:relative; border:2px dashed #c7d2fe; border-radius:18px; padding:1rem; text-align:center; background:#fbfcff; transition:all .2s; cursor:pointer; }
        .drop-zone:hover { border-color:var(--brand1); background:#f5f3ff; }
        .drop-zone i { font-size:1.6rem; color:var(--brand1); }
        .drop-zone input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
        .drop-zone .dz-name { font-size:.78rem; color:#475569; margin-top:.2rem; word-break:break-all; }
        .topic-chips { display:flex; flex-wrap:wrap; gap:.35rem; margin-top:.5rem; }
        .topic-chips span { background:#eef2ff; color:var(--brand1); border-radius:20px; padding:.15rem .65rem; font-size:.72rem; font-weight:600; }
        .pm-footer { display:flex; justify-content:flex-end; gap:.6rem; padding-top:1.2rem; margin-top:1.3rem; border-top:1px solid #eef2ff; }
        .pm-close { position:absolute; top:16px; right:18px; z-index:5; background:rgba(255,255,255,.9); border-radius:50%; padding:.7rem; opacity:1; }
        .spinner-btn { width:1rem; height:1rem; border-width:.15em; }
        .view-grid .vitem { background:#f8faff; border-radius:16px; padding:.75rem 1rem; height:100%; }
        .view-grid .vitem small { display:block; color:#6b7a99; text-transform:uppercase; font-size:.66rem; letter-spacing:.5px; font-weight:700; }
        .profile-pic-preview { width:84px; height:84px; object-fit:cover; border-radius:24px; border:4px solid #fff; box-shadow:0 10px 20px -8px rgba(79,70,229,.5); }
        @media (max-width: 991px) { .pm-side { display:none; } .pm-scroll { padding:1.2rem; } .pm-main .pm-footer { padding:.8rem 1.2rem; } .modal-content.pm > .row { height:calc(100vh - 2rem); } }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
   <!-- Sidebar -->
    @include('partials.sidebar-tutor')


    <!-- Main Content -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-bell fs-5 text-secondary"></i>
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'T') }}" class="rounded-circle" width="36" height="36">
            </div>
        </div>

        <!-- Hero -->
        <div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div style="position:relative;z-index:2;">
                <span class="badge rounded-pill bg-light text-primary mb-2"><i class="bi bi-stars"></i> Teaching Profiles</span>
                <h2 class="mb-1">My Teaching Profiles</h2>
                <p class="mb-0">Create and manage multiple subject profiles. Each profile needs admin approval before students can book you.</p>
            </div>
            <button class="btn-hero" data-bs-toggle="modal" data-bs-target="#addProfileModal">
                <i class="bi bi-plus-circle-fill me-1"></i> Add New Profile
            </button>
        </div>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="stat-tile"><div class="ico ico-total"><i class="bi bi-files"></i></div><div><div class="num">{{ $profiles->count() }}</div><div class="lbl">Total Profiles</div></div></div></div>
            <div class="col-md-4"><div class="stat-tile"><div class="ico ico-pending"><i class="bi bi-hourglass-split"></i></div><div><div class="num">{{ $pendingCount }}</div><div class="lbl">Pending Approval</div></div></div></div>
            <div class="col-md-4"><div class="stat-tile"><div class="ico ico-approved"><i class="bi bi-patch-check-fill"></i></div><div><div class="num">{{ $approvedCount }}</div><div class="lbl">Approved Profiles</div></div></div></div>
        </div>

        <!-- Profiles List -->
        <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h5 class="fw-bold mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>All Profiles</h5>
                <input type="text" id="searchProfiles" class="form-control form-control-sm w-auto search-pill" placeholder="Search profiles...">
            </div>

            @if($profiles->count() > 0)
                <div class="row g-4" id="profilesContainer">
                    @foreach($profiles as $profile)
                    <div class="col-md-6 col-xl-4 profile-item" data-profile-name="{{ strtolower($profile->profile_name) }}" data-subject="{{ strtolower($profile->subject_category) }}">
                        <div class="pcard">
                            <div class="pcard-banner st-{{ $profile->status }}">
                                <span class="status-badge status-{{ $profile->status }}">
                                    @if($profile->status == 'approved') <i class="bi bi-check-circle-fill me-1"></i> @endif
                                    @if($profile->status == 'pending') <i class="bi bi-clock-history me-1"></i> @endif
                                    @if($profile->status == 'rejected') <i class="bi bi-x-circle-fill me-1"></i> @endif
                                    {{ ucfirst($profile->status) }}
                                </span>
                                
                            </div>
                            @if($profile->profile_picture)
                                <img src="{{ asset('storage/' . $profile->profile_picture) }}" class="pcard-avatar">
                            @else
                                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&bold=true&name={{ urlencode($profile->profile_name) }}" class="pcard-avatar">
                            @endif
                            <div class="pcard-body">
                                <h6 class="fw-bold mb-1 mt-2">{{ $profile->profile_name }}</h6>
                                <div><span class="subject-chip">{{ $profile->subject_category }}</span></div>

                                <div class="mini-stats">
                                    <div><b>${{ number_format($profile->hourly_rate, 0) }}</b><span>/ hour</span></div>
                                    <div><b>{{ $profile->experience_years ?? 0 }}</b><span>Years</span></div>
                                    <div><b style="font-size:.78rem;">{{ $profile->language }}</b><span>Language</span></div>
                                </div>

                                <div class="small text-secondary mb-2"><i class="bi bi-mortarboard me-1"></i> {{ $profile->qualification ?: 'Not specified' }}</div>

                                @if($profile->available_from && $profile->available_until)
                                    <div class="mb-2"><span class="time-badge"><i class="bi bi-clock-history"></i> {{ $profile->available_from_label }} &ndash; {{ $profile->available_until_label }}</span></div>
                                @else
                                    <div class="mb-2"><span class="time-badge not-set"><i class="bi bi-clock"></i> Time not set</span></div>
                                @endif

                                @if($profile->description)
                                    <p class="small text-secondary mb-2">{{ Str::limit($profile->description, 80) }}</p>
                                @endif

                                @if($profile->status == 'rejected' && $profile->admin_rejection_reason)
                                    <div class="alert alert-danger py-1 px-2 small mb-2">
                                        <i class="bi bi-exclamation-triangle-fill"></i> {{ $profile->admin_rejection_reason }}
                                    </div>
                                @endif

                                <div class="pcard-actions">
                                    <button class="btn btn-sm btn-outline-custom view-profile-btn flex-fill" data-id="{{ $profile->id }}"><i class="bi bi-eye"></i> Details</button>
                                    <button class="btn btn-sm btn-outline-secondary edit-profile-btn flex-fill" data-id="{{ $profile->id }}"><i class="bi bi-pencil"></i> Edit</button>
                                    <button class="btn btn-sm btn-outline-danger delete-profile-btn" data-id="{{ $profile->id }}" data-name="{{ $profile->profile_name }}"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-5">
                    <i class="bi bi-files fs-1 text-secondary"></i>
                    <p class="text-secondary mt-3">No profiles created yet. Click "Add New Profile" to get started!</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Add Profile Modal -->
<div class="modal fade" id="addProfileModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered pm-dialog">
        <div class="modal-content pm">
            <button type="button" class="btn-close pm-close" data-bs-dismiss="modal"></button>
            <div class="row g-0">
                
            <div class="col-lg-4 pm-side">
                <div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-plus-circle-fill fs-3"></i><h4 class="mb-0">Create New Profile</h4></div>
                <p class="sub">Build a profile students will love. Fill in the details and watch the preview update live.</p>
                <div class="live-preview">
                    <div class="d-flex align-items-center gap-3">
                        <img id="add_lp_img" src="https://ui-avatars.com/api/?background=ffffff&color=4f46e5&bold=true&name=New">
                        <div><div class="lp-name" id="add_lp_name">Your profile name</div><div class="lp-sub" id="add_lp_subject">Subject</div></div>
                    </div>
                    <div class="lp-row"><span><i class="bi bi-clock"></i> Class time</span><b id="add_lp_time">Not set</b></div>
                    <div class="lp-row"><span><i class="bi bi-cash-stack"></i> Rate</span><b id="add_lp_rate">$0 / hr</b></div>
                    <div class="lp-row"><span><i class="bi bi-briefcase"></i> Experience</span><b id="add_lp_exp">0 yrs</b></div>
                </div>
                <ul class="pm-tips">
                    <li><i class="bi bi-check2-circle"></i> Admin reviews every profile before it goes live.</li>
                    <li><i class="bi bi-check2-circle"></i> A clear description gets more bookings.</li>
                    <li><i class="bi bi-check2-circle"></i> Class time is shown to students exactly as you set it.</li>
                </ul>
            </div>
                <div class="col-lg-8 pm-main">
                    <form id="addProfileForm" enctype="multipart/form-data" novalidate>
                        @csrf
                        
                    <div class="pm-scroll">
<div class="pm-section"><span class="num">1</span> Basic Information</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="modal-form-label">Profile Name <span class="text-danger">*</span></label>
                            <input type="text" name="profile_name" id="add_profile_name" class="form-control" placeholder="e.g., Mathematics Expert, CS Tutor" required>
                            <small class="text-muted">Give your profile a unique name</small>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Subject Category <span class="text-danger">*</span></label>
                            <select name="subject_category" id="add_subject_category" class="form-select" required>
                                <option value="">Select Subject</option>
                                <optgroup label="Computer Science">
                                    <option value="Artificial Intelligence">Artificial Intelligence (AI)</option>
                                    <option value="Data Structures & Algorithms">Data Structures & Algorithms (DSA)</option>
                                    <option value="Data Science">Data Science</option>
                                    <option value="Machine Learning">Machine Learning</option>
                                    <option value="Web Development">Web Development</option>
                                    <option value="Programming Fundamentals">Programming Fundamentals</option>
                                    <option value="Database Systems">Database Systems</option>
                                    <option value="Computer Networks">Computer Networks</option>
                                    <option value="Operating Systems">Operating Systems</option>
                                    <option value="Computer Science">Computer Science (General)</option>
                                </optgroup>
                                <optgroup label="Other Subjects">
                                    <option value="Mathematics">Mathematics</option>
                                    <option value="Physics">Physics</option>
                                    <option value="Chemistry">Chemistry</option>
                                    <option value="Biology">Biology</option>
                                    <option value="English">English</option>
                                    <option value="Urdu">Urdu</option>
                                    <option value="Economics">Economics</option>
                                    <option value="Business">Business</option>
                                    <option value="Other">Other</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Specialization</label>
                            <input type="text" name="specialization" id="add_specialization" class="form-control" placeholder="e.g., Calculus, Web Development">
                        </div>
                    </div>

                    <div class="pm-section"><span class="num">2</span> Daily Class Time</div>
                    <div class="time-card">
                        <div class="row g-3 align-items-end">
                            <div class="col-sm-6">
                                <label class="modal-form-label"><i class="bi bi-sunrise text-warning"></i> Available From (Time)</label>
                                <input type="time" name="available_from" id="add_available_from" class="form-control" step="60">
                            </div>
                            <div class="col-sm-6">
                                <label class="modal-form-label"><i class="bi bi-sunset text-danger"></i> Available Until (Time)</label>
                                <input type="time" name="available_until" id="add_available_until" class="form-control" step="60">
                            </div>
                        </div>
                        <div class="time-hint" id="add_time_hint"><i class="bi bi-info-circle"></i> Set your daily availability start &amp; end time. The time is saved exactly as you enter it (not affected by your computer's clock).</div>
                    </div>

                    <div class="pm-section"><span class="num">3</span> About You</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="modal-form-label">Description</label>
                            <textarea name="description" id="add_description" class="form-control" rows="3" placeholder="Describe your teaching style, experience, and what students will learn..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Qualification</label>
                            <input type="text" name="qualification" id="add_qualification" class="form-control" placeholder="e.g., MS Computer Science, B.Ed">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="modal-form-label">Experience (Years)</label>
                            <input type="number" name="experience_years" id="add_experience_years" class="form-control" min="0" max="50" value="0">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="modal-form-label">Hourly Rate ($)</label>
                            <input type="number" name="hourly_rate" id="add_hourly_rate" class="form-control" step="0.01" min="0" placeholder="0.00">
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Language</label>
                            <select name="language" id="add_language" class="form-select">
                                <option value="English">English</option>
                                <option value="Urdu">Urdu</option>
                                <option value="Hindi">Hindi</option>
                                <option value="Arabic">Arabic</option>
                                <option value="Both English & Urdu">Both English & Urdu</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Teaching Topics</label>
                            <input type="text" name="teaching_topics_input" id="add_teaching_topics_input" class="form-control" placeholder="Algebra, Calculus, Programming (comma separated)">
                            <input type="hidden" name="teaching_topics" id="teachingTopicsHidden">
                            <div class="topic-chips" id="add_topic_chips"></div>
                        </div>
                    </div>

                    <div class="pm-section"><span class="num">4</span> Documents</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="modal-form-label">Profile Picture</label>
                            <div class="drop-zone">
                                <i class="bi bi-image"></i>
                                <div class="small fw-semibold">Click to upload photo</div>
                                <div class="dz-name" data-for="picture">JPG, PNG, GIF &middot; max 2MB</div>
                                <input type="file" name="profile_picture" id="add_profile_picture" accept="image/*">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">CV / Resume (PDF)</label>
                            <div class="drop-zone">
                                <i class="bi bi-file-earmark-text"></i>
                                <div class="small fw-semibold">Click to upload CV</div>
                                <div class="dz-name" data-for="cv">PDF, DOC, DOCX &middot; max 5MB</div>
                                <input type="file" name="cv_file" id="add_cv_file" accept=".pdf,.doc,.docx">
                            </div>
                        </div>
                    </div>

                        </div>
                        <div class="pm-footer">
                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" id="addSubmitBtn" class="btn btn-primary-custom rounded-pill px-4">
                                <span class="btn-label"><i class="bi bi-check2-circle me-1"></i>Create Profile</span>
                                <span class="btn-loading d-none"><span class="spinner-border spinner-btn me-2"></span>Creating...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Profile Modal -->
<div class="modal fade" id="viewProfileModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content pm">
            <div class="modal-header border-0 pt-4 px-4" style="background:linear-gradient(135deg,#312e81,#4f46e5,#7c3aed);color:#fff;">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-badge me-2"></i>Profile Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4" id="viewProfileContent"></div>
            <div class="modal-footer border-0 pb-4 px-4">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered pm-dialog">
        <div class="modal-content pm">
            <button type="button" class="btn-close pm-close" data-bs-dismiss="modal"></button>
            <div class="row g-0">
                
            <div class="col-lg-4 pm-side">
                <div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-pencil-square fs-3"></i><h4 class="mb-0">Edit Profile</h4></div>
                <p class="sub">Update your details. Changes to an approved profile need admin re-approval.</p>
                <div class="live-preview">
                    <div class="d-flex align-items-center gap-3">
                        <img id="edit_lp_img" src="https://ui-avatars.com/api/?background=ffffff&color=4f46e5&bold=true&name=New">
                        <div><div class="lp-name" id="edit_lp_name">Your profile name</div><div class="lp-sub" id="edit_lp_subject">Subject</div></div>
                    </div>
                    <div class="lp-row"><span><i class="bi bi-clock"></i> Class time</span><b id="edit_lp_time">Not set</b></div>
                    <div class="lp-row"><span><i class="bi bi-cash-stack"></i> Rate</span><b id="edit_lp_rate">$0 / hr</b></div>
                    <div class="lp-row"><span><i class="bi bi-briefcase"></i> Experience</span><b id="edit_lp_exp">0 yrs</b></div>
                </div>
                <ul class="pm-tips">
                    <li><i class="bi bi-check2-circle"></i> Admin reviews every profile before it goes live.</li>
                    <li><i class="bi bi-check2-circle"></i> A clear description gets more bookings.</li>
                    <li><i class="bi bi-check2-circle"></i> Class time is shown to students exactly as you set it.</li>
                </ul>
            </div>
                <div class="col-lg-8 pm-main">
                    <form id="editProfileForm" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="profile_id" id="edit_profile_id">
                        
                    <div class="pm-scroll">
<div class="pm-section"><span class="num">1</span> Basic Information</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="modal-form-label">Profile Name <span class="text-danger">*</span></label>
                            <input type="text" name="profile_name" id="edit_profile_name" class="form-control"  required>
                            
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Subject Category <span class="text-danger">*</span></label>
                            <select name="subject_category" id="edit_subject_category" class="form-select" required>
                                <option value="">Select Subject</option>
                                <optgroup label="Computer Science">
                                    <option value="Artificial Intelligence">Artificial Intelligence (AI)</option>
                                    <option value="Data Structures & Algorithms">Data Structures & Algorithms (DSA)</option>
                                    <option value="Data Science">Data Science</option>
                                    <option value="Machine Learning">Machine Learning</option>
                                    <option value="Web Development">Web Development</option>
                                    <option value="Programming Fundamentals">Programming Fundamentals</option>
                                    <option value="Database Systems">Database Systems</option>
                                    <option value="Computer Networks">Computer Networks</option>
                                    <option value="Operating Systems">Operating Systems</option>
                                    <option value="Computer Science">Computer Science (General)</option>
                                </optgroup>
                                <optgroup label="Other Subjects">
                                    <option value="Mathematics">Mathematics</option>
                                    <option value="Physics">Physics</option>
                                    <option value="Chemistry">Chemistry</option>
                                    <option value="Biology">Biology</option>
                                    <option value="English">English</option>
                                    <option value="Urdu">Urdu</option>
                                    <option value="Economics">Economics</option>
                                    <option value="Business">Business</option>
                                    <option value="Other">Other</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Specialization</label>
                            <input type="text" name="specialization" id="edit_specialization" class="form-control" >
                        </div>
                    </div>

                    <div class="pm-section"><span class="num">2</span> Daily Class Time</div>
                    <div class="time-card">
                        <div class="row g-3 align-items-end">
                            <div class="col-sm-6">
                                <label class="modal-form-label"><i class="bi bi-sunrise text-warning"></i> Available From (Time)</label>
                                <input type="time" name="available_from" id="edit_available_from" class="form-control" step="60">
                            </div>
                            <div class="col-sm-6">
                                <label class="modal-form-label"><i class="bi bi-sunset text-danger"></i> Available Until (Time)</label>
                                <input type="time" name="available_until" id="edit_available_until" class="form-control" step="60">
                            </div>
                        </div>
                        <div class="time-hint" id="edit_time_hint"><i class="bi bi-info-circle"></i> Set your daily availability start &amp; end time. The time is saved exactly as you enter it (not affected by your computer's clock).</div>
                    </div>

                    <div class="pm-section"><span class="num">3</span> About You</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="modal-form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3" ></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Qualification</label>
                            <input type="text" name="qualification" id="edit_qualification" class="form-control" >
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="modal-form-label">Experience (Years)</label>
                            <input type="number" name="experience_years" id="edit_experience_years" class="form-control" min="0" max="50" >
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="modal-form-label">Hourly Rate ($)</label>
                            <input type="number" name="hourly_rate" id="edit_hourly_rate" class="form-control" step="0.01" min="0" >
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Language</label>
                            <select name="language" id="edit_language" class="form-select">
                                <option value="English">English</option>
                                <option value="Urdu">Urdu</option>
                                <option value="Hindi">Hindi</option>
                                <option value="Arabic">Arabic</option>
                                <option value="Both English & Urdu">Both English & Urdu</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Teaching Topics</label>
                            <input type="text" name="teaching_topics_input" id="edit_teaching_topics_input" class="form-control" placeholder="Algebra, Calculus, Programming (comma separated)">
                            <input type="hidden" name="teaching_topics" id="edit_teaching_topics_hidden">
                            <div class="topic-chips" id="edit_topic_chips"></div>
                        </div>
                    </div>

                    <div class="pm-section"><span class="num">4</span> Documents</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="modal-form-label">Change Profile Picture</label>
                            <div class="drop-zone">
                                <i class="bi bi-image"></i>
                                <div class="small fw-semibold">Click to upload photo</div>
                                <div class="dz-name" data-for="picture"><small class="text-muted">Leave empty to keep current</small></div>
                                <input type="file" name="profile_picture" id="edit_profile_picture" accept="image/*">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="modal-form-label">Change CV</label>
                            <div class="drop-zone">
                                <i class="bi bi-file-earmark-text"></i>
                                <div class="small fw-semibold">Click to upload CV</div>
                                <div class="dz-name" data-for="cv"><small class="text-muted">Leave empty to keep current</small></div>
                                <input type="file" name="cv_file" id="edit_cv_file" accept=".pdf,.doc,.docx">
                            </div>
                        </div>
                    </div>

                        <div class="alert alert-info mt-3 small" id="editStatusWarning" style="display: none;">
                            <i class="bi bi-info-circle-fill"></i> Note: Changes to an approved profile will reset its status to Pending for re-approval.
                        </div>
                        </div>
                        <div class="pm-footer">
                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" id="editSubmitBtn" class="btn btn-primary-custom rounded-pill px-4">
                                <span class="btn-label"><i class="bi bi-check2-circle me-1"></i>Update Profile</span>
                                <span class="btn-loading d-none"><span class="spinner-border spinner-btn me-2"></span>Updating...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('mobileOverlay').classList.toggle('active');
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    /* ------------------------------------------------------------------
     * TIME HELPERS
     * Server "H:i:s" string deta hai (e.g. "09:00:00"). Isko KABHI new Date()
     * se parse nahi karte (warna laptop timezone ka asar aata hai).
     * ----------------------------------------------------------------- */
    function to12h(hhmm) {
        if (!hhmm) return '';
        const [h, m] = hhmm.split(':').map(Number);
        const ampm = h >= 12 ? 'PM' : 'AM';
        return `${String(h % 12 || 12).padStart(2, '0')}:${String(m).padStart(2, '0')} ${ampm}`;
    }

    // Search
    document.getElementById('searchProfiles')?.addEventListener('keyup', function (e) {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('.profile-item').forEach(item => {
            const n = item.getAttribute('data-profile-name') || '';
            const s = item.getAttribute('data-subject') || '';
            item.style.display = (n.includes(term) || s.includes(term)) ? '' : 'none';
        });
    });

    function processTopicsInput(inputElement, hiddenElement) {
        const v = inputElement.value;
        if (v && v.trim()) {
            hiddenElement.value = JSON.stringify(v.split(',').map(t => t.trim()).filter(t => t));
        } else {
            hiddenElement.value = '';
        }
    }

    /* ------------------------------------------------------------------
     * LIVE PREVIEW + FILE NAMES + TOPIC CHIPS (add & edit modals)
     * ----------------------------------------------------------------- */
    const $ = id => document.getElementById(id);

    function refreshPreview(pre) {
        const name = $(pre + 'profile_name').value.trim();
        const subj = $(pre + 'subject_category').value;
        const from = $(pre + 'available_from').value;
        const until = $(pre + 'available_until').value;
        const rate = $(pre + 'hourly_rate').value;
        const exp = $(pre + 'experience_years').value;

        $(pre + 'lp_name').textContent = name || 'Your profile name';
        $(pre + 'lp_subject').textContent = subj || 'Subject';
        $(pre + 'lp_time').textContent = (from && until) ? `${to12h(from)} – ${to12h(until)}` : 'Not set';
        $(pre + 'lp_rate').textContent = `$${rate || 0} / hr`;
        $(pre + 'lp_exp').textContent = `${exp || 0} yrs`;
        if (!$(pre + 'lp_img').dataset.custom) {
            $(pre + 'lp_img').src = 'https://ui-avatars.com/api/?background=ffffff&color=4f46e5&bold=true&name=' + encodeURIComponent(name || 'New');
        }

        // time validation hint
        const hint = $(pre + 'time_hint');
        if (from && until && from >= until) {
            hint.className = 'time-hint err';
            hint.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> "Available From" must be earlier than "Available Until".';
        } else {
            hint.className = 'time-hint';
            hint.innerHTML = '<i class="bi bi-info-circle"></i> Set your daily availability start &amp; end time. The time is saved exactly as you enter it (not affected by your computer\'s clock).';
        }

        // topic chips
        const topicsId = pre === 'add_' ? 'add_teaching_topics_input' : 'edit_teaching_topics_input';
        const chips = $(pre + 'topic_chips');
        chips.innerHTML = $(topicsId).value.split(',').map(t => t.trim()).filter(Boolean)
            .map(t => `<span>${escapeHtml(t)}</span>`).join('');
    }

    ['add_', 'edit_'].forEach(pre => {
        const topicsId = pre === 'add_' ? 'add_teaching_topics_input' : 'edit_teaching_topics_input';
        ['profile_name','subject_category','available_from','available_until','hourly_rate','experience_years'].forEach(f => {
            ['input','change'].forEach(ev => $(pre + f).addEventListener(ev, () => refreshPreview(pre)));
        });
        $(topicsId).addEventListener('input', () => refreshPreview(pre));

        // profile picture preview in sidebar card + file names
        $(pre + 'profile_picture').addEventListener('change', function () {
            const f = this.files[0];
            this.closest('.drop-zone').querySelector('.dz-name').textContent = f ? f.name : '';
            if (f) { $(pre + 'lp_img').src = URL.createObjectURL(f); $(pre + 'lp_img').dataset.custom = '1'; }
            else { delete $(pre + 'lp_img').dataset.custom; refreshPreview(pre); }
        });
        $(pre + 'cv_file').addEventListener('change', function () {
            const f = this.files[0];
            this.closest('.drop-zone').querySelector('.dz-name').textContent = f ? f.name : '';
        });
    });

    // Add modal reset when closed
    $('addProfileModal').addEventListener('hidden.bs.modal', () => {
        $('addProfileForm').reset();
        $('addProfileForm').querySelectorAll('.dz-name').forEach((el, i) => el.textContent = i === 0 ? 'JPG, PNG, GIF · max 2MB' : 'PDF, DOC, DOCX · max 5MB');
        delete $('add_lp_img').dataset.custom;
        refreshPreview('add_');
    });
    refreshPreview('add_');

    /* ------------------------------------------------------------------
     * SUBMIT HELPERS  — DOUBLE SUBMIT FIX
     * Button turant disable + flag set hota hai, isliye 2 dafa click par bhi
     * sirf ek request jati hai. (Server par bhi lock + duplicate check hai.)
     * ----------------------------------------------------------------- */
    function setSubmitting(form, btn, on) {
        form.dataset.submitting = on ? '1' : '';
        btn.disabled = on;
        btn.querySelector('.btn-label').classList.toggle('d-none', on);
        btn.querySelector('.btn-loading').classList.toggle('d-none', !on);
    }

    function showErrors(result, fallback) {
        let text = result.message || fallback;
        if (result.errors) text = Object.values(result.errors).flat().join('\n');
        Swal.fire({ icon: 'error', title: 'Error', text });
    }

    // Add Profile
    $('addProfileForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        if (this.dataset.submitting === '1') return;           // <- 2nd click ignore
        const btn = $('addSubmitBtn');

        const from = $('add_available_from').value;
        const until = $('add_available_until').value;
        if (from && until && from >= until) {
            Swal.fire({ icon: 'error', title: 'Invalid Time Range', text: 'Available From time must be earlier than Available Until time' });
            return;
        }
        if (!$('add_profile_name').value.trim() || !$('add_subject_category').value) {
            Swal.fire({ icon: 'warning', title: 'Missing details', text: 'Profile name and subject are required.' });
            return;
        }

        setSubmitting(this, btn, true);
        processTopicsInput($('add_teaching_topics_input'), $('teachingTopicsHidden'));

        try {
            const response = await fetch('{{ route("tutor.profiles.store") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: new FormData(this)
            });
            const result = await response.json();

            if (result.success) {
                // button enabled NAHI karte: page reload hone tak dobara submit na ho
                Swal.fire({ icon: 'success', title: 'Profile Created!', text: result.message, timer: 1800, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                setSubmitting(this, btn, false);
                showErrors(result, 'Something went wrong');
            }
        } catch (error) {
            console.error(error);
            setSubmitting(this, btn, false);
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error. Please try again.' });
        }
    });

    // View Profile
    document.querySelectorAll('.view-profile-btn').forEach(btn => {
        btn.addEventListener('click', async function () {
            try {
                const response = await fetch(`/tutor/profiles/${this.dataset.id}`, { headers: { 'Accept': 'application/json' } });
                const result = await response.json();
                if (!result.success) return;
                const p = result.profile;
                const topics = p.teaching_topics ? (Array.isArray(p.teaching_topics) ? p.teaching_topics.join(', ') : p.teaching_topics) : 'None';

                // Server ke labels (laptop timezone ka koi asar nahi)
                const availableFrom = p.available_from_label || 'Not set';
                const availableUntil = p.available_until_label || 'Not set';

                $('viewProfileContent').innerHTML = `
                    <div class="text-center mb-4">
                        ${p.profile_picture
                            ? `<img src="/storage/${p.profile_picture}" class="profile-pic-preview mb-3">`
                            : `<img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&size=84&name=${encodeURIComponent(p.profile_name)}" class="profile-pic-preview mb-3">`}
                        <h4 class="fw-bold mb-1">${escapeHtml(p.profile_name)}</h4>
                        <span class="status-badge status-${p.status}">${p.status.charAt(0).toUpperCase() + p.status.slice(1)}</span>
                    </div>
                    <div class="row g-3 view-grid">
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-book"></i> Subject</small>${escapeHtml(p.subject_category)}</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-stars"></i> Specialization</small>${escapeHtml(p.specialization || 'N/A')}</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-mortarboard"></i> Qualification</small>${escapeHtml(p.qualification || 'N/A')}</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-briefcase"></i> Experience</small>${escapeHtml(p.experience_years)} years</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-cash-stack"></i> Hourly Rate</small>$${parseFloat(p.hourly_rate || 0).toFixed(2)}</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-translate"></i> Language</small>${escapeHtml(p.language)}</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-sunrise"></i> Available From</small>${escapeHtml(availableFrom)}</div></div>
                        <div class="col-md-6"><div class="vitem"><small><i class="bi bi-sunset"></i> Available Until</small>${escapeHtml(availableUntil)}</div></div>
                        <div class="col-12"><div class="vitem"><small><i class="bi bi-tags"></i> Topics</small>${escapeHtml(topics)}</div></div>
                        <div class="col-12"><div class="vitem"><small><i class="bi bi-info-circle"></i> Description</small>${escapeHtml(p.description || 'No description provided')}</div></div>
                        ${p.cv_file ? `<div class="col-12"><div class="vitem"><small><i class="bi bi-file-pdf"></i> CV</small><a href="/storage/${p.cv_file}" target="_blank">View CV</a></div></div>` : ''}
                        ${p.admin_rejection_reason ? `<div class="col-12"><div class="vitem" style="background:#fee2e2;"><small class="text-danger">Rejection Reason</small>${escapeHtml(p.admin_rejection_reason)}</div></div>` : ''}
                    </div>`;
                new bootstrap.Modal($('viewProfileModal')).show();
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Could not load profile details' });
            }
        });
    });

    // Edit Profile - Load data
    document.querySelectorAll('.edit-profile-btn').forEach(btn => {
        btn.addEventListener('click', async function () {
            try {
                const response = await fetch(`/tutor/profiles/${this.dataset.id}?for=edit`, { headers: { 'Accept': 'application/json' } });
                const result = await response.json();
                if (result.locked) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Profile Booked',
                        text: result.message,
                        confirmButtonText: 'OK'
                    });
                    return;
                }
                if (!result.success) return;
                const p = result.profile;

                $('edit_profile_id').value = p.id;
                $('edit_profile_name').value = p.profile_name || '';
                $('edit_subject_category').value = p.subject_category || '';
                $('edit_specialization').value = p.specialization || '';
                $('edit_description').value = p.description || '';
                $('edit_qualification').value = p.qualification || '';
                $('edit_experience_years').value = p.experience_years || 0;
                $('edit_hourly_rate').value = p.hourly_rate || 0;
                $('edit_language').value = p.language || 'English';

                // IMPORTANT: server ka "HH:MM:SS" seedha time input me (substring) — new Date() NAHI.
                // (Pehle new Date() se laptop timezone lag kar galat time save ho jata tha.)
                $('edit_available_from').value  = p.available_from  ? p.available_from.substring(0, 5)  : '';
                $('edit_available_until').value = p.available_until ? p.available_until.substring(0, 5) : '';

                let topicsString = '';
                if (p.teaching_topics) {
                    if (Array.isArray(p.teaching_topics)) topicsString = p.teaching_topics.join(', ');
                    else if (typeof p.teaching_topics === 'string') {
                        try { const parsed = JSON.parse(p.teaching_topics); topicsString = Array.isArray(parsed) ? parsed.join(', ') : p.teaching_topics; }
                        catch (e) { topicsString = p.teaching_topics; }
                    }
                }
                $('edit_teaching_topics_input').value = topicsString;

                // reset file inputs + preview image
                $('edit_profile_picture').value = ''; $('edit_cv_file').value = '';
                document.querySelectorAll('#editProfileForm .dz-name').forEach(el => el.textContent = 'Leave empty to keep current');
                if (p.profile_picture) { $('edit_lp_img').src = '/storage/' + p.profile_picture; $('edit_lp_img').dataset.custom = '1'; }
                else { delete $('edit_lp_img').dataset.custom; }
                refreshPreview('edit_');

                $('editStatusWarning').style.display = (p.status === 'approved') ? 'block' : 'none';
                new bootstrap.Modal($('editProfileModal')).show();
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Could not load profile for editing' });
            }
        });
    });

    // Edit Profile Form Submission
    $('editProfileForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        if (this.dataset.submitting === '1') return;
        const btn = $('editSubmitBtn');
        const profileId = $('edit_profile_id').value;

        const from = $('edit_available_from').value;
        const until = $('edit_available_until').value;
        if (from && until && from >= until) {
            Swal.fire({ icon: 'error', title: 'Invalid Time Range', text: 'Available From time must be earlier than Available Until time' });
            return;
        }

        setSubmitting(this, btn, true);
        processTopicsInput($('edit_teaching_topics_input'), $('edit_teaching_topics_hidden'));

        const formData = new FormData(this);
        formData.append('_method', 'PUT');

        try {
            const response = await fetch(`/tutor/profiles/${profileId}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                Swal.fire({ icon: 'success', title: 'Updated!', text: result.message, timer: 1800, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                setSubmitting(this, btn, false);
                showErrors(result, 'Update failed');
            }
        } catch (error) {
            setSubmitting(this, btn, false);
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error. Please try again.' });
        }
    });

    // Delete Profile
    document.querySelectorAll('.delete-profile-btn').forEach(btn => {
        btn.addEventListener('click', async function () {
            const profileId = this.dataset.id;
            const result = await Swal.fire({
                title: 'Delete Profile?',
                html: `Are you sure you want to delete "<strong>${escapeHtml(this.dataset.name)}</strong>"?<br>This action cannot be undone.`,
                icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#d33', cancelButtonColor: '#6c757d', confirmButtonText: 'Yes, delete it!'
            });
            if (!result.isConfirmed) return;
            try {
                const response = await fetch(`/tutor/profiles/${profileId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/json', 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (data.success) Swal.fire('Deleted!', data.message, 'success').then(() => location.reload());
                else Swal.fire('Error!', data.message || 'Could not delete profile', 'error');
            } catch (error) {
                Swal.fire('Error!', 'Network error', 'error');
            }
        });
    });
</script>
</body>
</html>